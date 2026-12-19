<?php
$store=ROLES[$role];
$issued=$_SESSION['issued_receipt']??null;
unset($_SESSION['issued_receipt']);
$receipts=rows('SELECT r.*,m.name,m.form,m.maker,m.art,p.mark FROM receipts r
    LEFT JOIN synced_sales s ON s.workspace_id=r.workspace_id AND s.receipt_code=r.code
    LEFT JOIN purchases p ON p.workspace_id=s.workspace_id AND p.id=s.purchase_id
    JOIN products m ON m.id=r.product_id AND m.workspace_id=r.workspace_id
    WHERE r.workspace_id=? AND r.store=? ORDER BY r.id DESC',[$w,$store]);
$published=array_filter($notices,static fn($n)=>$n['state']==='Published');
?>
<div class="page-title"><div><h1><?=h($store)?></h1><p>Pharmacy desk · One packet per demo receipt</p></div>
<button class="btn" data-open="roles"><?=icon('arrow-right-left')?>Switch role</button></div>
<?php foreach ($receipts as $r): if ($issued!==$r['code'] || !$r['mark']) continue; ?>
    <section class="panel checkout-mark">
        <span class="symbol"><?=mark($r['mark'])?></span>
        <div><h3><?=h(markName($r['mark']))?></h3>
        <p><?=h($r['name'])?> · Batch <?=h($r['batch'])?> · <?=h(quantity($r))?></p>
        <small>Keep the printed text visible and the seal intact. Switch to Customer to see the confirmation.</small></div>
    </section>
<?php endforeach ?>
<div class="split account-grid">
    <section class="panel">
        <h2>Record a sale</h2>
        <p>Published notices are checked before a receipt is issued.</p>
        <form method="post" class="stack separated">
            <?=fields('sale')?>
            <label>Invoice reference<input type="text" name="invoice" value="RX-<?=strtoupper(bin2hex(random_bytes(3)))?>" required maxlength="25"></label>
            <label>Medicine<select name="product" required><option value="">Choose a medicine</option><?php productOptions($catalog); ?></select></label>
            <div class="pair">
                <label>Batch number<input name="batch" type="text" placeholder="As printed" required maxlength="32" autocomplete="off"></label>
                <label>Quantity<input name="qty" type="number" value="1" min="1" max="999" required></label>
            </div>
            <label>Customer code <span class="subtle">(optional)</span><input name="customer_code" pattern="[Dd][Mm]-[A-Fa-f0-9]{8}" placeholder="DM-XXXXXXXX" maxlength="11" autocomplete="off"></label>
            <small>Use a code from Customer → Account &amp; preferences → Connected pharmacies to register automatically. Leave blank for a one-time receipt.</small>
            <button class="btn primary"><?=icon('shield-check')?>Check and issue receipt</button>
        </form>
    </section>
    <section class="panel">
        <h2>Active demo recalls</h2>
        <p>Try entering a listed batch to test the sale block.</p>
        <?php foreach($published as $n): ?>
            <div class="mini-notice">
                <?=art($n)?><div><b><?=h($n['name'])?></b><small><?=h($n['maker'])?> · <?=h($n['reference'])?></small>
                <span class="badge exact"><?=icon('triangle-alert',14)?><?=h($n['batch']===null?'All batches':'Batch '.$n['batch'])?></span></div>
            </div>
        <?php endforeach ?>
        <?php if (!$published): ?><p>No published notices in this demo.</p><?php endif ?>
    </section>
</div>
<div class="section-heading"><h2>Issued receipts</h2><p>For an unlinked sale, copy its code, switch to Customer and choose Purchases → Link receipt.</p></div>
<?php if (!$receipts): blank('receipt-text','No sales yet','Issue a receipt to see its one-time code here.'); else: ?>
<section class="panel rows">
<?php foreach($receipts as $r): ?>
    <div class="event <?=$issued===$r['code']?'highlight':''?>">
        <?=art($r)?><div class="event-main"><b><?=h($r['name'])?></b><small>Batch <?=h($r['batch'])?> · <?=h(quantity($r))?></small><small><?=h($r['invoice'])?> · <?=eventTime($r['created_at'])?></small></div>
        <?php if (!$r['claimed_at']): ?>
            <button class="btn small" data-copy="<?=h($r['code'])?>" title="Copy receipt code"><?=icon('copy',16)?><?=h($r['code'])?></button>
        <?php elseif ($r['mark']): ?><span class="badge monitor"><?=icon('check',15)?>Linked · <?=h(markName($r['mark']))?></span>
        <?php else: ?><span class="badge monitor"><?=icon('check',15)?>Linked</span><?php endif ?>
    </div>
<?php endforeach ?>
</section>
<?php endif ?>
