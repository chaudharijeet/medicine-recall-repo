<div class="page-title"><div><h1>Alerts</h1><p><?=plural($activeCount, 'active match')?> · <?=$unread?> unread</p></div>
    <div class="actions"><button class="btn" type="button" data-open="finder"><?=icon('pen-line')?>Find by mark</button>
    <?php if (array_filter($events, static fn($event) => !$event['read_at'])): ?><form method="post"><?=fields('read_all', ['from' => $events[array_key_last($events)]['id'], 'through' => $events[0]['id'], 'pg' => $window['page']])?><button class="btn"><?=icon('check-check')?><?=$window['pages'] > 1 ? 'Mark page as read' : 'Mark all as read'?></button></form><?php endif ?></div>
</div>
<?php if (!$events): blank('bell', 'No alerts yet', 'New recall warnings and updates will appear here.'); else: ?>
<section class="panel rows">
    <?php foreach ($events as $alert):
        $stale = $alert['latest_id'] !== $alert['id'];
        $batchLine = match (true) {
            $alert['kind'] === 'Possible' => "Batch wasn't recorded yet",
            $alert['batch_at_event'] === null => 'Batch unknown',
            default => 'Batch '.$alert['batch_at_event'],
        };
    ?>
        <a class="event" href="/?page=alert&amp;id=<?=$alert['id']?>">
            <span class="symbol"><?=mark($alert['mark'])?></span>
            <div class="event-main">
                <b><?=h($alert['name'])?> <?php if (!$alert['read_at']): ?><span class="unread">New</span><?php endif ?></b>
                <small><?=h($batchLine)?> · Bought <?=niceDate($alert['bought_on'])?></small>
                <small><?=eventTime($alert['created_at'])?></small>
            </div>
            <?php if ($stale): ?><span class="badge">Updated</span><?php else: ?><?=badge(match ($alert['kind']) { 'Exact' => 'exact', 'Possible' => 'possible', default => $alert['kind'] })?><?php endif ?>
            <?=icon('chevron-right')?>
        </a>
    <?php endforeach ?>
</section>
<?php historyLinks($window, 'page=alerts'); endif ?>
<p class="note"><?=icon('info', 15)?>Marking an alert as read does not clear the recall. Each affected packet gets its own alert.</p>
