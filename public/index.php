<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Kolkata');
require __DIR__.'/../app/http.php';
require __DIR__.'/../app/ui.php';

set_exception_handler(static function (Throwable $error): void {
    if (ob_get_level()) {
        ob_clean();
    }
    http_response_code(500);
    // Log only the error class and source location — never SQL, credentials, or medicine details.
    error_log($error::class.' at '.basename($error->getFile()).':'.$error->getLine());
    echo '<h1>Dosemark is unavailable</h1><p>We could not check your medicines right now. Please try again shortly.</p>';
});

function queryParam(string $key): string
{
    $value = $_GET[$key] ?? null;
    return is_string($value) ? trim($value) : '';
}

function findById(array $items, int $id): ?array
{
    return array_find($items, static fn(array $item): bool => (int)$item['id'] === $id);
}

ob_start();
startSession();
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD', 'POST'], true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'HEAD') {
    // Do not create a sample workspace just for a link preview or header check.
    exit;
}
if (!isset($_SESSION['w']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!in_array(queryParam('page'), ['', 'home', 'account', 'alerts', 'purchases', 'claim'], true)) {
        http_response_code(404);
        echo '<h1>Page unavailable</h1><a href="/">Start a new practice visit</a>';
        exit;
    }
    setWorkspace(newWorkspace());
}
$workspaceId = (int)($_SESSION['w'] ?? 0);
$role = $_SESSION['role'] ?? 'customer';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        handlePost($workspaceId, $role);
    } catch (DomainException $error) {
        $_SESSION['flash'] = [$error->getMessage(), 'error'];
        $back = is_string($_POST['back'] ?? null) ? $_POST['back'] : '';
        go(preg_match('/^[a-z0-9=&_-]{0,80}$/iD', $back) ? $back : '');
    }
}
$account = one('SELECT username, channels FROM workspaces WHERE id=?', [$workspaceId]);
if (!$account) {
    session_unset();
    go();
}
if ($account['username'] === null) {
    run('UPDATE workspaces SET touched_at=NOW() WHERE id=? AND touched_at < NOW() - INTERVAL 1 HOUR', [$workspaceId]);
}
$who = $account['username'] ?? 'Guest';
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$page = queryParam('page') ?: 'home';
$id = (int)queryParam('id');
$catalog = products($workspaceId);
$customer = $role === 'customer';
$unread = 0;
$focus = null;
$notices = [];
$latestPurchaseId = 0;
$latestAlertId = 0;

if ($customer) {
    $summary = customerSummary($workspaceId);
    $unread = (int)$summary['unread'];
    $latestAlertId = (int)$summary['latestAlert'];
    $latestPurchaseId = (int)$summary['latestPurchase'];
    $marks = availableMarks($workspaceId);
    $finder = rows('SELECT id, mark FROM purchases WHERE workspace_id=? ORDER BY bought_on DESC, id DESC LIMIT '.(HISTORY_SIZE + 1), [$workspaceId]);
    $largeHistory = count($finder) > HISTORY_SIZE;
    if ($largeHistory) array_pop($finder);
    $requestedPage = (int)queryParam('pg');
    $packets = $active = $byPacket = $groups = [];
    switch ($page) {
        case 'home':
            $packets = purchases($workspaceId);
            $active = activeAlerts($workspaceId);
            break;
        case 'purchases':
            $filtered = queryParam('filtered') === '1' && isset($_SESSION['history']);
            [$scope, $term] = $filtered ? $_SESSION['history'] : ['all', ''];
            [$packets, $window] = purchaseHistory($workspaceId, $requestedPage, null, $scope, $term, matchingMarks($term));
            $active = activeAlerts($workspaceId, null, array_column($packets, 'id'));
            break;
        case 'medicine':
            // Keep links to old spelling variants useful after the catalogue migration.
            $alias = one('SELECT canonical_id FROM catalogue_aliases WHERE workspace_id=? AND old_id=?', [$workspaceId, $id]);
            if ($alias) $id = (int)$alias['canonical_id'];
            [$packets, $window] = purchaseHistory($workspaceId, $requestedPage, $id);
            $active = activeAlerts($workspaceId, $id);
            break;
        case 'packet':
            $packets = rows(PACKET_COLUMNS.PACKET_JOIN.' AND p.id=?', [$workspaceId, $id]);
            $active = activeAlerts($workspaceId, null, [$id]);
            break;
        case 'alerts':
            $counts = one("SELECT COUNT(*) AS total, COUNT(CASE WHEN 1=1".LIVE_EVENT." THEN 1 END) AS live
                FROM alerts a WHERE a.workspace_id=?", [$workspaceId]);
            $activeCount = (int)$counts['live'];
            $window = historyWindow((int)$counts['total'], $requestedPage);
            $events = alerts($workspaceId, $window['offset']);
            break;
    }
    foreach ($active as $alert) {
        $byPacket[$alert['purchase_id']] ??= $alert;
    }
    if ($page === 'home' || $page === 'medicine') $groups = groupPackets($packets, $byPacket);
    $views = [
        'home' => 'My medicines',
        'purchases' => 'Purchases',
        'alerts' => 'Alerts',
        'account' => 'Your account',
        'medicine' => 'Medicine history',
        'packet' => 'Packet details',
        'alert' => 'Recall details',
        'claim' => 'Review purchase',
    ];
    $focus = match ($page) {
        'medicine' => $groups[$id] ?? null,
        'packet' => findById($packets, $id),
        'alert' => one(EVENT_QUERY.' AND a.id=?', [$workspaceId, $id]),
        default => null,
    };
    if ($page === 'claim') {
        try {
            $focus = receipt($workspaceId, $_SESSION['pending_receipt'] ?? '');
        } catch (DomainException $error) {
            $_SESSION['flash'] = [$error->getMessage(), 'error'];
            go('page=purchases');
        }
    }
    if (!isset($views[$page]) || (in_array($page, ['medicine', 'packet', 'alert'], true) && !$focus)) {
        http_response_code(404);
        $page = 'missing';
    }
    $title = $views[$page] ?? 'Unavailable';
} else {
    $notices = notices($workspaceId);
    $page = in_array($role, ['cedar', 'river'], true) ? 'pharmacy' : 'review';
    $title = ROLES[$role];
}
require __DIR__.'/../views/layout.php';
