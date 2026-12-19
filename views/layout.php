<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<meta name="theme-color" content="#ffffff">
<title><?=h($title)?> · Dosemark</title>
<link rel="icon" type="image/svg+xml" href="/assets/logo.svg">
<link rel="preload" as="font" href="/assets/fonts/dmsans.woff2" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/style.css">
<script type="module" src="/assets/app.js"></script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="top">
<div class="wrap bar">
    <a class="brand" href="/"><img src="/assets/logo.svg" width="37" height="37" alt="">Dosemark</a>
    <?php if ($customer):
    $navKey = match ($page) { 'purchases','claim','packet'=>'purchases', 'alerts','alert'=>'alerts', 'account'=>'account', default=>'home' }; ?>
    <nav aria-label="Main">
        <?php foreach (['home'=>['pill','My medicines'], 'purchases'=>['receipt-text','Purchases'], 'alerts'=>['bell','Alerts']] as $key=>[$ico,$text]): ?>
        <a href="<?=$key==='home'?'/':'/?page='.$key?>" <?=$key===$navKey?'aria-current="page"':''?>>
            <?=icon($ico,19)?><?=$text?><?php if ($key==='alerts' && $unread): ?><span class="count"><?=$unread?></span><?php endif ?>
        </a>
        <?php endforeach ?>
    </nav>
    <?php endif ?>
    <div class="bar-actions">
        <button class="demo-switch" data-open="roles"><?=icon('arrow-right-left',16)?><span><?=$customer?'Demo mode':h(ROLES[$role])?></span><?=icon('chevron-down',15)?></button>
        <?php if ($customer): ?>
        <details class="dropdown">
            <summary class="profile" aria-label="Account menu"><span><?=h(strtoupper(substr($who,0,1)))?></span><?=icon('chevron-down',16)?></summary>
            <div class="menu right">
                <div class="menu-title"><?=h($who)?><small><?=$account['username']?'Saved practice account':'Guest workspace'?></small></div>
                <a href="/?page=account"><?=icon('settings')?>Account & preferences</a>
                <button data-open="about"><?=icon('circle-question-mark')?>How it works</button>
                <?php if (!$account['username']): ?><button data-open="login"><?=icon('log-in')?>Sign in</button><?php else: ?>
                <form method="post"><?=fields('logout')?><button><?=icon('log-out')?>Sign out</button></form>
                <?php endif ?>
            </div>
        </details>
        <?php endif ?>
    </div>
</div>
</header>
<main id="main" class="wrap">
    <?php if ($customer): ?>
        <div role="status" id="updates" class="callout" hidden data-alert="<?=$events[0]['id']??0?>" data-purchase="<?=max([0,...array_column($packets,'id')])?>">
            <?=icon('bell-ring',20)?><a href="/"></a><?=icon('arrow-right',17)?>
        </div>
    <?php endif ?>
    <?php if ($flash): ?><div role="alert" class="flash <?=h($flash[1])?>"><?=icon($flash[1]==='ok'?'circle-check':'circle-alert',20)?><span><?=h($flash[0])?></span><button aria-label="Dismiss" data-dismiss><?=icon('x')?></button></div><?php endif ?>
    <?php require __DIR__.'/'.$page.'.php'; ?>
</main>
<footer class="wrap">
    <span><?=icon('flask-conical',15)?> Classroom demo · Fictional records and simulated alerts</span>
    <button data-open="about"><?=icon('circle-question-mark',16)?>How Dosemark works</button>
</footer>
<dialog id="roles" aria-labelledby="role-title">
    <div class="modal-heading"><h2 id="role-title">Switch demo role</h2><button data-close aria-label="Close"><?=icon('x')?></button></div>
    <p>Explore one isolated classroom scenario. These roles share your fictional data. No real alerts are sent.</p>
    <form method="post" class="choices-list"><?=fields('role')?>
        <?php foreach(ROLES as $key=>$label):
            [$ico,$info]=match($key){
                'customer'=>['user-round','Register packets and review alerts'],
                'editor'=>['file-text','Draft a simulated recall notice'],
                'reviewer'=>['clipboard-check','Publish or withdraw a demo notice'],
                default=>['store','Record a sale and issue a receipt code'],
            }; ?>
            <button name="role" value="<?=$key?>" class="choice <?=$key===$role?'chosen':''?>">
                <?=icon($ico,22)?><span><b><?=h($label)?></b><small><?=$info?></small></span><?=icon($key===$role?'check':'chevron-right')?>
            </button>
        <?php endforeach ?>
    </form>
    <a class="link separated" download href="/assets/classroom-kit.pdf"><?=icon('download',16)?>Download the classroom kit (PDF)</a>
</dialog>
<dialog id="about" aria-labelledby="about-title">
    <div class="modal-heading"><h2 id="about-title">How Dosemark works</h2><button data-close aria-label="Close"><?=icon('x')?></button></div>
    <p>This is a college prototype. Use fictional records only. It has no live regulatory feed and cannot assess medicine safety.</p>
    <ol class="steps">
        <li><b>Register one packet at a time.</b> Use the printed batch or leave it unknown for a cut strip. Check all scanned text.</li>
        <li><b>Draw your mark</b> on the outer envelope without covering text or damaging the seal. It helps you find the packet. Always verify the printed details.</li>
        <li><b>Check the demo notices.</b> Even a finished packet can match a new recall. “Monitoring” only means no current match in this demo.</li>
        <li><b>Connect a pharmacy</b> in Account &amp; preferences. Use your code at the demo pharmacy checkout to save a packet automatically.</li>
        <li><b>Try a recall.</b> Use Demo mode to draft a notice as the editor and publish it as the reviewer. Return to Customer to check the inbox.</li>
    </ol>
    <p>For real medicine concerns, consult your pharmacist or clinician. Never change treatment based on this demo.</p>
    <a class="btn full" download href="/assets/classroom-kit.pdf"><?=icon('download',17)?>Classroom kit · 2-page PDF</a>
    <button class="btn primary full" data-close>Got it</button>
</dialog>
<?php if ($customer) { require __DIR__.'/dialogs.php'; } ?>
</body>
</html>
