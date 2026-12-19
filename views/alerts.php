<div class="page-title"><div><h1>Alerts</h1><p><?=plural(count($active),'active match')?> · <?=$unread?> unread</p></div>
    <div class="actions"><button class="btn" data-open="finder"><?=icon('pen-line')?>Find by mark</button>
    <?php if ($unread): ?><form method="post"><?=fields('read_all')?><button class="btn"><?=icon('check-check')?>Mark all as read</button></form><?php endif ?></div>
</div>
<?php if (!$events): blank('bell','No alerts yet','New matches and corrections will appear here.'); else: ?>
<section class="panel rows">
    <?php foreach ($events as $a): $stale=!in_array($a,$active,true) && in_array($a['kind'],['Possible','Exact'],true); ?>
        <a class="event" href="/?page=alert&amp;id=<?=$a['id']?>">
            <span class="symbol"><?=mark($a['mark'])?></span>
            <div class="event-main">
                <b><?=h($a['name'])?> <?php if (!$a['read_at']): ?><span class="unread">New</span><?php endif ?></b>
                <small><?=h($a['kind']==='Possible'?'Batch unknown at alert':($a['batch']===null?'Batch unknown':'Batch '.$a['batch']))?> · Purchased <?=niceDate($a['bought_on'])?></small>
                <small><?=eventTime($a['created_at'])?></small>
            </div>
            <?php if ($stale): ?><span class="badge">Replaced</span><?php else: ?><?=badge(match($a['kind']){'Exact'=>'exact','Possible'=>'possible',default=>$a['kind']})?><?php endif ?>
            <?=icon('chevron-right')?>
        </a>
    <?php endforeach ?>
</section>
<?php endif ?>
<p class="note"><?=icon('info',15)?>Read status is separate from recall status. Each affected purchase gets its own message.</p>
