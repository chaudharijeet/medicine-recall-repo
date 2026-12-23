<div class="page-title">
    <div><h1>Purchases</h1><p>Every packet you saved, including finished ones.</p></div>
    <div class="actions">
        <button class="btn" type="button" data-open="finder"><?=icon('pen-line')?>Find by mark</button>
        <button class="btn" type="button" data-open="receipt"><?=icon('receipt-text')?>Link receipt</button>
        <button class="btn primary" type="button" data-add><?=icon('plus')?>Add medicine</button>
    </div>
</div>
<?php $serverSearch = $largeHistory || $filtered; ?>
<section <?=$serverSearch ? '' : 'data-collection'?>>
    <?php if ($serverSearch): ?>
    <form method="post" class="history-search">
        <?=fields('filter_history', ['back' => 'page=purchases'])?>
        <label>Search all purchases<input type="search" name="term" maxlength="80" value="<?=h($term)?>" placeholder="Medicine, shop, batch or mark" autocomplete="off"></label>
        <label>Status<select name="scope">
            <?php foreach (['all' => 'All purchases', 'current' => 'Current', 'past' => 'Past'] as $key => $label): ?>
            <option value="<?=$key?>" <?=$scope === $key ? 'selected' : ''?>><?=$label?></option>
            <?php endforeach ?>
        </select></label>
        <button class="btn primary">Search</button>
        <?php if ($filtered): ?><a class="btn" href="/?page=purchases">Clear</a><?php endif ?>
    </form>
    <?php else: ?>
    <div class="toolbar">
        <div class="tabs" role="group" aria-label="Filter purchases">
            <button type="button" data-filter="all" aria-pressed="true">All purchases</button>
            <button type="button" data-filter="current" aria-pressed="false">Current</button>
            <button type="button" data-filter="past" aria-pressed="false">Past</button>
        </div>
        <label class="search"><?=icon('search')?><input type="search" data-search aria-label="Search purchases" placeholder="Medicine, shop, batch…"></label>
    </div>
    <?php endif ?>
    <div class="panel rows">
        <?php foreach ($packets as $packet): ?>
        <a class="record" data-item="<?=h(implode(' ', [$packet['batch'], $packet['name'], $packet['maker'], $packet['form'], $packet['pharmacy'], markName($packet['mark'])]))?>" data-groups="all <?=$packet['state'] === 'Current' ? 'current' : 'past'?>" href="/?page=packet&amp;id=<?=$packet['id']?>">
            <?=art($packet)?>
            <div class="identity"><h3><?=h($packet['name'])?></h3><small><?=h(quantity($packet))?> · <?=h($packet['state'])?></small></div>
            <div class="bought"><?=niceDate($packet['bought_on'])?><small><?=h($packet['pharmacy'])?></small></div>
            <div class="batch-col"><span class="symbol"><?=mark($packet['mark'])?></span><?=h($packet['batch'] ?? 'Unknown')?></div>
            <div class="row-state"><?=badge(status($packet, $byPacket[$packet['id']] ?? null))?></div>
            <?=icon('chevron-right')?>
        </a>
        <?php endforeach ?>
    </div>
    <?php historyLinks($window, 'page=purchases'.($filtered ? '&filtered=1' : '')); ?>
    <div data-empty <?=$packets ? 'hidden' : ''?>>
        <?php blank('receipt-text', 'No purchases match', 'Try clearing your search or picking another tab.'); ?>
        <?php if (!$serverSearch): ?><div class="empty-actions"><button type="button" class="btn" data-reset-filter>Show all purchases</button></div><?php endif ?>
    </div>
</section>
