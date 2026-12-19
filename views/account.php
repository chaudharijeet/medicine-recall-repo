<a class="back" href="/"><?=icon('arrow-left')?>My medicines</a>
<div class="page-title"><div><h1>Your account</h1><p>Only use fictional data in this classroom workspace.</p></div></div>
<div class="split account-grid">
    <section class="panel">
        <?php if (!$account['username']): ?>
        <h2>Save this practice workspace</h2>
        <p>Choose a made-up username and a new practice password. Saved accounts can reopen the demo on this server. Guest sessions are temporary.</p>
        <form method="post" class="stack separated">
            <?=fields('signup',['back'=>'page=account'])?>
            <label>Username<input name="username" type="text" autocomplete="username" placeholder="e.g. demo_student" required minlength="3" maxlength="30" pattern="[A-Za-z0-9_\-]{3,30}"></label>
            <label>Practice password<input name="password" autocomplete="new-password" type="password" minlength="12" maxlength="72" required placeholder="At least 12 characters"></label>
            <small>No password recovery in this demo. Never reuse your personal password.</small>
            <button class="btn primary">Save demo account</button>
        </form>
        <button class="link" data-open="login">Already have an account? Sign in</button>
        <?php else: ?>
        <h2><?=h($account['username'])?></h2><p>This practice account is saved on this server.</p>
        <form class="separated" method="post"><?=fields('logout')?><button class="btn"><?=icon('log-out')?>Sign out</button></form>
        <?php endif ?>
    </section>
    <section class="panel">
        <h2>Message previews</h2>
        <p>Choose previews for future alerts. The site inbox is always on. No phone or email address is collected.</p>
        <form method="post" class="stack separated"><?=fields('settings')?>
            <?php foreach (CHANNELS as $channel): ?>
                <label class="tick"><input type="checkbox" name="<?=$channel?>" <?=in_array($channel,explode(',',$account['channels']),true)?'checked':''?>><?=$channel?></label>
            <?php endforeach ?>
            <button class="btn">Save preferences</button>
        </form>
    </section>
</div>

<section id="pharmacies">
    <div class="section-heading"><h2>Connected pharmacies</h2>
    <p>Skip the receipt step at a participating demo pharmacy. Choose each shop separately. You can disconnect at any time without losing earlier purchases.</p></div>
    <div class="split account-grid">
    <?php
    $connections=array_column(rows('SELECT * FROM pharmacy_links WHERE workspace_id=?',[$w]),null,'store');
    foreach (STORES as $store):
        $link=$connections[$store]??null; ?>
        <section class="panel">
            <h3><?=icon('store')?> <?=h($store)?></h3>
            <?php if ($link): ?>
                <p>Copy your code, switch to <?=h($store)?> in Demo mode and enter it when recording a sale. This code works only at this shop in your demo.</p>
                <button class="btn" type="button" data-copy="<?=h($link['customer_code'])?>" title="Copy customer code"><?=icon('copy')?><?=h($link['customer_code'])?></button>
                <form method="post" class="separated">
                    <?=fields('disconnect',['back'=>'page=account','store'=>$store,'customer_code'=>$link['customer_code']])?>
                    <button class="link">Disconnect pharmacy</button>
                </form>
            <?php else: ?>
                <p>When this shop uses your code, Dosemark will save the packet, assign a mark and create a purchase confirmation.</p>
                <form method="post" class="stack">
                    <?=fields('connect',['back'=>'page=account','store'=>$store])?>
                    <label class="tick"><input type="checkbox" name="consent" required>I agree to automatic registration at <?=h($store)?> for future demo sales using my code.</label>
                    <button class="btn"><?=icon('link-2')?>Connect pharmacy</button>
                </form>
            <?php endif ?>
        </section>
    <?php endforeach ?>
    </div>
</section>
