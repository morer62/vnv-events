<?php
declare(strict_types=1);
?>
<section class="wf-member-profile wf-atelier-page wf-account-settings">
    <header>
        <p class="kicker">Your account</p>
        <h1><?= $view==='delete' ? 'Delete your account' : 'Settings' ?></h1>
    </header>
    <?php if ($view==='settings'): ?>
        <div class="wf-settings-grid">
            <section class="wf-profile-card" id="sign-in-email">
                <h2>Sign-in email</h2>
                <p class="wf-profile-email"><?= h($u['email']) ?></p>
                <p>We’ll send a confirmation link to your new address. Your current email works until you confirm the change.</p>
                <?php startForm('change-email'); ?>
                <label>New email address
                    <input name="email" type="email" autocomplete="email" maxlength="190" required
                        value="<?= h(inputText($_POST,'email')) ?>">
                </label>
                <?php field('Current password','current_password','password','current-password','','club-email-password'); ?>
                <?php button('Send confirmation link'); ?>
            </section>
            <section class="wf-profile-card">
                <h2>Change password</h2>
                <p>Use at least <?= Club::PASSWORD_MIN_LENGTH ?> characters. Saving a new password signs you out on all devices.</p>
                <?php startForm('change-password'); ?>
                <?php field('Current password','current_password','password','current-password'); ?>
                <?php field('New password','new_password','password','new-password'); ?>
                <?php field('Confirm new password','confirm_password','password','new-password'); ?>
                <?php button('Change password'); ?>
            </section>
        </div>
        <section class="wf-profile-card wf-account-removal">
            <h2>Delete account</h2>
            <p>Review what will be deleted before you confirm. This action is permanent.</p>
            <a class="danger" href="?view=delete">Delete my account</a>
        </section>
        <div class="wf-profile-actions">
            <a href="?view=profile">My Profile</a>
            <a href="<?= !empty($home['billing_access'])?h(MembershipBilling::paymentUrl()):'?view=membership' ?>">My Membership</a>
            <a href="?view=privacy">Privacy notice</a>
            <?php startForm('logout'); button('Sign out'); ?>
        </div>
    <?php else: ?>
        <section class="wf-profile-card wf-account-removal">
            <p>Deleting your Waterfront account removes your profile, application details, photos, messages, preferences and reservations. You’ll be signed out on all devices.</p>
            <p>Signed agreements and payment records are retained separately. This action cannot be undone.</p>
            <?php startForm('delete',['retain_records'=>'1']); ?>
            <?php field('Current password','password','password','current-password'); ?>
            <label class="choice"><input required name="confirm" value="1" type="checkbox"> I understand and want to delete my account permanently.</label>
            <?php button('Permanently delete my account'); ?>
            <a href="?view=settings">Cancel and return to Settings</a>
        </section>
    <?php endif; ?>
</section>
