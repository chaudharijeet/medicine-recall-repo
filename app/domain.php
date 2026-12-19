<?php
declare(strict_types=1);

require_once __DIR__.'/database.php';

const FORMS = [
    'Capsules' => 'capsules', 'Tablets' => 'tablets', 'Syrup' => 'syrup',
    'Inhaler' => 'inhaler', 'Drops' => 'drops', 'Cream' => 'cream',
    'Softgels' => 'vitamins', 'Other' => 'bottle',
];
const STORES = ['Cedar Pharmacy', 'Riverbend Chemists'];
const ROLES = [
    'customer' => 'Customer', 'cedar' => 'Cedar Pharmacy', 'river' => 'Riverbend Chemists',
    'editor' => 'Notice editor', 'reviewer' => 'Reviewer',
];
const STATES = ['Current','Finished','Returned','Disposed'];
const CHANNELS = ['SMS','WhatsApp','Email'];

function today(): string
{
    return date('Y-m-d');
}

function validate(bool $ok, string $message): void
{
    if (!$ok) {
        throw new DomainException($message);
    }
}

function cleanBatch(string $batch): string
{
    // Reject uncertain characters. Never merge O/0, remove leading zeroes or guess a near match.
    $batch = trim($batch);
    validate((bool) preg_match('~^[A-Za-z0-9][A-Za-z0-9./_-]{0,31}$~D', $batch),
        'Enter a batch of 1–32 characters using letters, digits, dots, slashes, underscores or hyphens.');
    return $batch;
}

function products(int $w): array
{
    return rows('SELECT * FROM products WHERE workspace_id=? ORDER BY name', [$w]);
}

function product(int $w, int $id): array
{
    $row = one('SELECT * FROM products WHERE workspace_id=? AND id=?', [$w,$id]);
    validate($row !== null, 'Choose a medicine in this workspace.');
    return $row;
}

function newProduct(int $w, string $name, string $maker, string $form, ?string $art=null): int
{
    validate($name !== '' && $maker !== '' && isset(FORMS[$form]), 'Check the product, manufacturer and form.');
    run('INSERT INTO products (workspace_id, name, maker, form, art) VALUES (?,?,?,?,?)
        ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)', [$w,$name,$maker,$form,$art ?? FORMS[$form]]);
    return (int) db()->lastInsertId();
}

function audit(int $w, string $actor, string $description): void
{
    run('INSERT INTO activity (workspace_id, actor, description) VALUES (?,?,?)', [$w,$actor,$description]);
}

function purchases(int $w): array
{
    return rows('SELECT p.*, m.name, m.maker, m.form, m.art FROM purchases p
        JOIN products m ON m.workspace_id=p.workspace_id AND m.id=p.product_id
        WHERE p.workspace_id=? ORDER BY p.bought_on DESC, p.id DESC', [$w]);
}

function availableMarks(int $w, int $limit=6): array
{
    $used = array_flip(array_column(rows('SELECT mark FROM purchases WHERE workspace_id=?',[$w]), 'mark'));
    $options = [];
    for ($i = 1; count($options) < $limit; $i++) {
        if (!isset($used[$i])) {
            $options[] = $i;
        }
    }
    return $options;
}

function alerts(int $w): array
{
    return rows('SELECT a.*, n.reference, n.reason, n.batch AS target_batch, n.state AS notice_state,
        n.published_at, n.withdrawn_at, p.bought_on, p.pharmacy, p.mark, p.batch, p.product_id, p.quantity,
        p.state AS packet_state, m.name, m.maker, m.form, m.art
        FROM alerts a
        JOIN notices n ON a.workspace_id=n.workspace_id AND n.id=a.notice_id
        JOIN purchases p ON a.workspace_id=p.workspace_id AND p.id=a.purchase_id
        JOIN products m ON a.workspace_id=m.workspace_id AND m.id=p.product_id
        WHERE a.workspace_id=?
        ORDER BY a.id DESC', [$w]);
}

/** Project current state from a history of events. Old alerts remain in the inbox. */
function currentMatches(array $history): array
{
    $seen = $active = [];
    foreach ($history as $a) {
        $key = $a['purchase_id'].'/'.$a['notice_id'];
        if (isset($seen[$key])) {
            continue;
        }
        $seen[$key] = true;
        if (in_array($a['kind'], ['Exact','Possible'], true)) {
            $active[] = $a;
        }
    }
    // A confirmed batch match takes precedence over an unknown batch.
    usort($active, static fn($a, $b) => $a['kind'] <=> $b['kind']);
    return $active;
}

function matchKind(?string $packetBatch, ?string $noticeBatch): ?string
{
    if ($noticeBatch === null || $packetBatch === $noticeBatch) {
        return 'Exact';
    }
    return $packetBatch === null ? 'Possible' : null;
}

/** Reconcile on both purchase AND publication. NULL on a notice explicitly means all batches.
 *  The caller locks the workspace for the entire change, including event creation.
 */
function reconcile(int $w, int $product): void
{
    $channels = one('SELECT channels FROM workspaces WHERE id=?', [$w])['channels'];
    $pairs = rows("SELECT p.id AS packet, p.batch, n.id AS notice, n.batch AS target, n.state,
        (SELECT a.kind FROM alerts a WHERE a.workspace_id=p.workspace_id AND a.purchase_id=p.id
         AND a.notice_id=n.id ORDER BY a.id DESC LIMIT 1) AS last_kind
        FROM purchases p JOIN notices n ON n.product_id=p.product_id AND p.workspace_id=n.workspace_id
        WHERE p.workspace_id=? AND p.product_id=? AND n.state<>'Draft' ORDER BY p.id", [$w,$product]);
    foreach ($pairs as $pair) {
        $last = $pair['last_kind'];
        $next = matchKind($pair['batch'], $pair['target']);
        if ($pair['state'] === 'Withdrawn') {
            $next = in_array($last, ['Exact','Possible'], true) ? 'Withdrawn' : null;
        } elseif (!$next && $last === 'Possible') {
            $next = 'Different';
        }
        if (!$next || $last === $next) {
            continue;
        }
        $keys = [$w,$pair['packet'],$pair['notice']];
        run('UPDATE alerts SET read_at=COALESCE(read_at, NOW()) WHERE workspace_id=? AND purchase_id=? AND notice_id=?', $keys);
        run('INSERT INTO alerts (workspace_id,purchase_id,notice_id,kind,channels) VALUES (?,?,?,?,?)', [...$keys,$next,$channels]);
    }
}

function recordPacket(int $w, int $product, ?string $batch, int $qty, string $shop, string $date,
    ?string $expiry, int $mark, string $key, string $source='Manual'): int
{
    $old = one('SELECT id FROM purchases WHERE workspace_id=? AND request_key=?', [$w,$key]);
    if ($old) {
        return (int) $old['id'];
    }
    product($w, $product);
    validate($qty >= 1 && $qty <= 999, 'Enter a quantity between 1 and 999.');
    validate(in_array($mark, availableMarks($w), true), 'That mark is no longer available. Choose a different one.');
    if ($batch !== null) {
        $batch = cleanBatch($batch);
    }
    run('INSERT INTO purchases (workspace_id,product_id,batch,quantity,pharmacy,bought_on,expires_on,mark,request_key,source)
        VALUES (?,?,?,?,?,?,?,?,?,?)', [$w,$product,$batch,$qty,$shop,$date,$expiry,$mark,$key,$source]);
    $id = (int) db()->lastInsertId();
    reconcile($w, $product);
    return $id;
}

function addBatch(int $w, int $id, string $batch): void
{
    $p = one('SELECT product_id FROM purchases WHERE workspace_id=? AND id=? AND batch IS NULL',[$w,$id]);
    validate((bool)$p, 'Only a missing batch can be filled in.');
    run('UPDATE purchases SET batch=? WHERE workspace_id=? AND id=?', [cleanBatch($batch),$w,$id]);
    reconcile($w, (int)$p['product_id']);
}

function notices(int $w): array
{
    return rows("SELECT n.*, m.name, m.maker, m.form, m.art FROM notices n
        JOIN products m ON m.workspace_id=n.workspace_id AND m.id=n.product_id
        WHERE n.workspace_id=? ORDER BY n.id DESC", [$w]);
}

function draft(int $w, int $product, ?string $batch, string $reference, string $reason): int
{
    product($w,$product);
    validate(!one('SELECT id FROM notices WHERE workspace_id=? AND reference=?', [$w,$reference]), 'Use a new notice reference.');
    run('INSERT INTO notices (workspace_id,product_id,batch,reference,reason) VALUES (?,?,?,?,?)',
        [$w,$product,$batch === null ? null : cleanBatch($batch),$reference,$reason]);
    return (int) db()->lastInsertId();
}

function review(int $w, int $id, bool $withdraw): void
{
    $from = $withdraw ? 'Published' : 'Draft';
    $to = $withdraw ? 'Withdrawn' : 'Published';
    $stamp = $withdraw ? 'withdrawn_at' : 'published_at';
    $n = one('SELECT product_id,state FROM notices WHERE workspace_id=? AND id=?', [$w,$id]);
    validate($n && $n['state'] === $from, 'This notice is unavailable or already processed.');
    run("UPDATE notices SET state=?, $stamp=NOW() WHERE workspace_id=? AND id=?", [$to,$w,$id]);
    reconcile($w,(int)$n['product_id']);
}

function blocked(int $w, int $product, string $batch): bool
{
    return (bool) one("SELECT id FROM notices WHERE workspace_id=? AND product_id=? AND state='Published'
        AND (batch IS NULL OR batch=?)", [$w,$product,$batch]);
}

function sell(int $w, string $store, int $product, string $batch, int $qty, string $invoice): string
{
    $p = product($w,$product);
    $batch = cleanBatch($batch);
    validate($qty >= 1 && $qty <= 999, 'Invalid quantity.');
    $old = one('SELECT * FROM receipts WHERE workspace_id=? AND store=? AND invoice=?', [$w,$store,$invoice]);
    if ($old) {
        validate($old['product_id']===$product && $old['batch']===$batch && $old['quantity']===$qty,
            'That invoice number is already assigned to a different sale.');
        return $old['code'];
    }
    validate(!blocked($w,$product,$batch), "Sale blocked. A published demo recall covers ".$p['name']." batch ".$batch.". Check the notice before dispensing.");
    $code = strtoupper(bin2hex(random_bytes(6)));
    run('INSERT INTO receipts (workspace_id,store,product_id,batch,quantity,invoice,code) VALUES (?,?,?,?,?,?,?)',
        [$w,$store,$product,$batch,$qty,$invoice,$code]);
    return $code;
}

function receipt(int $w, string $code): array
{
    $r = one('SELECT r.*, m.name,m.form,m.maker,m.art FROM receipts r
        JOIN products m ON m.workspace_id=r.workspace_id AND m.id=r.product_id
        WHERE r.workspace_id=? AND r.code=? AND r.claimed_at IS NULL',[$w,$code]);
    validate((bool) $r, 'This receipt is unavailable or has already been claimed.');
    return $r;
}

function claim(int $w, string $code, int $mark): int
{
    $r = receipt($w,$code);
    $id = recordPacket($w, $r['product_id'], $r['batch'], $r['quantity'], $r['store'],
        date('Y-m-d',strtotime($r['created_at'].' UTC')), null, $mark, bin2hex(random_bytes(16)), 'Pharmacy');
    run('UPDATE receipts SET claimed_at=NOW() WHERE workspace_id=? AND id=?', [$w,$r['id']]);
    return $id;
}

function connectStore(int $w, string $store): string
{
    validate(in_array($store,STORES,true), 'Choose a demo pharmacy.');
    $link = one('SELECT customer_code FROM pharmacy_links WHERE workspace_id=? AND store=?',[$w,$store]);
    if ($link) {
        return $link['customer_code'];
    }
    $code = 'DM-'.strtoupper(bin2hex(random_bytes(4)));
    run('INSERT INTO pharmacy_links (workspace_id,store,customer_code) VALUES (?,?,?)',[$w,$store,$code]);
    audit($w,ROLES['customer'],'Enabled automatic registration at '.$store);
    return $code;
}

function disconnectStore(int $w, string $store, string $code): void
{
    $result = run('DELETE FROM pharmacy_links WHERE workspace_id=? AND store=? AND customer_code=?',[$w,$store,$code]);
    validate($result->rowCount()===1, 'This connection has already changed. Check your account.');
    audit($w,ROLES['customer'],'Disabled automatic registration at '.$store);
}

/** With store-specific consent, issue and link the receipt in one transaction.
 *  The caller holds the workspace lock through consent validation, sale and confirmation.
 */
function checkout(int $w, string $store, int $product, string $batch, int $qty,
    string $invoice, string $customerCode=''): array
{
    validate(in_array($store,STORES,true), 'Choose a demo pharmacy.');
    if ($customerCode !== '') {
        $link = one('SELECT customer_code FROM pharmacy_links WHERE workspace_id=? AND store=?',[$w,$store]);
        validate($link && hash_equals($link['customer_code'],$customerCode),
            'No active connection for that code at this pharmacy. No sale was recorded.');
    }
    $existing = one('SELECT code FROM receipts WHERE workspace_id=? AND store=? AND invoice=?',[$w,$store,$invoice]);
    $code = sell($w,$store,$product,$batch,$qty,$invoice);
    if ($existing) {
        $sync = one('SELECT purchase_id FROM synced_sales WHERE workspace_id=? AND receipt_code=?',[$w,$code]);
        validate((bool)$sync === ($customerCode!==''), 'That invoice already exists with a different linking method.');
        return [$code,$sync['purchase_id'] ?? null];
    }
    audit($w,$store,'Issued invoice '.$invoice);
    if ($customerCode === '') {
        return [$code,null];
    }
    $id = claim($w,$code,availableMarks($w,1)[0]);
    run('INSERT INTO synced_sales (workspace_id,receipt_code,purchase_id,channels)
        SELECT id,?,?,channels FROM workspaces WHERE id=?',[$code,$id,$w]);
    return [$code,$id];
}
