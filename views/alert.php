<?php
$a=$focus;
$latest = array_values(array_filter($events,fn($e)=>$e['notice_id']===$a['notice_id'] && $e['purchase_id']===$a['purchase_id']))[0];
$stale = $latest['id']!==$a['id'];
$liveAlert = !$stale && in_array($a['kind'],['Exact','Possible'],true);
?>
<a class="back" href="/?page=alerts"><?=icon('arrow-left')?>All alerts</a>
<div class="page-title">
    <div><h1><?=$stale?'Replaced alert':eventLabel($a)?></h1><p>Demo notice <?=h($a['reference'])?> · <?=eventTime($a['created_at'])?></p></div>
    <?php if (!$a['read_at']): ?><form method="post"><?=fields('read',['id'=>$id])?><button class="btn"><?=icon('check-check')?>Mark as read</button></form><?php endif ?>
</div>
<?php if ($stale): ?>
    <a class="callout info" href="/?page=alert&amp;id=<?=$latest['id']?>">A more recent update replaces this message. <strong>See update <?=icon('arrow-right')?></strong></a>
<?php else: ?>
    <div class="callout <?=$liveAlert?'danger':'info'?>"><?=icon($liveAlert?'triangle-alert':'info',23)?><p><?=alertCopy($a)?></p></div>
<?php endif ?>
<div class="split">
    <div class="stack">
        <section class="panel">
            <div class="product-title"><?=art($a)?><div><h2><?=h($a['name'])?></h2><p><?=h($a['form'].' · '.$a['maker'])?></p></div></div>
            <dl class="facts">
                <dt>Recall scope</dt><dd><?=h($a['target_batch']===null?'All batches':'Batch '.$a['target_batch'])?></dd>
                <dt>Registered batch</dt><dd><?=h($a['batch']??'Unknown')?></dd>
                <dt>Purchase</dt><dd><?=niceDate($a['bought_on'])?> · <?=h(quantity($a))?></dd>
                <dt>Pharmacy</dt><dd><?=h($a['pharmacy'])?></dd>
                <dt>Packet status</dt><dd><?=h($a['packet_state'])?></dd>
            </dl>
            <h3>Reason for the demo notice</h3>
            <p><?=h($a['reason'])?></p>
            <p class="note">Simulated by the notice editor and reviewer. No connection to a regulatory authority.</p>
            <a class="link" href="/?page=packet&amp;id=<?=$a['purchase_id']?>">Open purchase <?=icon('arrow-right',16)?></a>
        </section>
        <section class="panel">
            <h2>Message previews</h2>
            <p>No messages leave this workspace. These are examples of how your selected channels would look.</p>
            <?php foreach (array_filter(explode(',',$a['channels'])) as $channel): ?>
                <details class="channel">
                    <summary><?=icon(['Email'=>'mail','SMS'=>'smartphone','WhatsApp'=>'message-circle'][$channel])?><?=h($channel)?> <?=icon('chevron-down',16)?></summary>
                    <p>Dosemark demo · <?=h(eventLabel($a))?> · Ref <?=h($a['reference'])?>. Check the packet marked “<?=h(markName($a['mark']))?>”. Contact your pharmacist to verify the notice and printed batch. Never share an OTP.</p>
                </details>
            <?php endforeach ?>
            <a class="link" href="/?page=account">Manage previews <?=icon('arrow-right',16)?></a>
        </section>
    </div>
    <aside class="panel aside centered">
        <h2>Find this packet</h2>
        <div class="big-mark"><?=mark($a['mark'])?></div>
        <h3><?=markName($a['mark'])?></h3>
        <p>Look for this mark on your envelope. Check the name, strength and manufacturer, then compare the printed batch.</p>
        <?php if ($liveAlert && $a['target_batch']!==null): ?>
            <form id="compare" class="stack" data-product="<?=$a['product_id']?>" data-batch="<?=h($a['target_batch'])?>">
                <label>Printed batch on this packet<input type="text" name="compare" placeholder="As printed, including zeros" autocomplete="off" required maxlength="32"></label>
                <button class="btn primary">Compare batch</button>
                <button type="button" class="btn" data-compare-scan><?=icon('scan-line')?>Read from photo</button>
                <output aria-live="polite"></output>
            </form>
        <?php endif ?>
        <small>If you can’t identify a strip, don’t guess. Check the bill or contact your pharmacist. Never change treatment based on this demo.</small>
        <button class="link" data-open="finder">See your other marks <?=icon('arrow-right',16)?></button>
    </aside>
</div>
