<?php declare(strict_types=1);
$connections=$home['connections'];
$groups=['accepted'=>'Connections','incoming'=>'Received','outgoing'=>'Sent','suggestions'=>'Suggestions'];
$tab=inputText($_GET,'tab');
if (!isset($groups[$tab])) $tab='accepted';
$search=mb_substr(trim(inputText($_GET,'q')),0,120);
$contacts=$connections[$tab];
if ($tab==='suggestions') $contacts=array_merge($contacts,$connections['sponsors']);
$organizations=array_column($home['sponsor_directory'],null,'user_id');
$memberListing=empty($home['sponsor_profile']) && $club->memberProfiles()->own($u)['listed'];
$showListing=!$memberListing && empty($home['sponsor_profile']);
$labels=['accepted'=>'Connected','incoming'=>'Connection request','outgoing'=>'Request sent','suggestions'=>'Fellow attendee'];
$emptyText=match($tab) {
    'incoming'=>'No new requests. Invitations will appear here.',
    'outgoing'=>'No pending invitations.',
    'suggestions'=>'Meet other members at club experiences or search the directory.',
    default=>'Open a profile and send a request. Once accepted, you’ll both appear in each other’s connections.',
};
?>
<section class="wf-panel-page wf-profile-directory wf-connections">
    <?php panelPageIntro('The Waterfront Mom Club','My Connections','users',
        'Your private circle of members and sponsors.',['url'=>'?view=directory','label'=>'Find profiles']); ?>
    <nav class="wf-user-tabs" aria-label="Connection lists">
        <?php foreach ($groups as $key=>$label):
            $count=count($connections[$key])+($key==='suggestions'?count($connections['sponsors']):0); ?>
            <a href="?view=connections&amp;tab=<?= h($key) ?>"<?= $tab===$key?' aria-current="page"':'' ?>>
                <?= h($label) ?> <span class="wf-user-badge"><?= $count ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <?php if ($contacts): ?>
    <form method="get" class="wf-directory-search" role="search" data-connection-search>
        <input type="hidden" name="view" value="connections">
        <input type="hidden" name="tab" value="<?= h($tab) ?>">
        <label>Search <?= h(strtolower($groups[$tab])) ?>
            <input name="q" type="search" maxlength="120" placeholder="Name or organization" autocomplete="off" value="<?= h($search) ?>">
        </label>
        <noscript><button>Search</button><a class="wf-row-action" href="?view=connections&amp;tab=<?= h($tab) ?>">Clear</a></noscript>
    </form>
    <?php $matches=0; ?>
    <div class="wf-connection-list">
        <?php foreach ($contacts as $person):
            $peerId=$person['id'];
            $organization=$organizations[$peerId] ?? null;
            $name=$organization['organization'] ?? $person['name'];
            $photo=$organization ? ($organization['shared_photo']?'?view=sponsor-photo&id='.$peerId:'')
                : (!empty($person['avatar'])?'?view=profile-photo&id='.$peerId.'&slot=0':'');
            $relation=$tab==='suggestions'?'available':$tab;
            $visible=$search==='' || mb_stripos($name,$search)!==false || mb_stripos($person['name'],$search)!==false;
            if ($visible) $matches++;
        ?>
        <article class="wf-connection-row" data-connection-name="<?= h($name.' '.$person['name']) ?>"<?= $visible?'':' hidden' ?>>
            <a href="<?= h(MemberProfiles::url($peerId)) ?>" class="wf-connection-person">
                <?php if ($photo): ?><img src="<?= h($photo) ?>" alt="" width="54" height="54" loading="lazy">
                <?php else: ?><span aria-hidden="true"><?= h(memberInitials($name)) ?></span><?php endif; ?>
                <div><strong><?= h($name) ?></strong>
                    <small><?= $organization?'Sponsor':'Member' ?> · <?= h($labels[$tab]) ?></small>
                </div>
            </a>
            <div class="wf-connection-buttons">
                <?php if ($tab!=='accepted' && !empty($person['has_messages'])): ?>
                    <a class="wf-row-action" href="?view=messages&amp;member=<?= h($peerId) ?>">View question</a>
                <?php endif; ?>
                <?php require __DIR__.'/connection-actions.php'; ?>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <p data-connection-empty role="status"<?= $matches?' hidden':'' ?>>No matching names. Try a different search.</p>
    <?php else: ?>
        <article class="wf-block wf-connection-empty"><p><?= h($emptyText) ?></p>
            <?php if ($tab==='accepted' && $connections['incoming']): ?><a class="button" href="?view=connections&amp;tab=incoming">Review requests</a>
            <?php else: ?><a class="button" href="?view=directory">Find profiles</a><?php endif; ?>
        </article>
    <?php endif; ?>
    <?php if ($showListing): ?>
        <section class="wf-directory-privacy">
            <div><h3>Let members find you</h3><p>List your name and any photo you chose to share in the club directory.</p></div>
            <?php startForm('profile-link',['enabled'=>'1']); button('List my profile'); ?>
        </section>
    <?php endif; ?>
    <div class="wf-directory-meta">
        <a href="?view=messages">Open messages</a>
        <a href="?view=profile#private-connections">Connection privacy</a>
    </div>
</section>
