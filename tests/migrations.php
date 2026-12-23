<?php
declare(strict_types=1);
require __DIR__.'/../bin/migrate.php';
require_once __DIR__.'/../app/demo.php';

// Simulate a lost ledger entry after MySQL committed the 003 DDL.
$file = '003_hardening_indexes.sql';
foreach (splitSqlStatements(file_get_contents(__DIR__.'/../database/'.$file)) as $sql) {
    runSchemaStep($file, $sql);
}
echo "ok resumed the index migration without duplicated indexes or constraints\n";

$w = newWorkspace(false);
try {
    $id = newProduct($w, 'Trial 10 mg', 'Sample', 'Tablets');
    run("INSERT INTO products (workspace_id,name,maker,form,art) VALUES (?,'Trial 10mg','Sample','Tablets','tablets')",[$w]);
    $old = (int)db()->lastInsertId();
    $packet = recordPacket($w,$old,'007',2,'Example',today(),null,17,bin2hex(random_bytes(16)));
    $receipt = sell($w,STORES[0],$old,'007',2,'DEMO-1');
    $target = draft($w,$id,'007','D-1','Practice notice on the other spelling.');
    $earlier = draft($w,$old,'007','D-2','An existing match.');
    review($w,$target,false);
    review($w,$earlier,false);
    run('UPDATE alerts SET batch_at_event=NULL WHERE workspace_id=?',[$w]);
    atomic(fn()=>upgradeCatalogue($w));
    atomic(fn()=>upgradeCatalogue($w));
    $events = alerts($w);
    if (count(products($w)) !== 1 || count($events) !== 2 ||
        array_column($events,'batch_at_event') !== ['007','007'] ||
        array_column($events,'notice_id') !== [$target,$earlier] ||
        purchases($w)[0]['id'] !== $packet || purchases($w)[0]['mark'] !== 17 ||
        (int)receipt($w,$receipt)['product_id'] !== $id ||
        !one('SELECT old_id FROM catalogue_aliases WHERE workspace_id=? AND old_id=? AND canonical_id=?',[$w,$old,$id])) {
        throw new RuntimeException('Catalogue upgrade lost an association, mark or alert.');
    }
    echo "ok legacy names reconciled, snapshots retained and repeat upgrade safe\n";
} finally {
    run('DELETE FROM workspaces WHERE id=?',[$w]);
}
