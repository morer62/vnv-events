<?php
declare(strict_types=1);
$person=$editAccount;
$isMember=$person['role']==='member';
$isSponsor=$person['program']==='sponsor';
$countyOptions=array_unique(array_merge($club->serviceArea()->enabled(),$person['county']?[$person['county']]:[]));
?>
<section class="wf-block wf-list-detail" id="account-details" aria-labelledby="account-details-title">
    <a href="<?= h('?'.http_build_query(['view'=>'operations','section'=>'users','tab'=>$userTab,'q'=>$userSearch,'program'=>$userProgram]).'#users-table') ?>">Back to users</a>
    <?php if ($isMember): ?>
        <?php wfReviewIdentity($club,$u,$person,$club->applicationProfiles()->details($u,$person['id'])); ?>
        <a class="wf-row-action wf-review-trends" href="<?= h('?'.http_build_query(['view'=>'operations','section'=>'interest-insights','county'=>$person['county']])) ?>">See interest trends ↗</a>
    <?php endif; ?>
    <h2 id="account-details-title"><?= $isMember?'Account details':h($person['name']) ?></h2>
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
        <?php if ($person['verified_at'] && $person['status']!=='suspended'): ?>
        <details><summary>Manage access</summary>
            <?php if ($person['county'] && (!$isSponsor || $person['organization_state']==='approved')) courtesyTermForm($person['id'],$isSponsor?'sponsor':'member'); ?>
            <?php if ($person['status']==='active'): startForm('member-status',['member'=>$person['id'],'status'=>'suspended']); button('Suspend'); endif; ?>
        </details><?php endif; ?>
    <?php endif; ?>
</section>
