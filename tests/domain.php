<?php
declare(strict_types=1);

require __DIR__.'/../app/http.php';
require __DIR__.'/../app/ui.php';
date_default_timezone_set('Asia/Kolkata');

$checks=0;
function check(bool $condition, string $description): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException('FAILED: '.$description);
    }
    echo 'ok '.(++$checks).' - '.$description.PHP_EOL;
}

function rejects(callable $operation, string $description): void
{
    try { $operation(); } catch (DomainException) {
        check(true, $description);
        return;
    }
    check(false, $description);
}

check(matchKind('NV-2841','NV-2841')==='Exact','Exact batch match');
check(matchKind('00001','1')===null,'Leading zeros matter');
check(matchKind('N0','NO')===null,'Zero and letter O are distinct');
check(matchKind('A1','a1')===null,'Batch case is preserved');
check(matchKind(null,'A1')==='Possible','Missing batch is only a possible match');
check(matchKind(null,null)==='Exact','All-batches notice covers even unrecorded batches for the same product');
check(matchKind('X7',null)==='Exact','All-batches notice covers any batch of a given product');
check(validDay('2024-02-29') && !validDay('2025-02-29'),'Reject impossible dates');
check(!in_array('draft',actionsFor('cedar'),true) && !in_array('publish',actionsFor('editor'),true),'Customer, pharmacy and review permissions are separate');
check(count(array_unique(array_map('markName',range(1,100))))===100,'Symbols and numeric fallback are unique');
rejects(fn()=>cleanBatch(''),'Reject empty explicit batch');
check(h('<b>')==='&lt;b&gt;', 'Escape HTML on display');

$w=newWorkspace(false);
$other=newWorkspace();
try {
    check(count(purchases($other))===11 && count(alerts($other))===1, 'Sample workspace starts with eleven packets and one alert');
    $a=newProduct($w,'Testmed 50 mg','A Labs','Tablets');
    $b=newProduct($w,'Testmed 50 mg','B Labs','Tablets');
    $c=newProduct($w,'Testmed 500 mg','A Labs','Tablets');
    check(newProduct($w,'Testmed 50 mg','A Labs','Tablets')===$a,'Consolidate repeated product inside a workspace');
    $key=bin2hex(random_bytes(16));
    $save=static fn($product,$batch,$mark,$req=null)=>recordPacket($w,$product,$batch,3,'Test',today(),null,$mark,$req??bin2hex(random_bytes(16)));
    $p=$save($a,'0042',1,$key);
    $same=$save($a,'0042',1,$key);
    check($p===$same && count(purchases($w))===1, 'Retry does not duplicate a purchase');
    $save($b,'0042',2);
    $save($c,'0042',3);
    $save($a,'42',4);
    $missing=$save($a,null,5);
    $missing2=$save($a,null,6);
    rejects(fn()=>$save($a,'101',3),'Do not reuse packet marks');
    run("UPDATE purchases SET state='Finished' WHERE id=? AND workspace_id=?",[$p,$w]);
    $notice=draft($w,$a,'0042','D-1','Simulated contamination notice.');
    check(!alerts($w) && !blocked($w,$a,'0042'),'Draft has no effect before review');
    rejects(fn()=>review($other,$notice,false),'Cannot publish a notice across workspaces');
    review($w,$notice,false);
    $matches=currentMatches(alerts($w));
    check(count($matches)===3,'Only same product + matching or unknown batches are flagged');
    check($matches[0]['purchase_id']===$p && $matches[0]['packet_state']==='Finished','Finished packets still match');
    check($matches[1]['kind']==='Possible' && $matches[2]['kind']==='Possible','Two missing batches stay uncertain');
    check(blocked($w,$a,'0042') && !blocked($w,$b,'0042') && !blocked($w,$a,'42'),'Sale checks manufacturer, product and exact batch');
    rejects(fn()=>sell($w,STORES[0],$a,'0042',2,'A1'),'Block recalled sales');
    rejects(fn()=>review($w,$notice,false),'Block repeated publication');
    reconcile($w,$a);
    check(count(alerts($w))===3,'Reconciliation is idempotent');
    addBatch($w,$missing,'0042');
    addBatch($w,$missing2,'77');
    rejects(fn()=>addBatch($w,$missing,'0077'),'Prevent silent replacement of a recorded batch');
    $matches=currentMatches(alerts($w));
    check(count($matches)===2 && $matches[1]['kind']==='Exact','Unknown can become exact or different');
    check(alerts($w)[0]['kind']==='Different','Withdraw a possible match when a different batch is supplied');
    $save($a,'0042',7);
    check(count(currentMatches(alerts($w)))===3,'A new purchase matches a pre-existing notice');
    review($w,$notice,true);
    check(!currentMatches(alerts($w)) && count(alerts($w))===9,'Withdrawal creates updates and keeps history');
    check(!blocked($w,$a,'0042'),'Withdrawal removes this sale block');
    $all=draft($w,$b,null,'D-2','All batches of manufacturer B');
    review($w,$all,false);
    check(count(currentMatches(alerts($w)))===1 && blocked($w,$b,'ZZ9'),'All-batches notice still scopes by product');
    $code=sell($w,STORES[0],$a,'K99',2,'AA');
    check(sell($w,STORES[0],$a,'K99',2,'AA')===$code,'Retry sale returns original receipt');
    rejects(fn()=>sell($w,STORES[0],$a,'K99',1,'AA'),'Reject conflicting reuse of an invoice');
    rejects(fn()=>receipt($other,$code),'Other workspaces cannot see a receipt');
    $n=draft($w,$a,'K99','D-3','Notice after sale, before claim');
    review($w,$n,false);
    $linked=claim($w,$code,8);
    check(currentMatches(alerts($w))[0]['purchase_id']===$linked,'Recheck outstanding receipts on claim');
    rejects(fn()=>claim($w,$code,9),'Receipt can only be linked once');
    check(count(alerts($other))===1,'One visitor’s changes never affect another workspace');
    rejects(fn()=>product($other,$a),'Do not expose another workspace’s product');
    try {
        atomic(function () use ($w) {
            audit($w,'Test','rollback');
            throw new RuntimeException('Simulate interruption');
        });
    } catch (RuntimeException $e) {
        check(!one("SELECT id FROM activity WHERE workspace_id=? AND description='rollback'",[$w]),'Interrupted write rolls back');
    }
    echo "All $checks checks passed.\n";
} finally {
    run('DELETE FROM workspaces WHERE id IN (?,?)',[$w,$other]);
}
