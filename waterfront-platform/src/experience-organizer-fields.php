<?php
$organizerInput = static function(string $key,string $column) use ($draftInput,$draftExperience): string {
    $value=$draftInput[$key] ?? $draftExperience[$column] ?? '';
    return is_string($value)?$value:'';
};
$organizerKind=$organizerInput('organizer_contact_kind','contact_kind');
?>
<label>External booking link
    <input name="organizer_checkout" type="url" placeholder="https://" maxlength="2048" value="<?= h($organizerInput('organizer_checkout','checkout_url')) ?>">
    <small>Guests pay on your site. For a free experience, leave this blank to use RSVPs.</small>
</label>
<?php if ($organizerKind!==''): ?>
    <div class="wf-invite-fields">
        <label>Public business contact
            <select name="organizer_contact_kind">
                <option value="">None</option>
                <option value="email"<?= $organizerKind==='email'?' selected':'' ?>>Business email</option>
                <option value="whatsapp"<?= $organizerKind==='whatsapp'?' selected':'' ?>>WhatsApp</option>
            </select>
        </label>
        <label>Business email or WhatsApp number
            <input name="organizer_contact" type="text" maxlength="190" autocomplete="off" value="<?= h($organizerInput('organizer_contact','contact_value')) ?>">
        </label>
    </div>
<?php endif; ?>
<?php unset($organizerInput,$organizerKind); ?>
