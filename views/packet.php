<?php $p=$focus; $match=$byPacket[$id]??null;$added=$query('new')==='1'; ?>
<a class="back" href="/?page=medicine&amp;id=<?=$p['product_id']?>"><?=icon('arrow-left')?>Purchase history</a>
<div class="page-title">
    <div class="product-title"><?=art($p)?><div><h1><?=h($p['name'])?></h1><p><?=h($p['form'].' · '.$p['maker'])?></p></div></div>
    <?=badge(status($p,$match))?>
</div>
<?php if ($added): ?>
<div class="flash ok"><?=icon('circle-check',20)?>Packet saved. Draw your mark on the outer envelope now.<button data-dismiss aria-label="Dismiss"><?=icon('x')?></button></div>
<?php endif ?>
<?php foreach ($active as $notice): if ($notice['purchase_id']!==$id) continue; ?>
<a class="callout <?=$notice['kind']==='Exact'?'danger':'caution'?>" href="/?page=alert&amp;id=<?=$notice['id']?>">
    <?=icon('triangle-alert',22)?><div><b><?=eventLabel($notice)?> · <?=h($notice['reference'])?></b><p><?=alertCopy($notice)?></p></div><strong>Review alert <?=icon('arrow-right')?></strong>
</a>
<?php endforeach ?>
<?php $auto=one('SELECT channels FROM synced_sales WHERE workspace_id=? AND purchase_id=?',[$w,$id]); ?>
<div class="split packet-layout">
    <section class="panel">
        <h2>Packet details</h2>
        <dl class="facts">
            <dt>Batch number</dt><dd><?=h($p['batch']??'Unknown')?></dd>
            <dt>Quantity</dt><dd><?=h(quantity($p))?></dd>
            <dt>Purchase date</dt><dd><?=niceDate($p['bought_on'])?></dd>
            <dt>Pharmacy</dt><dd><?=h($p['pharmacy'])?></dd>
            <dt>Expiry month</dt><dd><?=$p['expires_on']?date('M Y',strtotime($p['expires_on'])):'Not recorded'?></dd>
            <dt>Added via</dt><dd><?=$auto?'Connected pharmacy':($p['source']==='Pharmacy'?'Pharmacy receipt':($p['source']==='Scan'?'Photo and review':'Manual entry'))?></dd>
        </dl>
        <?php if ($p['batch']===null): ?>
        <div class="callout caution compact"><?=icon('circle-alert')?><div><b>Batch missing</b><p>Check the strip or bill for “B.No.” or “LOT”. If it’s unreadable, leave this unknown. A mark alone can’t identify the batch.</p></div></div>
        <form method="post" class="stack separated">
            <?=fields('batch',['id'=>$id,'back'=>'page=packet&id='.$id])?>
            <label>Printed batch number<input name="batch" maxlength="32" required placeholder="Enter exactly as printed" autocomplete="off"></label>
            <small>Once added, the batch is locked to this purchase.</small>
            <button class="btn primary">Save and check batch</button>
        </form>
        <?php endif ?>
        <form method="post" class="stack separated">
            <?=fields('state',['id'=>$id,'back'=>'page=packet&id='.$id])?>
            <label>Packet status<select name="state"><?php foreach (STATES as $state): ?><option <?=$state===$p['state']?'selected':''?>><?=$state?></option><?php endforeach ?></select></label>
            <small>Finished, returned and disposed packets stay in purchase history and continue to receive demo notices.</small>
            <button class="btn">Update status</button>
        </form>
    </section>
    <aside class="panel aside centered">
        <h2>Your packet mark</h2>
        <div class="big-mark"><?=mark($p['mark'])?></div>
        <h3><?=markName($p['mark'])?></h3>
        <p>Draw this on the outer envelope. Don’t cover printed details, open the packet or damage the seal.</p>
        <a class="btn" href="/">Back to my medicines</a>
        <div><button class="link" data-open="finder">Find another mark <?=icon('arrow-right',16)?></button></div>
        <?php if ($auto): ?>
            <section class="separated">
                <h3>Purchase confirmation</h3>
                <p>Simulated messages only. No personal details or photos are sent.</p>
                <?php messagePreviews($auto['channels'],'Dosemark demo. '.$p['pharmacy'].' saved a packet. Mark the outer envelope "'.markName($p['mark']).'". Keep printed details visible. Ask the shop about errors.'); ?>
            </section>
        <?php endif ?>
    </aside>
</div>
