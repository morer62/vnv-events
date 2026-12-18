<?php
declare(strict_types=1);
$person=$editAccount;
$isMember=$person['role']==='member';
$isSponsor=$person['program']==='sponsor';
$countyOptions=array_unique(array_merge($club->serviceArea()->enabled(),$person['county']?[$person['county']]:[]));
?>
<section class="wf-block wf-list-detail" id="account-details" aria-labelledby="account-details-title">
    <a href="<?= h('?'.http_build_query(['view'=>'operations','section'=>'users','tab'=>$userTab,'q'=>$userSearch,'program'=>$userProgram]).'#users-table') ?>">Back to users</a>
    <h2 id="account-details-title"><?= h($person['name']) ?></h2>
    <p>Login: <?= h($person['email']) ?> · <?= h(match($person['role']) {'admin'=>'Level 1', 'staff'=>'Level 4', default=>$isSponsor?'Level 5 · Sponsor':'Level 5 · Member'}) ?></p>
    <?php startForm('user-contact-save',['user'=>$person['id'],'return_tab'=>$userTab]); ?>
    <div class="wf-invite-fields">
        <label>Full name <input name="name" required maxlength="120" value="<?= h($person['name']) ?>"></label>
        <label>Contact phone <input name="phone" type="tel" autocomplete="off" maxlength="32" value="<?= h($person['phone']) ?>"></label>
        <label>Contact email <input name="contact_email" type="email" autocomplete="off" maxlength="190" value="<?= h($person['contact_email']) ?>" placeholder="<?= h($person['email']) ?>"></label>
        <?php if ($isMember): ?><label>County <select name="county">
            <?php if ($person['county']===''): ?><option value="">Not assigned</option><?php endif; ?>
            <?php foreach ($countyOptions as $county): ?><option value="<?= h($county) ?>"<?= $county===$person['county']?' selected':'' ?>><?= h($county) ?></option><?php endforeach; ?>
        </select></label><?php endif; ?>
    </div>
    <?php if ($person['organization_state']!==null): ?>
    <label>Organization <input name="organization" required maxlength="140" value="<?= h($person['organization']) ?>"></label>
    <label>Organization description <textarea name="description" required maxlength="500"><?= h($person['description']) ?></textarea></label>
    <label>Website <input name="website" type="url" maxlength="300" value="<?= h($person['website']) ?>"></label>
    <?php endif; ?>
    <p class="wf-form-help">Login email, role, and payment records are not changed here.</p>
    <?php button('Save account details'); ?>
    <?php if ($isMember): ?>
        <section class="wf-intake-insights" aria-labelledby="wf-account-interests-title">
        <div class="wf-insights-heading"><h3 id="wf-account-interests-title">Registration interests</h3>
            <a class="wf-row-action" href="<?= h('?'.http_build_query(['view'=>'operations','section'=>'interest-insights','county'=>$person['county']])) ?>">See interest trends ↗</a></div>
        <?php $intakes=$club->websiteRequests()->accountIntake($u,$person['id']);
        if (!$intakes): ?><p>No matching website request for this verified account.</p><?php endif;
        foreach ($intakes as $program=>$intake): ?>
            <p><strong><?= $program==='sponsor'?'Partner proposal':'Member interest form' ?></strong> · <?= h(eastern($intake['received_at'])) ?> · <?= h($intake['city']) ?>, <?= h($intake['county']) ?></p>
            <?php if ($intake['labels']): ?><ul class="wf-highlight-list"><?php foreach ($intake['labels'] as $label): ?><li><?= h($label) ?></li><?php endforeach; ?></ul><?php else: ?><p>No interests selected.</p><?php endif; ?>
            <?php if ($intake['partner']): $proposal=$intake['partner']; ?>
                <p><strong><?= h((string)($proposal['organization'] ?? '')) ?></strong> · <?= h(WebsiteRequests::PARTNER_FORMATS[$proposal['format'] ?? ''] ?? '') ?></p>
                <p><?= nl2br(h((string)($proposal['proposal'] ?? ''))) ?></p>
            <?php endif;
        endforeach; ?>
        </section>
        <?php if ($submitted=$club->applicationProfiles()->details($u,$person['id'])): ?>
        <details><summary>Application profile</summary>
            <img class="wf-application-photo" width="110" height="110" alt="Application photo for <?= h($person['name']) ?>" loading="lazy" src="?view=application-photo&amp;id=<?= h($person['id']) ?>">
            <p><?= nl2br(h($submitted['introduction'])) ?></p>
        </details><?php endif; ?>
        <?php if ($person['verified_at'] && $person['status']!=='suspended'): ?>
        <details><summary>Manage access</summary>
            <?php if ($person['county'] && (!$isSponsor || $person['organization_state']==='approved')) courtesyTermForm($person['id'],$isSponsor?'sponsor':'member'); ?>
            <?php if ($person['status']==='active'): startForm('member-status',['member'=>$person['id'],'status'=>'suspended']); button('Suspend'); endif; ?>
        </details><?php endif; ?>
    <?php endif; ?>
</section>
