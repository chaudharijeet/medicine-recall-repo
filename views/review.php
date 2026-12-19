<?php $editor=$role==='editor'; ?>
<div class="page-title"><div><h1><?=$editor?'Notice editor':'Recall review'?></h1><p>Simulated notices only · These roles are available to the same demo user.</p></div>
    <button class="btn" data-open="roles"><?=icon('arrow-right-left')?>Switch role</button>
</div>
<div class="split">
    <div class="stack">
        <?php if ($editor): ?>
        <section class="panel">
            <h2>Draft a recall</h2>
            <p>Use the exact product and printed batch. No alerts go out until the reviewer publishes.</p>
            <form method="post" class="stack separated">
                <?=fields('draft')?>
                <label>Demo notice reference<input name="reference" value="DEMO-<?=strtoupper(bin2hex(random_bytes(3)))?>" maxlength="32" required></label>
                <label>Medicine<select name="product" required><option value="">Choose a medicine</option><?php productOptions($catalog); ?></select></label>
                <label>Batch number<input name="batch" type="text" maxlength="32" required placeholder="As printed"></label>
                <label class="tick"><input type="checkbox" name="all_batches">This notice explicitly covers all batches of this product.</label>
                <label>Reason for recall<textarea name="reason" required rows="3" maxlength="350" placeholder="Explain the issue in this fictional scenario."></textarea></label>
                <button class="btn primary"><?=icon('file-text')?>Submit for review</button>
            </form>
        </section>
        <?php endif ?>
        <h2>Notice register</h2>
        <?php foreach ($notices as $n): ?>
        <section class="panel">
            <div class="modal-heading"><b><?=h($n['reference'])?></b><?=badge($n['state'])?></div>
            <div class="mini-notice"><?=art($n)?><div><h3><?=h($n['name'])?></h3><small><?=h($n['maker'].' · '.$n['form'])?></small>
                <b><?=h($n['batch']===null?'All batches':'Batch '.$n['batch'])?></b></div></div>
            <p><?=h($n['reason'])?></p>
            <?php if (!$editor && $n['state']!=='Withdrawn'): $publish=$n['state']==='Draft'; ?>
                <form method="post" class="stack separated">
                    <?=fields($publish?'publish':'withdraw',['id'=>$n['id']])?>
                    <label class="tick"><input type="checkbox" name="confirm" required><?=$publish?'I verified the product and scope in this demo.':'Issue a withdrawal update to affected demo purchases.'?></label>
                    <button class="btn <?=$publish?'primary':''?>"><?=$publish?'Publish demo recall':'Withdraw notice'?></button>
                </form>
            <?php endif ?>
        </section>
        <?php endforeach ?>
    </div>
    <aside class="stack">
        <section class="panel aside">
            <h2>Try a missing batch</h2>
            <p>Draft a notice for Cofnera 100 ml, batch <b>CF-103</b>. Switch to Reviewer, publish it, then open the Customer inbox. The bottle with no recorded batch should show a possible match.</p>
            <p>Add the printed batch to that purchase to see the result change.</p>
        </section>
        <section class="panel">
            <h2>Review activity</h2>
            <?php foreach (rows("SELECT * FROM activity WHERE workspace_id=? AND actor IN ('Notice editor','Reviewer') ORDER BY id DESC LIMIT 12",[$w]) as $event): ?>
            <div class="log"><b><?=h($event['description'])?></b><small><?=h($event['actor'])?> · <?=eventTime($event['created_at'])?></small></div>
            <?php endforeach ?>
        </section>
    </aside>
</div>
