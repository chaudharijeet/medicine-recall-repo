<?php
declare(strict_types=1);

function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function icon(string $name, int $size=18): string
{
    return '<svg aria-hidden="true" class="icon" width="'.$size.'" height="'.$size.'"><use href="/assets/icons.svg#'.h($name).'"></use></svg>';
}

function fields(string $action, array $values=[]): string
{
    $html='';
    foreach (['csrf'=>$_SESSION['csrf'], 'action'=>$action]+$values as $name=>$value) {
        $html.='<input type="hidden" name="'.h($name).'" value="'.h($value).'">';
    }
    return $html;
}

function niceDate(string $value, bool $year=true): string
{
    return date($year ? 'j M Y' : 'j M',strtotime(substr($value,0,10)));
}

function eventTime(string $value): string
{
    return date('j M Y, g:i a',strtotime($value.' UTC')).' IST';
}

function quantity(array $p): string
{
    $unit = match($p['form']) {
        'Tablets','Capsules','Softgels', 'Inhaler'=>rtrim(strtolower($p['form']),'s'),
        'Syrup','Drops'=>'bottle', 'Cream'=>'tube', default=>'unit',
    };
    return $p['quantity'].' '.$unit.($p['quantity']>1?'s':'');
}

function plural(int $count,string $word): string
{
    return $count.' '.$word.($count===1?'':(in_array($word,['batch','active match'],true)?'es':'s'));
}

function art(array $product, string $class=''): string
{
    $art=h($product['art']);
    return '<span class="art art-'.$art.' '.h($class).'"><img src="/assets/images/'.$art.'.webp" width="80" height="80" alt=""></span>';
}

const MARKS = [
    1 => ['Triangle with a dot','M5 32Q11 20 19.7 5Q26 15 35 32Q21 31 5 32Z M20 22l.2 0'],
    2 => ['Circle with a plus','M20 5C-1 4 0 35 20 35C40 35 40 5 20 5Z M20 13v14 M13 20h14'],
    3 => ['Two lines','M13 7l-1 25 M28 7l-1 25'],
    4 => ['Square with a dot','M6 6l27 1 1 26-28 1z M20 20h.2'],
    5 => ['Zigzag','M4 26L12 11L20 27L28 11L36 26'],
    6 => ['Diamond','M20 4L35 20L20 36L5 20Z'],
    7 => ['Cross','M9 8L31 32M8 31L31 8'],
    8 => ['Open circle','M21 4C0 5 0 35 20 35S41 4 21 4Z'],
    9 => ['Plus','M20 6V34 M6 20H34'],
    10 => ['Square','M7 6H33V33H7Z'],
    11 => ['Triangle','M20 5L35 33H5Z'],
    12 => ['Star','M20 6V34M8 13L32 27M8 27L32 13'],
    13 => ['Three lines','M9 8V32 M20 8V32 M31 8V32'],
    14 => ['Circle with a dot','M20 5C0 5 0 35 20 35C40 35 40 5 20 5Z M20 20h.2'],
    15 => ['Tick','M6 20L17 31L34 8'],
    16 => ['Hash','M15 6L11 34M30 6L25 34M5 15H35M5 25H35'],
];

function markName(int $id): string
{
    return MARKS[$id][0] ?? 'M'.($id-count(MARKS));
}

function mark(int $id): string
{
    $symbol = isset(MARKS[$id])
        ? '<path d="'.MARKS[$id][1].'"/>'
        : '<text x="20" y="28" font-size="'.(strlen(markName($id))>3?13:19).'" text-anchor="middle">'.markName($id).'</text>';
    return '<svg class="mark" viewBox="0 0 40 40" role="img" aria-label="'.markName($id).'"><title>'.markName($id).'</title>'.$symbol.'</svg>';
}

function markChooser(array $options): void
{ ?>
    <fieldset class="chooser"><legend>Choose a packet mark</legend>
    <div class="choices">
        <?php foreach ($options as $i=>$id): ?>
        <label title="<?=markName($id)?>">
          <input type="radio" name="mark" value="<?=$id?>" <?=$i===0?'checked':''?>>
          <span><?=mark($id)?></span>
        </label>
        <?php endforeach ?>
    </div>
    <small>Draw this on the outer envelope. Keep the printed details visible and the seal intact.</small>
    </fieldset>
<?php }

function status(array $p, ?array $match): string
{
    if ($match) {
        return $match['kind']==='Exact'?'exact':'possible';
    }
    return $p['batch']===null?'missing':'monitor';
}

function badge(string $status): string
{
    [$symbol,$label] = match ($status) {
        'exact' => ['triangle-alert','Recall match'],
        'past-exact' => ['history','Recall · past packet'],
        'past-possible' => ['history','Check past packet'],
        'possible' => ['circle-alert','Possible match'],
        'missing' => ['circle-alert','Batch missing'],
        'monitor' => ['shield-check','Monitoring'],
        'archived' => ['archive','Past purchase'],
        'Withdrawn' => ['rotate-ccw','Withdrawn'],
        'Different' => ['info','Different batch'],
        'Draft' => ['pencil','Draft'],
        'Published' => ['check','Published'],
        default => ['info','Check details'],
    };
    return '<span class="badge '.h($status).'">'.icon($symbol,15).h($label).'</span>';
}

function eventLabel(array $a): string
{
    return match ($a['kind']) {
        'Exact' => 'Recall match', 'Possible'=>'Possible recall match',
        'Withdrawn'=>'Recall withdrawn', 'Different'=>'Different batch confirmed',
    };
}

function productOptions(array $catalog, int $selected=0): void
{
    foreach ($catalog as $m) {
        echo '<option value="'.$m['id'].'" data-name="'.h($m['name']).'" data-maker="'.h($m['maker']).'" '.($m['id']===$selected?'selected':'').'>'.h($m['name'].' · '.$m['form'].' · '.$m['maker']).'</option>';
    }
}

function blank(string $icon, string $title, string $subtitle): void
{ ?>
    <div class="blank"><?= icon($icon,30) ?><h3><?=h($title)?></h3><p><?=h($subtitle)?></p></div>
<?php }

function alertCopy(array $a): string
{
    return match($a['kind']) {
        'Exact'=>'The recorded purchase matches this demo recall. Verify the package and contact your pharmacist for guidance.',
        'Possible'=>'The product matches, but the batch is missing. Check the packet or invoice before drawing any conclusions.',
        'Withdrawn'=>'The reviewer withdrew this demo notice. This update replaces the earlier warning for this notice.',
        'Different'=>'The newly recorded batch differs from the batch in this notice. The earlier possible match no longer applies.',
    };
}

function groupPackets(array $packets, array $matches): array
{
    $groups=[];
    foreach ($packets as $p) {
        $id=$p['product_id'];
        $groups[$id] ??= ['product'=>$p, 'packets'=>[], 'status'=>'monitor','active'=>false,'match'=>null];
        $g=&$groups[$id];
        $g['packets'][]=$p;
        if ($p['state']==='Current') {
            $g['active']=true;
            if ($p['batch']===null && $g['status']==='monitor') {
                $g['status']='missing';
            }
        }
        if (isset($matches[$p['id']])) {
            $candidate=$matches[$p['id']];
            $existing=$g['match'];
            if (!$existing || matchPriority($candidate) > matchPriority($existing)) {
                $g['match']=$candidate;
                $g['status']=status($p,$candidate);
            }
        }
        unset($g);
    }
    return $groups;
}

/** Display only the channel choices captured when the event occurred. */
function messagePreviews(string $channels, string $message): void
{
    $icons=['Email'=>'mail','SMS'=>'smartphone','WhatsApp'=>'message-circle'];
    if ($channels==='') {
        echo '<p>Message previews were off when this entry was created.</p>';
    }
    foreach (array_filter(explode(',',$channels)) as $channel): ?>
        <details class="channel">
            <summary><?=icon($icons[$channel])?><?=h($channel)?> <?=icon('chevron-down',16)?></summary>
            <p><?=h($message)?></p>
        </details>
    <?php endforeach ?>
    <a class="link" href="/?page=account">Manage previews <?=icon('arrow-right',16)?></a>
<?php }

function alertMessage(array $a): string
{
    $instruction = match ($a['kind']) {
        'Withdrawn' => 'This replaces the earlier warning for this notice only.',
        'Different' => 'Your batch differs from this notice. Other notices can still apply.',
        default => 'Check the printed batch with a pharmacist.',
    };
    return 'Dosemark demo. '.eventLabel($a).'. Envelope mark: '.markName($a['mark']).'. '.$instruction.' Ref '.$a['reference'].'.';
}

function matchPriority(array $event): int
{
    return ($event['kind']==='Exact' ? 2 : 0) + ($event['packet_state']==='Current' ? 1 : 0);
}

/** Always include affected packets, even when the household bought more of the same medicine. */
function cardPackets(array $group, array $byPacket): array
{
    $items = array_values(array_filter($group['packets'], static fn($p) =>
        !$group['active'] || $p['state']==='Current' || isset($byPacket[$p['id']])));
    $rank = static fn($p) => isset($byPacket[$p['id']]) ? matchPriority($byPacket[$p['id']]) : -1;
    usort($items,static fn($a,$b) => $rank($b) <=> $rank($a));
    return $items;
}
