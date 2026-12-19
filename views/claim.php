<?php $r=$focus; ?>
<a class="back" href="/?page=purchases"><?=icon('arrow-left')?>Purchases</a>
<div class="page-title"><div><h1>Review purchase</h1><p>Confirm this is your demo receipt before linking it.</p></div></div>
<div class="panel narrow">
    <div class="product-title"><?=art($r)?><div><h2><?=h($r['name'])?></h2><p><?=h($r['form'].' · '.$r['maker'])?></p></div></div>
    <dl class="facts">
        <dt>Pharmacy</dt><dd><?=h($r['store'])?></dd>
        <dt>Invoice</dt><dd><?=h($r['invoice'])?></dd>
        <dt>Batch</dt><dd><?=h($r['batch'])?></dd>
        <dt>Quantity</dt><dd><?=h(quantity($r))?></dd>
    </dl>
    <?php if (blocked($w,$r['product_id'],$r['batch'])): ?>
        <div class="callout danger"><?=icon('triangle-alert')?>This packet now matches a demo recall. Contact a pharmacist for real medication concerns.</div>
    <?php endif ?>
    <form method="post" class="stack">
        <?=fields('claim',['code'=>$r['code'],'back'=>'page=purchases'])?>
        <?php markChooser($marks); ?>
        <label class="tick"><input type="checkbox" name="consent" required>I agree to save this purchase in my practice account for recall matching.</label>
        <button class="btn primary">Link to my medicines</button>
    </form>
</div>
