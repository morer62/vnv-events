<?php declare(strict_types=1);
$phoneCards=$club->paymentMethods()->forPhone($annualOffer['user_id'],$provider['id']);
$plans=[$interval=>$amount];
if ($canChooseMonth) $plans['month']=(int)$annualOffer['monthly_cents'];
?>
<section class="wf-phone-payment" id="phone-payment">
    <h3>Charge a saved card</h3>
    <?php if (!$phoneCards): ?>
        <p>Ask the customer to open Payment Methods, save a card and allow phone payments. Then refresh this page.</p>
        <?php if (!empty($operatorPayments)): ?>
        <button type="button" disabled><?= $testMode?'Charge test card':'Charge saved card' ?></button>
        <p>Customer link <a href="<?= h(storefrontUrl().'/'.MembershipBilling::paymentUrl()) ?>?section=cards">Payment Methods</a></p>
        <?php endif; ?>
    <?php else: ?>
        <?php if ($testMode): ?><p class="wf-phone-mode">Stripe Sandbox · Test payment</p><?php endif; ?>
        <?php startForm('membership-phone-payment',[
            'offer'=>$annualOffer['id'],'member'=>$annualOffer['user_id'],'environment'=>$provider['environment'],
        ]); ?>
        <div class="wf-phone-fields">
            <label>Membership
                <select name="plan" required>
                    <?php foreach ($plans as $period=>$cents): ?>
                    <option value="<?= h($period.':'.$cents) ?>"><?= $period==='month'?'Monthly':'Annual' ?> · <?= h(MembershipBilling::dollars($cents)) ?> USD</option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Authorized card
                <select name="method" required>
                    <?php foreach ($phoneCards as $card): ?>
                    <option value="<?= h($card['id']) ?>"><?= h(ucfirst($card['brand']).' •••• '.$card['last4']) ?><?= $card['is_default']?' · Default':'' ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <label class="choice"><input type="checkbox" name="phone_confirmation" value="1" required>
            I confirmed the caller’s identity and their approval to charge this amount to the selected card.</label>
        <?php button($testMode?'Charge test card':'Charge saved card'); ?>
    <?php endif; ?>
</section>
