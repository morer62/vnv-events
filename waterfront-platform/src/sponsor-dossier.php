<?php declare(strict_types=1);
$serviceOwner=$applicant['id'];
$sponsor=$club->sponsors()->workspace($u,person:$serviceOwner)[0] ?? null;
$business=$club->sponsors()->details($u,$serviceOwner);
$publicationApproved=$club->sponsors()->publication($serviceOwner);
$canAuthorizeSponsor=MembershipBilling::rate($annualBillingReady,'sponsor')!==null || $club->paymentProviders()->annualSandboxReady($applicant['email']);
$reviewExperience=null;
$reviewPrice=MembershipBilling::displayVendorPrice($annualPath['vendor_price'] ?? '');
if (!empty($business['first_experience_id'])) {
    $candidate=$club->workspaceEvent($u,$business['first_experience_id']);
    if ($candidate['host_user_id']===$serviceOwner) $reviewExperience=$candidate;
}
$proposals=$club->workspaceEvents($u,false,$serviceOwner,'proposals',null,1)['items'];
?>
<?php
$sponsorId=$serviceOwner;
$clubPreview=true;
$visible=$club->sponsors()->listedForClub($u,$sponsorId);
require __DIR__.'/sponsor-profile.php';
?>
<?php if ($proposals): ?>
<section class="wf-profile-card wf-review-proposals" id="experience-proposals">
    <h2>Experience proposals</h2>
    <ul class="wf-sponsor-review-list">
        <?php foreach ($proposals as $proposal): ?>
            <li><a href="?view=operations&amp;section=events&amp;details=<?= h($proposal['id']) ?>"><?= h($proposal['title']) ?></a>
                <span><?= h(ExperienceCalendar::localDate($proposal['starts_at'])) ?> · <?= $proposal['id']===($business['first_experience_id']??null)?'First experience · ':'' ?><?= h(match($proposal['host_review_state']) {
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
    <h2><?= h($reviewExperience['title'] ?? $annualPath['vendor_title']) ?></h2>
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
    <p class="wf-space-status">The organization is approved. <?= !empty($annualOffer['sandbox_at']) || !empty($annualOffer['verified_at']) ? 'Payment confirmed.' : 'Membership payment is still due.' ?></p>
<?php elseif ($queueTab==='applications' && $applicant['request_id'] && in_array($sponsor['state'] ?? '',['pending','approved'],true)
    && ($reviewExperience || empty($business['first_experience_id']))): ?>
    <section class="wf-profile-card">
        <h3>Publish for club members</h3>
        <p>Approve the organization<?= $reviewExperience?' and its first experience':'' ?> for the club. Only active members can see the listing. Membership access stays pending.</p>
        <?php $authorize=$canAuthorizeSponsor && !$annualOffer;
        startForm('sponsor-publication',['request'=>$applicant['request_id'],'authorize'=>$authorize?'1':'0']); ?>
        <?php if ($reviewExperience): ?><label class="choice"><input type="checkbox" name="vendor_verified" value="1" required> First experience and preferred pricing verified.</label><?php endif; ?>
        <?php if ($annualOffer || $canAuthorizeSponsor): ?>
            <p><?= $paymentGate['provider_ready']?'The sponsor can pay after approval.':'Check the payment provider before accepting payments.' ?></p>
        <?php endif; ?>
        <?php button($authorize?'Authorize and allow to pay':'Approve & publish'); ?>
    </section>
<?php endif; ?>
