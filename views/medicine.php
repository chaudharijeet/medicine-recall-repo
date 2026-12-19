<?php $m=$focus['product']; $match=$focus['match']; ?>
<a class="back" href="/"><?=icon('arrow-left')?>My medicines</a>
<div class="page-title">
    <div class="product-title"><?=art($m)?><div><h1><?=h($m['name'])?></h1><p><?=h($m['form'].' · '.$m['maker'])?></p></div></div>
    <button class="btn primary" data-add="<?=$id?>"><?=icon('plus')?>Add another packet</button>
</div>
<?php if ($match): ?>
    <a class="callout <?=$match['kind']==='Exact'?'danger':'caution'?>" href="/?page=alert&amp;id=<?=$match['id']?>">
        <?=icon('triangle-alert',22)?><div><b><?=eventLabel($match)?></b>
        <p><?=h($match['batch']!==null?'Batch '.$match['batch']:'Batch unknown')?> · <?=niceDate($match['bought_on'])?> · <?=h(markName($match['mark']))?> · <?=h($match['packet_state'])?></p></div>
        <strong>Review alert <?=icon('arrow-right')?></strong>
    </a>
<?php endif ?>
<div class="split">
    <section class="panel">
        <h2>Purchase history</h2><p>Open a purchase to check its packet mark and status.</p>
        <div class="timeline">
        <?php foreach ($focus['packets'] as $p): ?>
            <a class="history-entry" href="/?page=packet&amp;id=<?=$p['id']?>">
                <span class="symbol"><?=mark($p['mark'])?></span>
                <div>
                    <b><?=niceDate($p['bought_on'])?> · <?=h($p['pharmacy'])?></b>
                    <small><?=h($p['batch']===null?'Unknown batch':'Batch '.$p['batch'])?> · <?=h(quantity($p))?> · <?=$p['state']?></small>
                    <?=badge(status($p,$byPacket[$p['id']]??null))?>
                </div>
                <?=icon('chevron-right')?>
            </a>
        <?php endforeach ?>
        </div>
    </section>
    <aside class="panel aside">
        <div class="mark-line"><?php foreach(array_slice($focus['packets'],0,3) as $p): ?><span class="symbol"><?=mark($p['mark'])?></span><?php endforeach ?></div>
        <h2>Same medicine, different packets</h2>
        <p>Each purchase gets its own hand-drawn mark, even when the batch is the same. Use the printed batch to confirm a match.</p>
        <button class="link" data-open="finder">Find a packet by mark <?=icon('arrow-right',16)?></button>
    </aside>
</div>
