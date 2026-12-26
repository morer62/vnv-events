<?php declare(strict_types=1);
$serviceOwner=$applicant['id'];
$sponsor=$club->sponsors()->workspace($u,person:$serviceOwner)[0] ?? null;
$business=$club->sponsors()->details($u,$serviceOwner);
$publicationApproved=$club->sponsors()->publication($serviceOwner);
$canAuthorizeSponsor=MembershipBilling::rate($annualBillingReady,'sponsor')!==null || $club->billing()->gate(null,$applicant['email'])['sandbox'];
$reviewExperience=null;
$reviewPrice=MembershipBilling::displayVendorPrice($annualPath['vendor_price'] ?? '');
if (!empty($business['first_experience_id'])) {
    $candidate=$club->workspaceEvent($u,$business['first_experience_id']);
    if ($candidate['host_user_id']===$serviceOwner) $reviewExperience=$candidate;
}
$proposals=$club->workspaceEvents($u,false,$serviceOwner,'proposals',null,1)['items'];
?>
<section class="wf-profile-card wf-business-profile<?= $business?' has-photo':'' ?>" aria-label="Sponsor application">
    <?php if ($business): ?><img class="wf-sponsor-photo" src="?view=sponsor-photo&amp;id=<?= h($serviceOwner) ?>" alt="Organization photo"><?php endif; ?>
    <div class="wf-business-intro">
        <p class="kicker">Vendor / Sponsor · <?= h($sponsor['state'] ?? 'Incomplete') ?></p>
        <h3><?= h($sponsor['organization'] ?? 'Organization details pending') ?></h3>
        <?php if ($business && $sponsor): wfBusinessDetails($sponsor,$business);
        elseif ($sponsor): ?><div class="wf-profile-bio"><?= wfRich($sponsor['description'] ?? '') ?></div><?php endif; ?>
        <a class="wf-row-action" href="?view=operations&amp;section=sponsors&amp;person=<?= h($serviceOwner) ?>#sponsor-details">Manage sponsor profile</a>
    </div>
</section>
<?php if ($business): require __DIR__.'/sponsor-services.php'; endif; ?>
<?php if ($proposals): ?>
<section class="wf-profile-card">
    <h3>Experience proposals</h3>
    <ul class="wf-sponsor-review-list">
        <?php foreach ($proposals as $proposal): ?>
            <li><a href="?view=operations&amp;section=events&amp;details=<?= h($proposal['id']) ?>"><?= h($proposal['title']) ?></a>
                <span><?= $proposal['id']===($business['first_experience_id']??null)?'First experience · ':'' ?><?= h(match($proposal['host_review_state']) {
                    'submitted'=>'Awaiting review','changes'=>'Changes requested',default=>'Draft'
                }) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
    <a href="?view=operations&amp;section=events&amp;mode=list&amp;status=proposals&amp;host=<?= h($serviceOwner) ?>">View all proposals</a>
</section>
<?php endif; ?>
<?php if ($reviewExperience || !empty($annualPath['vendor_title'])): ?>
<article class="wf-profile-card wf-review-experience">
    <p class="kicker">First experience</p>
    <h3><?= h($reviewExperience['title'] ?? $annualPath['vendor_title']) ?></h3>
    <p>Preferred member price · <?= h($reviewPrice ?: 'Not provided') ?></p>
    <?php if ($reviewExperience): $e=$reviewExperience; ?>
        <p><?= h(ExperienceCalendar::localDate($e['starts_at'])) ?> · <?= h(ExperienceCalendar::durationLabel((int)ceil(($e['ends_at']-$e['starts_at'])/60))) ?> · <?= h($e['location']) ?> · <?= (int)$e['capacity'] ?> places</p>
        <?php require __DIR__.'/experience-journal.php'; ?>
        <?php if ($e['checkout_url']): ?><p><a href="<?= h($e['checkout_url']) ?>" target="_blank" rel="noopener noreferrer">Review external booking link ↗</a></p><?php endif; ?>
        <?php if (!$e['checkout_url'] && $reviewPrice!=='' && $reviewPrice!=='$0.00'): ?>
            <p>Before publishing, add the organizer’s booking link in the experience details.</p>
        <?php endif; ?>
        <a class="wf-row-action" href="?view=operations&amp;section=events&amp;details=<?= h($e['id']) ?>">Open experience</a>
    <?php else: ?><p><?= h($annualPath['vendor_plan'] ?? '') ?></p><?php endif; ?>
</article>
<?php endif; ?>
<?php if (($sponsor['state']??'')==='pending' && ($queueTab==='history' || !$applicant['request_id'] || ($annualPath['program']??'')!=='sponsor')): ?>
    <div class="wf-experience-actions"><?php startForm('sponsor-profile-review',['member'=>$serviceOwner,'approve'=>'1']); button('Approve profile');
    startForm('sponsor-profile-review',['member'=>$serviceOwner]); button('Decline profile'); ?></div>
<?php elseif ($publicationApproved && $queueTab==='applications'): ?>
    <p class="wf-space-status">Approved for club members. Membership access requires separate activation.</p>
<?php elseif ($queueTab==='applications' && $applicant['request_id'] && in_array($sponsor['state'] ?? '',['pending','approved'],true)
    && ($reviewExperience || empty($annualPath['vendor_title']))): ?>
    <section class="wf-profile-card">
        <h3>Publish for club members</h3>
        <p>Approve the organization<?= $reviewExperience?' and its first experience':'' ?> for the club. Only active members can see the listing. Membership access stays pending.</p>
        <?php $authorize=$canAuthorizeSponsor && !$annualOffer;
        startForm('sponsor-publication',['request'=>$applicant['request_id'],'authorize'=>$authorize?'1':'0']); ?>
        <?php if ($reviewExperience): ?><label class="choice"><input type="checkbox" name="vendor_verified" value="1" required> First experience and preferred pricing verified.</label><?php endif; ?>
        <?php if ($annualOffer || $canAuthorizeSponsor): ?>
            <p><?= $checkoutOpen?'The payment option is available in the sponsor’s account.':'The payment button will appear once checkout opens.' ?></p>
        <?php endif; ?>
        <?php button($authorize?'Approve, publish & authorize payment':'Approve & publish'); ?>
    </section>
<?php endif; ?>
