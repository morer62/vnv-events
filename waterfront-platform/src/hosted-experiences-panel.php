<?php declare(strict_types=1);
$pendingDraft=!empty($home['sponsor_drafts']);
$canManage=$pendingDraft || $home['sponsor_active'];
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
<section class="wf-panel-page wf-operations-page wf-host-workspace">
    <?php if ($e):
        $editable=$canManage && $canEdit($e);
        $date=ExperienceCalendar::localDate($e['starts_at']);
    ?>
    <article id="host-<?= h($e['id']) ?>" class="wf-list-detail wf-host-detail">
        <nav class="wf-host-nav" aria-label="Experience navigation">
            <a href="?view=hosted-experiences#hosted-table">← Hosted Experiences</a>
            <?php if ($home['host_crm']): ?><a href="?view=guest-crm">Guest CRM <?= panelIcon('arrow') ?></a><?php endif; ?>
        </nav>
        <p class="kicker"><?= h($hostState($e)) ?> · <?= h(Club::CATEGORIES[$e['category']] ?? '') ?></p>
        <h1><?= h($e['title']) ?></h1>
        <div class="wf-host-facts">
            <span><?= panelIcon('calendar') ?> <?= h($date) ?></span>
            <span><?= panelIcon('pin') ?> <?= h($e['location']) ?></span>
            <span><?= panelIcon('users') ?> <?= (int)$e['capacity'] ?> places</span>
            <span><?= panelIcon('info') ?> <?= h(ExperienceCalendar::durationLabel((int)ceil(($e['ends_at']-$e['starts_at'])/60))) ?></span>
        </div>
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
        <div class="wf-experience-actions">
            <?php if ($home['sponsor_active'] && !$e['archived_at'] && $e['status']==='published'): ?>
                <a class="button" href="?view=hosted-experiences&amp;event=<?= h($e['id']) ?>#roster-results">Guest list &amp; check-in</a>
            <?php endif; ?>
            <?php if ($canManage && !$firstDraft): ?><a class="wf-row-action" href="?view=hosted-experiences&amp;repeat=<?= h($e['id']) ?>#new-host-experience">Repeat on a new date</a><?php endif; ?>
            <?php if (!$canManage && !$home['host_crm'] && !empty($home['billing_access'])): ?><a class="button" href="<?= h(MembershipBilling::paymentUrl()) ?>">Pay membership to activate Guest CRM</a><?php endif; ?>
        </div>
    </article>
    </section>
    <?php return; endif; ?>
    <?php panelPageIntro('Vendor / Sponsor workspace','Hosted Experiences','calendar',
        $canManage ? 'Open a proposal to review its photos and details. Manage guests from published experiences.' : 'View your published experiences and private drafts.',
        $canManage ? ['url'=>'?view=hosted-experiences&draft=new#new-host-experience','label'=>$firstDraft?'Add first experience':'New proposal','primary'=>true] : null); ?>
    <nav class="wf-host-nav" aria-label="Sponsor workspace">
        <a href="?view=home">← Club home</a>
        <?php if ($home['host_crm']): ?><a href="?view=guest-crm">Guest CRM <?= panelIcon('arrow') ?></a>
        <?php elseif ($home['sponsor_review'] && !empty($home['billing_access'])): ?><a href="<?= h(MembershipBilling::paymentUrl()) ?>">Pay membership to activate Guest CRM <?= panelIcon('arrow') ?></a><?php endif; ?>
        <?php if ($pendingDraft): ?><a href="?view=profile#sponsor-services">My services</a><?php endif; ?>
    </nav>
    <?php if ($rosterContext): $hostRoster=true; require __DIR__ . '/roster-panel.php'; endif; ?>
    <h2>Your experiences (<?= count($hostEvents) ?>)</h2>
    <div class="wf-host-grid" id="hosted-table" role="region" aria-label="Your hosted experiences">
    <?php foreach ($hostEvents as $item):
        $details='?view=hosted-experiences&details='.$item['id'];
    ?>
        <article class="wf-host-card">
            <a class="wf-host-entry" href="<?= h($details) ?>">
                <?php if ($item['has_cover']): ?>
                    <img src="?view=experience-photo&amp;id=<?= h($item['id']) ?>&amp;slot=0" alt="" loading="lazy">
                <?php endif; ?>
                <div class="wf-host-card-copy">
                    <div class="wf-host-state">
                        <span class="wf-user-badge<?= $item['status']==='published'?' is-active':'' ?>"><?= h($hostState($item)) ?></span>
                        <?php if ($saved===$item['id']): ?><span class="wf-user-badge is-active">Saved</span><?php endif; ?>
                    </div>
                    <h3><?= h($item['title']) ?></h3>
                    <p><?= panelIcon('calendar') ?> <?= h(ExperienceCalendar::localDate($item['starts_at'])) ?></p>
                    <p><?= panelIcon('pin') ?> <?= h($item['location']) ?></p>
                    <span class="wf-host-open">Open details <?= panelIcon('arrow') ?></span>
                </div>
            </a>
            <?php if ($canManage): ?><div class="wf-host-nav">
                <?php if ($canEdit($item)): ?><a href="?view=hosted-experiences&amp;edit=<?= h($item['id']) ?>#host-<?= h($item['id']) ?>">Edit</a><?php endif; ?>
                <?php if (!$firstDraft): ?><a href="?view=hosted-experiences&amp;repeat=<?= h($item['id']) ?>#new-host-experience">Repeat</a><?php endif; ?>
                <?php if (!$item['archived_at'] && $item['status']==='published'): ?>
                    <a href="?view=hosted-experiences&amp;event=<?= h($item['id']) ?>#roster-results">Guest list &amp; check-in</a>
                    <?php if ($home['community_enabled'] && (int)$item['ends_at']<time()): ?>
                        <a href="?view=memories&amp;experience=<?= h($item['id']) ?>">Event photos</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div><?php endif; ?>
        </article>
    <?php endforeach; ?>
    </div>
    <?php if (!$hostEvents): ?><p>Your saved experiences will appear here.</p><?php endif; ?>
    <?php if (!$canManage): ?></section><?php return; endif; ?>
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
