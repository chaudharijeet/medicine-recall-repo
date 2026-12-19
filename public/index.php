<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Kolkata');
require __DIR__.'/../app/http.php';
require __DIR__.'/../app/ui.php';

set_exception_handler(static function(Throwable $error): void {
    if (ob_get_level()) { ob_clean(); }
    http_response_code(500);
    // Log only an opaque error class and position. Avoid SQL, secrets and packet details.
    error_log($error::class.' at '.basename($error->getFile()).':'.$error->getLine());
    echo '<h1>Dosemark is unavailable</h1><p>Monitoring could not be checked. Please try again later.</p>';
});
ob_start();
startSession();
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET','HEAD','POST'], true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}
if ($_SERVER['REQUEST_METHOD']==='HEAD') {
    // Do not seed an entire demo just for a link preview or header check.
    exit;
}
if (!isset($_SESSION['w']) && $_SERVER['REQUEST_METHOD']==='GET') {
    setWorkspace(newWorkspace());
}
$w = (int)($_SESSION['w'] ?? 0);
$role = $_SESSION['role'] ?? 'customer';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        handlePost($w,$role);
    } catch (DomainException $e) {
        $_SESSION['flash']=[$e->getMessage(),'error'];
        $back = is_string($_POST['back'] ?? null)? $_POST['back'] : '';
        go(preg_match('/^[a-z0-9=&_-]{0,80}$/iD',$back)?$back:'');
    }
}
$account = one('SELECT username,channels FROM workspaces WHERE id=?',[$w]);
if (!$account) {
    session_unset();
    go();
}
$who = $account['username'] ?? 'Guest';
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$query = static fn(string $k): string => is_string($_GET[$k]??null)?trim($_GET[$k]):'';
$page = $query('page') ?: 'home';
$id = (int)$query('id');
$catalog = products($w);
$notices = notices($w);
$customer = $role==='customer';
$unread=0;
$focus=null;
if ($customer) {
    $packets = purchases($w);
    $events = alerts($w);
    $unread = count(array_filter($events,static fn($a)=>!$a['read_at']));
    $active = currentMatches($events);
    $byPacket = [];
    foreach ($active as $a) {
        $byPacket[$a['purchase_id']] ??= $a;
    }
    $groups = groupPackets($packets,$byPacket);
    $marks = availableMarks($w);
    $views = [
        'home'=>'My medicines', 'purchases'=>'Purchases', 'alerts'=>'Alerts', 'account'=>'Your account',
        'medicine'=>'Medicine history', 'packet'=>'Packet details', 'alert'=>'Recall details', 'claim'=>'Review purchase',
    ];
    $focus = match($page) {
        'medicine'=>$groups[$id] ?? null,
        'packet'=>array_column($packets,null,'id')[$id] ?? null,
        'alert'=>array_column($events,null,'id')[$id] ?? null,
        default=>null,
    };
    if ($page==='claim') {
        try {
            $focus=receipt($w,$_SESSION['pending_receipt']??'');
        } catch (DomainException $e) {
            $_SESSION['flash']=[$e->getMessage(),'error'];
            go('page=purchases');
        }
    }
    if (!isset($views[$page]) || (in_array($page,['medicine','packet','alert'],true) && !$focus)) {
        http_response_code(404);
        $page='missing';
    }
    $title=$views[$page]??'Unavailable';
} else {
    $page = in_array($role,['cedar','river'],true) ? 'pharmacy' : 'review';
    $title=ROLES[$role];
}
require __DIR__.'/../views/layout.php';
