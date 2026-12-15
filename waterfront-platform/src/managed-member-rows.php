<?php
declare(strict_types=1);
$counties = $club->serviceArea()->enabled();
$members = $club->managedMembers($u, $userSearch, $userProgram);
foreach ($members as $m):
    $isSponsor = $m['program'] === 'sponsor';
    $term = $m['verified_at'] ? $club->memberAccess()->term($m['id'], $isSponsor) : null;
    $access = match (true) {
        !$m['verified_at'] => $m['invited_at'] ? 'Invitation pending' : 'Verify email',
        $m['access_status'] === 'expired' || ($term['state'] ?? '') === 'expired' => 'Expired',
        ($term['state'] ?? '') === 'scheduled' => 'Scheduled',
        $m['access_status'] === 'active' && (!$isSponsor || ($term && $m['organization_state']==='approved')) => 'Active',
        (bool)$m['payment_at'] && !$m['offer_ends_at'] => 'Awaiting activation',
        $m['review_state'] === 'declined' => 'Declined',
        $m['review_state'] === 'offer_pending' => 'Approved for payment',
        $m['review_state'] === 'requested' => !$isSponsor && $m['request_kind']==='initial' && !$m['application_profile_at']
            ? 'Profile incomplete' : 'Ready for review',
        $isSponsor || $m['application_profile_at'] => 'Application not sent',
        default => 'Profile incomplete',
    };
    $payment = match (true) {
        (bool)$m['sandbox_payment'] => 'Stripe test payment',
        (bool)$m['payment_at'] => 'Payment verified',
        $m['grant_type'] === 'external_payment' => 'External payment recorded',
        !empty($term['complimentary']) => 'Complimentary access',
        $m['review_state'] === 'offer_pending' => 'Awaiting payment',
        default => 'No payment recorded',
    };
    $assignableCounties = array_unique(array_merge($counties, $m['county'] ? [$m['county']] : []));
?>
<tr>
    <td data-label="Name"><strong><?= h($m['name']) ?></strong><?php if ($m['organization']): ?><br><?= h($m['organization']) ?><?php endif; ?></td>
    <td data-label="Contact"><a href="mailto:<?= h($m['email']) ?>"><?= h($m['email']) ?></a>
        <?php if ($m['phone']): ?><br><a href="tel:+<?= h(preg_replace('/\D+/', '', $m['phone'])) ?>"><?= h($m['phone']) ?></a><?php endif; ?>
    </td>
    <td data-label="Profile / County">
        <?= h(MembershipBilling::PROGRAMS[$m['program']] ?? 'Profile type not selected') ?><br><?= h($m['county'] ?: 'No county assigned') ?>
    </td>
    <td data-label="Membership"><span class="wf-user-badge<?= $access==='Active' ? ' is-active' : '' ?>"><?= h($access) ?></span>
        <?php if ($term): ?><br><small><?= $term['state']==='expired' ? 'Ended' : 'Valid through' ?> <?= h(profileDate($term['ends_at']-1)) ?></small><?php endif; ?>
    </td>
    <td data-label="Payment"><?= h($payment) ?><?php if ($m['payment_at']): ?><br><small><?= h(MembershipBilling::date((int)$m['payment_at'])) ?></small><?php endif; ?></td>
    <td data-label="Actions"><div class="wf-user-actions">
        <?php if ($m['verified_at']): ?>
        <?php if ($m['payment_at'] && !$m['offer_ends_at'] && $m['offer_state']==='direct' && $m['review_state']==='offer_pending'):
            startForm('annual-membership-activate',['offer'=>$m['offer_id']]); button('Verify and activate');
        endif; ?>
        <?php if ($m['review_state']==='requested' || $m['review_state']==='offer_pending'): ?>
            <a href="?view=operations&amp;section=membership#<?= $m['request_kind']==='renewal'?'renewal-'.h($m['request_id']):'applicant-'.h($m['id']) ?>">Open membership review</a>
        <?php endif; ?>
        <?php if ($isSponsor && $m['organization_state']): ?><a href="?view=operations&amp;section=sponsors&amp;q=<?= rawurlencode($m['email']) ?>">Organization profile</a><?php endif; ?>
        <?php if ($isSponsor): ?><a href="?view=operations&amp;section=partners&amp;<?= $m['partner_id']?'edit='.h($m['partner_id']):'account='.h($m['id']) ?>#partner-editor"><?= $m['partner_id']?'Edit':'Add' ?> member benefit listing</a><?php endif; ?>
        <?php if ($m['application_profile_at'] && ($submitted=$club->applicationProfiles()->details($u,$m['id']))): ?>
            <details class="wf-user-edit"><summary>Application profile</summary>
                <img width="110" height="110" style="object-fit:cover;border-radius:12px" alt="Application photo for <?= h($m['name']) ?>" loading="lazy" src="?view=application-photo&amp;id=<?= h($m['id']) ?>">
                <p><?= nl2br(h($submitted['introduction'])) ?></p>
                <a href="tel:+<?= h(preg_replace('/\D+/', '', $submitted['phone'])) ?>"><?= h($submitted['phone']) ?></a>
            </details>
        <?php endif; ?>
        <details class="wf-user-edit"><summary>Manage access</summary>
            <?php startForm('member-county',['member'=>$m['id']]); ?>
            <label>County <select name="county" required><option value="">Choose county</option>
                <?php foreach ($assignableCounties as $county): ?><option value="<?= h($county) ?>"<?= $m['county']===$county?' selected':'' ?>><?= h($county) ?></option><?php endforeach; ?>
            </select></label><?php button('Save county'); ?>
            <?php if ($m['county'] && (!$isSponsor || $m['organization_state']==='approved')) courtesyTermForm($m['id'],$isSponsor?'sponsor':'member'); ?>
            <?php if ($m['status']==='active'): startForm('member-status',['member'=>$m['id'],'status'=>'suspended']); button('Suspend'); endif; ?>
        </details>
        <?php elseif ($m['invited_at']): startForm('member-invite-resend',['member'=>$m['id']]); button('Resend invitation'); endif; ?>
        <?php managedUserEdit($m,$userTab); ?>
    </div></td>
</tr>
<?php endforeach; if (!$members): ?><tr><td colspan="6">No accounts match this search.</td></tr><?php endif; ?>
