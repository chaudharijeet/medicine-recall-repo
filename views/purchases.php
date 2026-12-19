<div class="page-title">
    <div><h1>Purchases</h1><p>Every purchase, including finished packets.</p></div>
    <div class="actions">
        <button class="btn" data-open="finder"><?=icon('pen-line')?>Find by mark</button>
        <button class="btn" data-open="receipt"><?=icon('receipt-text')?>Link receipt</button>
        <button class="btn primary" data-add><?=icon('plus')?>Add medicine</button>
    </div>
</div>
<section data-collection>
    <div class="toolbar">
        <div class="tabs">
            <button data-filter="all" aria-pressed="true">All purchases</button>
            <button data-filter="current" aria-pressed="false">Current</button>
            <button data-filter="past" aria-pressed="false">Past</button>
        </div>
        <label class="search"><?=icon('search')?><input type="search" data-search aria-label="Search purchases" placeholder="Medicine, pharmacy, batch…"></label>
    </div>
    <div class="panel rows">
        <?php foreach ($packets as $p): ?>
        <a class="record" data-item="<?=h(implode(' ',[$p['batch'],$p['name'],$p['maker'],$p['pharmacy'],markName($p['mark'])]))?>" data-groups="all <?=$p['state']==='Current'?'current':'past'?>" href="/?page=packet&amp;id=<?=$p['id']?>">
            <?=art($p)?>
            <div class="identity"><h3><?=h($p['name'])?></h3><small><?=h(quantity($p))?> · <?=h($p['state'])?></small></div>
            <div class="bought"><?=niceDate($p['bought_on'])?><small><?=h($p['pharmacy'])?></small></div>
            <div class="batch-col"><span class="symbol"><?=mark($p['mark'])?></span><?=h($p['batch']??'Unknown')?></div>
            <div class="row-state"><?=badge(status($p,$byPacket[$p['id']]??null))?></div>
            <?=icon('chevron-right')?>
        </a>
        <?php endforeach ?>
    </div>
    <div data-empty hidden><?php blank('receipt-text','No purchases found','Try another medicine, pharmacy or batch number.'); ?></div>
</section>
