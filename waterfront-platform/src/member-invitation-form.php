<?php
declare(strict_types=1);
$retryInvite = inputText($_POST,'action')==='member-invite';
$draftInvite = $retryInvite ? $_POST : [];
$inviteProgram = inputText($draftInvite,'program') ?: ($userProgram==='sponsor'?'sponsor':'member');
?>
<details class="wf-invite-panel" id="invite-member"<?= $retryInvite?' open':'' ?>>
    <summary>Invite a Member or Vendor / Sponsor</summary>
    <p>The invitee chooses their password, accepts the terms and completes their application. Sending an invitation does not authorize payment or start membership.</p>
    <?php startForm('member-invite'); ?>
    <div class="wf-invite-fields">
        <label>Profile type <select name="program" data-wf-invite-program required>
            <?php foreach (MembershipBilling::PROGRAMS as $key=>$label): ?><option value="<?= h($key) ?>"<?= $inviteProgram===$key?' selected':'' ?>><?= h($label) ?></option><?php endforeach; ?>
        </select></label>
        <label>Full name <input name="name" required maxlength="120" value="<?= h(inputText($draftInvite,'name')) ?>"></label>
        <label>Email <input type="email" name="email" required maxlength="190" value="<?= h(inputText($draftInvite,'email')) ?>"></label>
        <label>Phone number <input type="tel" inputmode="tel" name="phone" required maxlength="32" value="<?= h(inputText($draftInvite,'phone')) ?>"></label>
        <label>County <select name="county" required><option value="">Choose county</option>
            <?php foreach ($club->serviceArea()->enabled() as $county): ?><option value="<?= h($county) ?>"<?= inputText($draftInvite,'county')===$county?' selected':'' ?>><?= h($county) ?></option><?php endforeach; ?>
        </select></label>
    </div>
    <fieldset data-wf-invite-organization>
        <legend>Vendor / Sponsor organization</legend>
        <label>Organization <input name="organization" maxlength="140" data-wf-required value="<?= h(inputText($draftInvite,'organization')) ?>"></label>
        <label>About the business <textarea name="description" maxlength="500" rows="3" data-wf-required><?= h(inputText($draftInvite,'description')) ?></textarea></label>
        <label>HTTPS website (optional) <input type="url" name="website" maxlength="300" value="<?= h(inputText($draftInvite,'website')) ?>"></label>
        <p>Vendors enter their first experience and confirm the monthly commitment in their own account before submitting.</p>
    </fieldset>
    <?php button('Send account invitation'); ?>
</details>
