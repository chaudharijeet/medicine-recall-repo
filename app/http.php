<?php
declare(strict_types=1);
require_once __DIR__.'/demo.php';

function startSession(): void
{
    ini_set('display_errors','0');
    ini_set('session.use_strict_mode','1');
    ini_set('session.use_only_cookies','1');
    ini_set('session.gc_maxlifetime','28800');
    session_name('dosemark');
    session_set_cookie_params([
        'httponly'=>true, 'samesite'=>'Lax', 'path'=>'/',
        'secure'=>getenv('SECURE_COOKIES') === '1' || isset($_SERVER['HTTPS']),
    ]);
    if (!session_start()) {
        throw new RuntimeException('Session storage is unavailable.');
    }
    header_remove('X-Powered-By');
    header('Cache-Control: private, no-store');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'wasm-unsafe-eval'; style-src 'self'; img-src 'self' data: blob:; worker-src 'self' blob:; connect-src 'self' blob:; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('X-Frame-Options: DENY');
    header('Permissions-Policy: camera=(self), microphone=(), geolocation=()');
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function setWorkspace(int $w): void
{
    session_regenerate_id(true);
    $_SESSION = ['w'=>$w,'role'=>'customer','csrf'=>bin2hex(random_bytes(32))];
}

function go(string $query='', string $info=''): never
{
    if ($info !== '') {
        $_SESSION['flash'] = [$info,'ok'];
    }
    header('Location: /'.($query !== '' ? '?'.$query : ''), true, 303);
    exit;
}

function input(string $field, int $max=100, bool $required=true): string
{
    $v = $_POST[$field] ?? '';
    validate(is_string($v), 'Invalid field.');
    if ($field === 'reason') {
        $v = str_replace(["\r\n","\r","\n"], ' ', $v);
    }
    $v = trim($v);
    validate(!$required || $v !== '', 'Fill in all the required fields.');
    validate(preg_match('/^[^\p{C}]{0,'.$max.'}$/uD',$v)===1, 'Check the length and characters in your entry.');
    return $v;
}

function idField(string $name='id'): int
{
    $id = filter_var($_POST[$name] ?? null,FILTER_VALIDATE_INT);
    validate($id !== false && $id>0,'Choose a valid record.');
    return $id;
}

function validDay(string $value): bool
{
    $day = DateTimeImmutable::createFromFormat('!Y-m-d',$value);
    return $day && $day->format('Y-m-d')===$value && $value >= '1900-01-01';
}

function actionsFor(string $role): array
{
    $common = ['role','logout'];
    $specific = match ($role) {
        'customer' => ['add','state','batch','read','read_all','settings','signup','login','lookup','claim','connect','disconnect'],
        'cedar','river' => ['sale'],
        'editor' => ['draft'],
        'reviewer' => ['publish','withdraw'],
        default => [],
    };
    return [...$common,...$specific];
}

function loginOrSave(int $w, string $action): never
{
    $user = strtolower(input('username',30));
    $pass = $_POST['password'] ?? '';
    validate(preg_match('/^[a-z0-9_-]{3,30}$/D',$user)===1, 'Use 3–30 letters, numbers, hyphens or underscores.');
    validate(is_string($pass) && strlen($pass)>=12 && strlen($pass)<=72 && !str_contains($pass,"\0"), 'Use 12–72 bytes for the practice password.');
    // Fixed-window throttling per account, including across browser sessions.
    $bucket = hash('sha256',$user);
    run('INSERT INTO login_attempts (bucket) VALUES (?) ON DUPLICATE KEY UPDATE
        attempts=IF(started < NOW()-INTERVAL 10 MINUTE,1,LEAST(attempts+1,100)),
        started=IF(attempts=1,NOW(),started)',[$bucket]);
    validate(one('SELECT attempts FROM login_attempts WHERE bucket=?',[$bucket])['attempts']<=8,
        'Too many attempts. Wait 10 minutes before trying again.');
    $account = one('SELECT id,password_hash FROM workspaces WHERE username=?',[$user]);
    if ($action==='signup') {
        validate(!$account, 'Choose a different demo username.');
        $update = run('UPDATE workspaces SET username=?, password_hash=? WHERE id=? AND username IS NULL',
            [$user,password_hash($pass, PASSWORD_DEFAULT),$w]);
        validate($update->rowCount()===1,'This demo already has an account.');
        setWorkspace($w);
    } else {
        $dummy = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
        validate(password_verify($pass, $account['password_hash'] ?? $dummy) && $account, 'Check your demo username and password.');
        setWorkspace((int)$account['id']);
    }
    run('DELETE FROM login_attempts WHERE bucket=?', [$bucket]);
    go('', $action==='login' ? 'Welcome back.' : 'Practice account saved. Sign in to return to this workspace.');
}

function handlePost(int $w, string $role): never
{
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'],$_POST['csrf'])) {
        http_response_code(403);
        exit('Session expired. Reload Dosemark and try again.');
    }
    $action=input('action',20);
    if (!in_array($action,actionsFor($role),true)) {
        http_response_code(403);
        exit('This action is unavailable in the selected demo role.');
    }
    if ($action==='role') {
        $next=input('role',15);
        validate(isset(ROLES[$next]),'Choose a demo role.');
        unset($_SESSION['pending_receipt'], $_SESSION['issued_receipt']);
        $_SESSION['role']=$next;
        $_SESSION['csrf']=bin2hex(random_bytes(32));
        go();
    }
    if ($action==='logout') {
        setWorkspace(newWorkspace());
        go('', 'Signed out. A fresh practice workspace is open.');
    }
    if ($action==='login' || $action==='signup') {
        loginOrSave($w,$action);
    }

    if ($action==='lookup') {
        // Keep receipt tokens in POST and the server session, never in a URL or referrer.
        unset($_SESSION['pending_receipt']);
        $receipt=receipt($w,strtoupper(input('code',12)));
        $_SESSION['pending_receipt']=$receipt['code'];
        go('page=claim');
    }

    $result = atomic(function () use ($w,$role,$action) {
        // Serialise writes only inside this visitor's sandbox.
        validate((bool)one('SELECT id FROM workspaces WHERE id=? FOR UPDATE',[$w]),'Workspace not found.');
        run('UPDATE workspaces SET touched_at=NOW() WHERE id=?',[$w]);
        return change($w,$role,$action);
    });
    if ($action==='claim') {
        unset($_SESSION['pending_receipt']);
    }
    go(...$result);
}

function change(int $w, string $role, string $action): array
{
    switch ($action) {
        case 'add':
            $key = input('key',32);
            validate((bool)preg_match('/^[0-9a-f]{32}$/D',$key),'Invalid request reference.');
            $old = one('SELECT id FROM purchases WHERE workspace_id=? AND request_key=?',[$w,$key]);
            if ($old) {
                return ['page=packet&id='.$old['id'],'Already registered.'];
            }
            $product = input('product')==='new'
                ? newProduct($w,input('name',58),input('maker',48),input('form',20))
                : idField('product');
            $batch = isset($_POST['unknown']) ? null : input('batch',32);
            $date = input('bought',10);
            validate(validDay($date) && $date <= today(), 'Enter a valid purchase date, today or earlier.');
            $exp = input('expiry',7,false);
            validate($exp === '' || (validDay($exp.'-01') && $exp >= substr($date,0,7)), 'Check the expiry month against the purchase date.');
            $source = isset($_POST['scanned']) ? 'Scan' : 'Manual';
            validate($source !== 'Scan' || isset($_POST['verified']), 'Check the scanned details before saving.');
            $id = recordPacket($w,$product,$batch,idField('qty'),input('pharmacy',60,false) ?: 'Not recorded',
                $date,$exp ? date('Y-m-t',strtotime($exp.'-01')) : null,idField('mark'),$key,$source);
            return ["page=packet&id=$id&new=1"];
        case 'state':
            $state = input('state');
            $id = idField();
            validate(in_array($state,STATES,true) && one('SELECT id FROM purchases WHERE id=? AND workspace_id=?',[$id,$w]), 'Unknown packet or status.');
            run('UPDATE purchases SET state=? WHERE workspace_id=? AND id=?',[$state,$w,$id]);
            return ["page=packet&id=$id", 'Packet status updated. Recall monitoring continues.'];
        case 'batch':
            $id = idField();
            addBatch($w,$id,input('batch',32));
            return ["page=packet&id=$id",'Batch added and checked against published demo notices.'];
        case 'read':
            $id=idField();
            run('UPDATE alerts SET read_at=COALESCE(read_at,NOW()) WHERE workspace_id=? AND id=?',[$w,$id]);
            return ["page=alert&id=$id", 'Marked as read. Reading a message does not change its recall status.'];
        case 'read_all':
            run('UPDATE alerts SET read_at=NOW() WHERE workspace_id=? AND read_at IS NULL',[$w]);
            return ['page=alerts','All messages marked as read.'];
        case 'settings':
            $selected = array_filter(CHANNELS,static fn($c)=>isset($_POST[$c]));
            run('UPDATE workspaces SET channels=? WHERE id=?',[implode(',',$selected),$w]);
            return ['page=account','Message preview preferences saved.'];
        case 'connect':
            validate(isset($_POST['consent']), 'Confirm automatic registration at this pharmacy.');
            connectStore($w,input('store',60));
            return ['page=account#pharmacies','Connection created. Use your pharmacy code at the demo checkout.'];
        case 'disconnect':
            disconnectStore($w,input('store',60),input('customer_code',11));
            return ['page=account#pharmacies','Disconnected. Earlier purchases remain in your history.'];
        case 'sale':
            [$code,$purchase]=checkout($w,ROLES[$role],idField('product'),input('batch',32),idField('qty'),
                input('invoice',25),strtoupper(input('customer_code',11,false)));
            $_SESSION['issued_receipt']=$code;
            if ($purchase) {
                $_SESSION['synced_purchase']=$purchase;
                return ['', 'Purchase linked. Draw the mark below on the outer envelope.'];
            }
            return ['', 'Sale saved. Share the code with the customer in this demo.'];
        case 'claim':
            validate(isset($_POST['consent']), 'Confirm that you want to associate this receipt with your demo account.');
            $code = input('code',12);
            validate(hash_equals($_SESSION['pending_receipt']??'', $code), 'Review your receipt again before linking.');
            $id=claim($w,$code,idField('mark'));
            return ["page=packet&id=$id&new=1"];
        case 'draft':
            $ref=input('reference',32);
            $id=draft($w,idField('product'),isset($_POST['all_batches']) ? null : input('batch',32),$ref,input('reason',350));
            audit($w,ROLES[$role],"Submitted draft $ref (#$id)");
            return ['', 'Draft submitted. Switch to Reviewer to publish it.'];
        case 'publish':
        case 'withdraw':
            validate(isset($_POST['confirm']), 'Confirm you checked the simulated notice.');
            $id=idField();
            review($w,$id,$action==='withdraw');
            audit($w,ROLES[$role],($action==='withdraw'?'Withdrew':'Published')." notice #$id");
            return ['', 'Notice updated. Open the Customer demo to check the inbox.'];
    }
    throw new DomainException('Unknown action.');
}
