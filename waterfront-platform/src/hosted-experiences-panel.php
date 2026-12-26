<?php declare(strict_types=1);
$pendingDraft=!empty($home['sponsor_drafts']);
$firstProposal=!$hostEvents;
$firstIdea=$firstProposal ? ($club->billing()->path($u) ?? []) : [];
$hasFirstIdea=!empty($firstIdea['vendor_title']) && !empty($firstIdea['vendor_plan']);
$prefillFirstIdea=$hasFirstIdea && ($pendingDraft || inputText($_GET,'draft')==='intake');
$firstDraft=$pendingDraft && !$business['first_experience_id'];
$sendWithApplication=$firstDraft && empty($annualStatus);
$newProposalError=!empty($error) && inputText($_POST,'action')==='host-experience-save' && !inputText($_POST,'experience');
$repeatId=$newProposalError ? inputText($_POST,'repeat_from') : inputText($_GET,'repeat');
$repeatSource=$repeatId!=='' && !$firstDraft ? (array_column($hostEvents,null,'id')[$repeatId] ?? null) : null;
$showNew=$newProposalError || $repeatSource || in_array(inputText($_GET,'draft'),['first','new','intake'],true);
$saved=inputText($_GET,'saved');
$canEdit=static fn(array $item):bool=>!$item['archived_at'] && $item['status']==='draft' && in_array($item['review_state'],['draft','changes'],true);
?>
<section class="wf-panel-page wf-operations-page">
    <?php panelPageIntro('Vendor / Sponsor workspace','Hosted Experiences','calendar',
        $pendingDraft ? 'Your drafts stay private. Once your membership is active, you can send them for publication review.' : 'Track proposals and open guest lists for published experiences.',
        ['url'=>'?view=hosted-experiences&draft=new#new-host-experience','label'=>$firstDraft?'Add first experience':'New proposal','primary'=>true]); ?>
    <?php if ($pendingDraft): ?><p><a href="?view=profile#membership-billing">← Profile &amp; Membership</a> · <a href="?view=profile#sponsor-services">My services</a></p><?php endif; ?>
    <?php if (!empty($home['host_crm'])): ?><p><a class="wf-row-action" href="?view=guest-crm">Guest CRM ↗</a></p><?php endif; ?>
    <?php if ($rosterContext): $hostRoster=true; require __DIR__ . '/roster-panel.php'; endif; ?>
    <h2>Your experiences (<?= count($hostEvents) ?>)</h2>
    <?php $hostState=static function(array $e):string {
        return match(true) {
            (bool)$e['archived_at'] => 'Archived',
            $e['status']==='cancelled' => 'Cancelled',
            $e['status']==='published' && (int)$e['ends_at']<time() => 'Completed',
            $e['status']==='published' => 'Published',
            $e['review_state']==='submitted' => 'In Waterfront review',
            $e['review_state']==='changes' => 'Changes requested',
            default => 'Draft',
        };
    };
    $hostSelection=inputText($_GET,'details') ?: inputText($_GET,'edit');
    $e=array_column($hostEvents,null,'id')[$hostSelection] ?? null; ?>
    <div class="wf-table-wrap wf-focus-table" id="hosted-table" role="region" aria-label="Your hosted experiences" tabindex="0">
    <table class="wf-user-table"><thead><tr><th scope="col">Experience</th><th scope="col">Miami time</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead><tbody>
    <?php foreach ($hostEvents as $item): ?><tr<?= $saved===$item['id']?' class="wf-host-saved"':'' ?>>
        <td><strong><?= h($item['title']) ?></strong> <?php if ($saved===$item['id']): ?><span class="wf-user-badge is-active">Saved</span><?php endif; ?><br><small><?= h($item['location']) ?></small></td>
        <td><?= h(ExperienceCalendar::localDate($item['starts_at'])) ?><br><small><?= h(ExperienceCalendar::durationLabel((int)ceil(($item['ends_at']-$item['starts_at'])/60))) ?></small></td><td><span class="wf-user-badge<?= $item['status']==='published'?' is-active':'' ?>"><?= h($hostState($item)) ?></span></td>
        <td><div class="wf-row-actions">
            <a class="wf-row-action" href="?view=hosted-experiences&amp;details=<?= h($item['id']) ?>#host-<?= h($item['id']) ?>">Open details</a>
            <?php if ($canEdit($item)): ?><a class="wf-row-action" href="?view=hosted-experiences&amp;edit=<?= h($item['id']) ?>#host-<?= h($item['id']) ?>">Edit</a><?php endif; ?>
            <?php if (!$firstDraft): ?><a class="wf-row-action" href="?view=hosted-experiences&amp;repeat=<?= h($item['id']) ?>#new-host-experience">Repeat</a><?php endif; ?>
            <?php if (!$item['archived_at'] && $item['status']==='published'): ?>
            <a class="wf-row-action" href="?view=hosted-experiences&amp;event=<?= h($item['id']) ?>#roster-results">Guest list &amp; check-in</a>
            <?php endif; ?>
            <?php if (!$pendingDraft && $home['community_enabled'] && $item['status']==='published' && (int)$item['ends_at']<time()): ?>
            <a class="wf-row-action" href="?view=memories&amp;experience=<?= h($item['id']) ?>">Event photos</a>
            <?php endif; ?>
        </div></td>
    </tr><?php endforeach; if (!$hostEvents): ?><tr><td colspan="4">Your saved experiences will appear here. Use <?= $firstDraft?'Add first experience':'New proposal' ?> to get started.</td></tr><?php endif; ?>
    </tbody></table></div>
    <?php if ($e): $editable=$canEdit($e); ?>
    <article id="host-<?= h($e['id']) ?>" class="wf-experience-card wf-list-detail">
        <div class="wf-experience-head"><div><a href="?view=hosted-experiences#hosted-table">Back to hosted experiences</a>
        <p class="kicker"><?= h($hostState($e)) ?> · <?= h(ExperienceCalendar::localDate($e['starts_at'])) ?></p><h3><?= h($e['title']) ?></h3></div></div>
        <p><?= h($e['location']) ?> · <?= (int)$e['capacity'] ?> places · <?= h(ExperienceCalendar::durationLabel((int)ceil(($e['ends_at']-$e['starts_at'])/60))) ?></p>
        <?php if ($e['review_state']==='changes' && $e['review_note']!==''): ?><p><strong>Waterfront feedback:</strong> <?= h($e['review_note']) ?></p><?php endif; ?>
        <?php require __DIR__ . '/experience-journal.php'; ?>
        <?php if ($editable): ?>
        <details class="wf-invite-panel"<?= inputText($_GET,'edit')===$e['id'] ? ' open' : '' ?>>
            <summary>Edit proposal</summary>
            <?php startForm('host-experience-save',['experience'=>$e['id']],true); $draftExperience=$e;
            $draftInput=inputText($_POST,'action')==='host-experience-save' && inputText($_POST,'experience')===$e['id'] ? $_POST : [];
            require __DIR__ . '/experience-form-fields.php'; require __DIR__ . '/experience-organizer-fields.php'; unset($draftInput); button('Save changes'); ?>
        </details>
        <?php if (!$pendingDraft): ?><div class="wf-experience-actions"><?php startForm('host-experience-submit',['experience'=>$e['id']]); button('Send for Waterfront review'); ?></div><?php endif; ?>
        <?php endif; ?>
        <?php if (!$e['archived_at'] && $e['status']==='published'): ?>
        <div class="wf-experience-actions"><a class="button" href="?view=hosted-experiences&amp;event=<?= h($e['id']) ?>#roster-results">Guest list &amp; check-in</a></div>
        <?php endif; ?>
    </article>
    <?php endif; ?>
    <details id="host-experience-guide" class="wf-invite-panel wf-host-guide">
        <summary>How to propose an experience</summary>
        <ol>
            <li><strong>Describe the experience.</strong> Explain what members will do and who it is for.</li>
            <li><strong>Pick one date.</strong> Add the venue, capacity, start time and duration. Use Repeat to offer another date.</li>
            <li><strong>Save and review.</strong> Check the draft, then send it to Waterfront. The club can ask for changes or publish it.</li>
        </ol>
        <p>For paid experiences, add your own booking link. Guests pay you directly. Verify their payments in your guest list.</p>
        <a class="wf-row-action" href="?view=hosted-experiences&amp;draft=new#new-host-experience">Start a draft</a>
    </details>
    <details id="new-host-experience" class="wf-invite-panel"<?= $showNew ? ' open' : '' ?>>
        <summary><?= $repeatSource?'Repeat on a new date':($firstDraft?'Your first experience':'Propose an experience') ?></summary>
        <p><a href="?view=hosted-experiences#hosted-table">Back to your experiences</a></p>
        <?php if ($repeatSource): ?><p>Pick a new date for <?= h($repeatSource['title']) ?>. We’ll reuse the photos unless you upload replacements. Add a fresh booking link for paid events.</p><?php endif; ?>
        <?php if ($sendWithApplication): ?><p>You can send this experience with your application or <a href="?view=profile&amp;application=continue#membership-billing">submit your profile on its own</a>.</p><?php endif; ?>
        <p>Include what members will do, where it will happen, and any conditions Waterfront should review.</p>
        <?php if ($hasFirstIdea && !$prefillFirstIdea): ?>
        <p><a class="wf-row-action" href="?view=hosted-experiences&amp;draft=intake#new-host-experience">Use my first experience idea</a></p>
        <?php endif; ?>
        <?php if ($prefillFirstIdea): ?><p>Your idea is prefilled below. Review it and add the confirmed date, venue and capacity.</p>
            <?php if (!empty($firstIdea['vendor_price'])): ?><p><strong>Member pricing proposed in your application:</strong> <?= h(MembershipBilling::displayVendorPrice($firstIdea['vendor_price'])) ?>. No checkout is enabled by this draft.</p><?php endif; ?>
        <?php endif; ?>
        <?php startForm('host-experience-save',$repeatSource?['repeat_from'=>$repeatSource['id']]:[],true);
        $draftExperience=$repeatSource ? array_diff_key($repeatSource,array_flip(['id','checkout_url','contact_kind','contact_value']))
            : ($prefillFirstIdea ? ['title'=>$firstIdea['vendor_title'],'description'=>$firstIdea['vendor_plan']] : []);
        $draftInput=$newProposalError ? $_POST : [];
        require __DIR__ . '/experience-form-fields.php'; require __DIR__ . '/experience-organizer-fields.php'; unset($draftInput); button($sendWithApplication?'Save experience and send application':($repeatSource?'Save new date as draft':'Save as draft')); ?>
    </details>
</section>
