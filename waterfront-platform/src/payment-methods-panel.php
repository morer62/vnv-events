<?php declare(strict_types=1);
$canSave=($activeProvider['provider_type'] ?? '')==='stripe' && $annualGate['provider_ready'];
$renewal=$club->subscriptions()->running($u['id']);
$priority=0;
?>
<section class="wf-member-profile wf-atelier-page">
    <section class="wf-profile-card wf-annual-profile wf-saved-cards">
        <p class="kicker">The Waterfront Mom Club</p>
        <h1>Payment Methods</h1>
        <div class="wf-billing-links">
            <a href="<?= h(MembershipBilling::paymentUrl()) ?>">← Membership &amp; Payments</a>
            <a class="wf-row-action" href="<?= h(MembershipBilling::paymentUrl()) ?>#renewals">Renewals</a>
        </div>
        <?php if (!$canSave): ?>
            <p>Saved cards require an active Stripe provider. Check Membership &amp; Payments for available options.</p>
        <?php else: ?>
            <?php if ($annualGate['sandbox']): ?><p class="wf-billing-notice">Test mode · Use a test card. Test cards stay in Sandbox.</p><?php endif; ?>
            <p>Waterfront uses your default authorized card first, then your authorized backups in the order shown. You can revoke permission at any time.</p>
            <?php if ($renewal && $renewal['state']==='past_due'): ?>
                <p class="wf-billing-notice" role="alert">Your payment needs attention. Add and authorize a new card to retry your renewal.</p>
            <?php endif; ?>
            <?php if ($savedCards): ?>
                <ul class="wf-card-list">
                <?php foreach ($savedCards as $card):
                    $authorized=$card['authorized_at'] && !$card['revoked_at'];
                    $expired=sprintf('%04d%02d',$card['exp_year'],$card['exp_month'])<gmdate('Ym');
                    if ($authorized && !$expired) $priority++;
                    $label=ucfirst($card['brand']).' •••• '.$card['last4'];
                ?>
                    <li>
                        <div>
                            <strong><?= h($label) ?></strong>
                            <?php if ($card['is_default']): ?><span class="wf-user-badge is-active">Default</span><?php endif; ?>
                            <small><?= $expired?'Expired':'Expires' ?> <?= h(sprintf('%02d/%d',$card['exp_month'],$card['exp_year'])) ?></small>
                            <small><?= $authorized && !$expired ? ($priority===1?'First for renewals':'Backup '.($priority-1)) : 'Not used for renewals' ?></small>
                            <small><?= $card['phone_authorized_at'] && !$expired ? 'Phone payments authorized' : 'Phone payments off' ?></small>
                        </div>
                        <div class="wf-card-actions">
                            <?php if (!$card['is_default'] && !$expired):
                                startForm('card-change',['method'=>$card['id'],'change'=>'default']); button('Make default');
                            endif; ?>
                            <?php if ($authorized):
                                startForm('card-change',['method'=>$card['id'],'change'=>'revoke']); button('Stop renewals on this card');
                            elseif (!$expired): ?>
                                <details><summary class="wf-row-action">Authorize renewals</summary>
                                    <?php startForm('card-change',['method'=>$card['id'],'change'=>'authorize']); ?>
                                    <label class="choice"><input type="checkbox" name="renewal_consent" value="1" required>
                                        I authorize Waterfront to use <?= h($label) ?> for my chosen renewal plan, including as a backup, until I revoke permission.</label>
                                    <?php button('Confirm authorization'); ?>
                                </details>
                            <?php endif; ?>
                            <?php if ($card['phone_authorized_at']):
                                startForm('card-change',['method'=>$card['id'],'change'=>'revoke-phone']); button('Stop phone payments');
                            elseif (!$expired): ?>
                                <details><summary class="wf-row-action">Allow phone payments</summary>
                                    <?php startForm('card-change',['method'=>$card['id'],'change'=>'authorize-phone']); ?>
                                    <label class="choice"><input type="checkbox" name="phone_consent" value="1" required>
                                        Allow Waterfront to charge <?= h($label) ?> only when I call and approve the amount for my membership.</label>
                                    <?php button('Authorize phone payments'); ?>
                                </details>
                            <?php endif; ?>
                            <?php startForm('card-change',['method'=>$card['id'],'change'=>'remove']); button('Remove'); ?>
                        </div>
                    </li>
                <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No saved cards yet.</p>
            <?php endif; ?>
            <section class="wf-renewal-plan">
                <h2>Add a card</h2>
                <?php startForm('card-add'); ?>
                <label class="choice"><input type="checkbox" name="save_card" value="1" required>
                    Save my card securely with Stripe for future payments.</label>
                <label class="choice"><input type="checkbox" name="phone_consent" value="1">
                    Allow Waterfront to charge this card when I call and approve the amount for my membership.</label>
                <label class="choice"><input type="checkbox" name="renewal_consent" value="1">
                    Allow Waterfront to use this card for my chosen automatic renewal plan, including as a backup, until I revoke permission.</label>
                <?php button('Add card'); ?>
            </section>
        <?php endif; ?>
    </section>
</section>
