<?php declare(strict_types=1);
$search=mb_substr(trim(inputText($_GET,'q')),0,120);
$type=inputText($_GET,'type');
$people=$type==='sponsor' ? [] : $club->memberProfiles()->directory($u,$search);
if ($type!=='member') {
    foreach ($home['sponsor_directory'] as $sponsor) {
        if ($sponsor['user_id']===$u['id'] || ($search!=='' && mb_stripos($sponsor['organization'],$search)===false)) continue;
        $people[]=['id'=>$sponsor['user_id'],'name'=>$sponsor['organization'],'type'=>'Sponsor',
            'photo'=>$sponsor['shared_photo']?'?view=sponsor-photo&id='.$sponsor['user_id']:''];
    }
}
$relationships=[];
foreach (['incoming'=>'Request received','outgoing'=>'Request sent','accepted'=>'Connected'] as $key=>$label) {
    foreach ($home['connections'][$key]??[] as $contact) $relationships[$contact['id']]=$label;
}
?>
<section class="wf-panel-page wf-profile-directory">
    <?php panelPageIntro('The Waterfront Mom Club','Find profiles','users',
        'Search for a member or sponsor by name. Open a profile to connect.',
        ['url'=>'?view=community','label'=>'Experience map']); ?>
    <form method="get" class="wf-directory-search" role="search">
        <input type="hidden" name="view" value="directory">
        <label>Name or organization<input name="q" type="search" value="<?= h($search) ?>" maxlength="120" placeholder="Search profiles"></label>
        <label>Profile type<select name="type">
            <option value="">All profiles</option>
            <option value="member"<?= $type==='member'?' selected':'' ?>>Members</option>
            <option value="sponsor"<?= $type==='sponsor'?' selected':'' ?>>Sponsors</option>
        </select></label>
        <button>Search</button>
        <?php if ($search!=='' || $type!==''): ?><a class="wf-row-action" href="?view=directory">Clear</a><?php endif; ?>
    </form>
    <div class="wf-directory-meta">
        <h2><?= count($people) ?> <?= count($people)===1?'profile':'profiles' ?></h2>
        <?php if ($home['connections']): ?><a href="?view=connections">My Connections</a><?php endif; ?>
    </div>
    <div class="wf-directory-grid">
        <?php foreach ($people as $person): ?>
            <a class="wf-directory-card" href="<?= h(MemberProfiles::url($person['id'])) ?>">
                <?php if ($person['photo']): ?><img src="<?= h($person['photo']) ?>" loading="lazy" alt="" width="54" height="54">
                <?php else: ?><span aria-hidden="true"><?= h(memberInitials($person['name'])) ?></span><?php endif; ?>
                <div>
                    <small><?= h($person['type']) ?></small>
                    <strong><?= h($person['name']) ?></strong>
                    <?php if (isset($relationships[$person['id']])): ?><small><?= h($relationships[$person['id']]) ?></small><?php endif; ?>
                </div>
                <?= panelIcon('chevron') ?>
            </a>
        <?php endforeach; ?>
    </div>
    <?php if (!$people): ?><p>No matching profiles. Try a different name or choose all profiles.</p><?php endif; ?>
    <?php if (!$home['sponsor_profile']): $listed=$club->memberProfiles()->own($u)['listed']; ?>
        <section class="wf-directory-privacy">
            <div><h3><?= $listed?'Your profile is searchable':'Your profile is hidden from search' ?></h3>
                <p>Only club members can find your name and any photo you chose to share.</p></div>
            <?php startForm('profile-link',['enabled'=>$listed?'0':'1']); button($listed?'Hide my profile':'List my profile'); ?>
        </section>
    <?php endif; ?>
</section>
