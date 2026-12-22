<?php
declare(strict_types=1);

require_once __DIR__.'/database.php';

const HISTORY_SIZE = 25;

function customerSummary(int $workspaceId): array
{
    return one('SELECT
        (SELECT COALESCE(MAX(id),0) FROM alerts WHERE workspace_id=?) AS latestAlert,
        (SELECT COUNT(*) FROM alerts WHERE workspace_id=? AND read_at IS NULL) AS unread,
        (SELECT COALESCE(MAX(id),0) FROM purchases WHERE workspace_id=?) AS latestPurchase',
        [$workspaceId, $workspaceId, $workspaceId]);
}

function historyWindow(int $total, int $requested): array
{
    $pages = max(1, (int)ceil($total / HISTORY_SIZE));
    $page = min(max(1, $requested), $pages);
    return ['page' => $page, 'pages' => $pages, 'total' => $total, 'offset' => ($page - 1) * HISTORY_SIZE];
}

const PACKET_JOIN = ' FROM purchases p JOIN products m ON m.workspace_id=p.workspace_id AND m.id=p.product_id
    WHERE p.workspace_id=?';
const PACKET_COLUMNS = 'SELECT p.*, m.name, m.maker, m.form, m.art';
const PACKET_ORDER = ' ORDER BY p.bought_on DESC, p.id DESC';

function purchases(int $workspaceId): array
{
    return rows(PACKET_COLUMNS.PACKET_JOIN.PACKET_ORDER, [$workspaceId]);
}

function purchaseHistory(int $workspaceId, int $page, ?int $productId = null, string $scope = 'all',
    string $term = '', array $matchingMarks = []): array
{
    $where = PACKET_JOIN;
    $args = [$workspaceId];
    if ($productId !== null) {
        $where .= ' AND p.product_id=?';
        $args[] = $productId;
    }
    $where .= match ($scope) {
        'current' => " AND p.state='Current'",
        'past' => " AND p.state<>'Current'",
        default => '',
    };
    if ($term !== '') {
        // Search is literal, even for % strengths and underscores inside batch codes.
        $where .= " AND (LOCATE(LOWER(?),LOWER(CONCAT_WS(' ',p.batch,m.maker,p.pharmacy,m.form,
                       IF(p.mark BETWEEN 17 AND 4294967295, CONCAT('M',CAST(p.mark AS SIGNED)-16),''))))>0
                    OR LOCATE(LOWER(?),LOWER(m.name))>0";
        array_push($args, $term, catalogueName($term));
        if ($matchingMarks) {
            $where .= ' OR p.mark IN ('.implode(',', array_fill(0, count($matchingMarks), '?')).')';
            array_push($args, ...array_values($matchingMarks));
        }
        $where .= ')';
    }
    $window = historyWindow((int)one('SELECT COUNT(*) AS total'.$where, $args)['total'], $page);
    $packets = rows(PACKET_COLUMNS.$where.PACKET_ORDER.' LIMIT '.HISTORY_SIZE.' OFFSET '.$window['offset'], $args);
    return [$packets, $window];
}

// Scope the "latest" lookup to this packet and notice, even on page two of the inbox.
const LATEST_EVENT = '(SELECT MAX(recent.id) FROM alerts recent WHERE recent.workspace_id=a.workspace_id
    AND recent.purchase_id=a.purchase_id AND recent.notice_id=a.notice_id)';
const EVENT_QUERY = 'SELECT a.*, '.LATEST_EVENT.' AS latest_id,
    n.reference, n.reason, n.batch AS target_batch, n.state AS notice_state,
    n.published_at, n.withdrawn_at, p.bought_on, p.pharmacy, p.mark, p.batch,
    p.product_id, p.quantity, p.state AS packet_state, m.name, m.maker, m.form, m.art
    FROM alerts a
    JOIN notices n ON a.workspace_id=n.workspace_id AND n.id=a.notice_id
    JOIN purchases p ON a.workspace_id=p.workspace_id AND p.id=a.purchase_id
    JOIN products m ON a.workspace_id=m.workspace_id AND m.id=p.product_id
    WHERE a.workspace_id=?';
const LIVE_EVENT = " AND a.kind IN ('Exact','Possible') AND a.id=".LATEST_EVENT;

function alerts(int $workspaceId, ?int $offset = null): array
{
    $limit = $offset === null ? '' : ' LIMIT '.HISTORY_SIZE.' OFFSET '.max(0, $offset);
    return rows(EVENT_QUERY.' ORDER BY a.id DESC'.$limit, [$workspaceId]);
}

function activeAlerts(int $workspaceId, ?int $productId = null, ?array $packetIds = null): array
{
    if ($packetIds === []) return [];
    $query = EVENT_QUERY.LIVE_EVENT;
    $args = [$workspaceId];
    if ($productId !== null) {
        $query .= ' AND p.product_id=?';
        $args[] = $productId;
    }
    if ($packetIds !== null) {
        $query .= ' AND a.purchase_id IN ('.implode(',', array_fill(0, count($packetIds), '?')).')';
        array_push($args, ...array_values($packetIds));
    }
    return currentMatches(rows($query.' ORDER BY a.id DESC', $args));
}

function markInboxRead(int $workspaceId, int $from, int $through): void
{
    run('UPDATE alerts SET read_at=NOW() WHERE workspace_id=? AND id BETWEEN ? AND ? AND read_at IS NULL',
        [$workspaceId, $from, $through]);
}
