<?php
$organizerInput = static function(string $key,string $column) use ($draftInput,$draftExperience): string {
    $value=$draftInput[$key] ?? $draftExperience[$column] ?? '';
    return is_string($value)?$value:'';
};
$organizerKind=$organizerInput('organizer_contact_kind','contact_kind');
?>
<details class="wf-invite-panel"<?= $organizerKind!=='' || $organizerInput('organizer_checkout','checkout_url')!=='' || $organizerInput('organizer_contact','contact_value')!=='' ? ' open' : '' ?>>
    <summary>How should members register?</summary>
    <ol>
        <li><strong>Free RSVP:</strong> Leave these fields blank to use Waterfront’s RSVP.</li>
        <li><strong>Sell on your site:</strong> Create a checkout link in your own account and paste it below.</li>
        <li><strong>Talk to members:</strong> Add a business email or WhatsApp number. You can use contact only, or add it alongside checkout.</li>
    </ol>
    <p>Waterfront reviews these details before publishing. Confirm each guest from your guest list after you verify their booking or arrangement separately. Do not enter passwords or payment keys.</p>
    <div class="wf-invite-fields">
        <label>Organizer’s checkout link (optional)
            <input name="organizer_checkout" type="url" placeholder="https://" maxlength="2048" value="<?= h($organizerInput('organizer_checkout','checkout_url')) ?>">
        </label>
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
</details>
<?php unset($organizerInput,$organizerKind); ?>
