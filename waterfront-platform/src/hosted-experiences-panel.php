<?php declare(strict_types=1); ?>
<section class="wf-panel-page">
    <p class="kicker">Vendor / Sponsor workspace</p>
    <h1>Hosted Experiences</h1>
    <p>Propose an experience, then manage your guest list once Waterfront publishes it.</p>
    <details id="new-host-experience" class="wf-invite-panel"<?= inputText($_POST,'action')==='host-experience-save' && !inputText($_POST,'experience') ? ' open' : '' ?>>
        <summary>Propose an experience</summary>
        <p>Include what members will do, where it will happen, and any conditions Waterfront should review.</p>
        <?php startForm('host-experience-save'); $draftExperience=[]; require __DIR__ . '/experience-form-fields.php'; button('Save as draft'); ?>
    </details>
    <?php if ($rosterContext): $hostRoster=true; require __DIR__ . '/roster-panel.php'; endif; ?>
    <h2>Your experiences</h2>
    <?php if (!$hostEvents): ?><p>No proposals yet. Create a draft to get started.</p><?php endif; ?>
    <?php foreach ($hostEvents as $e):
        $editable = !$e['archived_at'] && $e['status']==='draft' && in_array($e['review_state'],['draft','changes'],true);
        $state = match(true) {
            (bool)$e['archived_at'] => 'Archived',
            $e['status']==='cancelled' => 'Cancelled',
            $e['status']==='published' && (int)$e['ends_at']<time() => 'Completed',
            $e['status']==='published' => 'Published',
            $e['review_state']==='submitted' => 'In Waterfront review',
            $e['review_state']==='changes' => 'Changes requested',
            default => 'Draft',
        };
    ?>
    <article id="host-<?= h($e['id']) ?>" class="wf-experience-card">
        <div class="wf-experience-head"><div><p class="kicker"><?= h($state) ?> · <?= h(eastern($e['starts_at'])) ?></p><h3><?= h($e['title']) ?></h3></div></div>
        <p><?= h($e['location']) ?> · <?= (int)$e['capacity'] ?> places</p>
        <?php if ($e['review_state']==='changes' && $e['review_note']!==''): ?><p><strong>Waterfront feedback:</strong> <?= h($e['review_note']) ?></p><?php endif; ?>
        <?php if ($editable): ?>
        <details class="wf-invite-panel"<?= inputText($_GET,'edit')===$e['id'] ? ' open' : '' ?>>
            <summary>Edit proposal</summary>
            <?php startForm('host-experience-save',['experience'=>$e['id']]); $draftExperience=$e; require __DIR__ . '/experience-form-fields.php'; button('Save changes'); ?>
        </details>
        <div class="wf-experience-actions"><?php startForm('host-experience-submit',['experience'=>$e['id']]); button('Send for Waterfront review'); ?></div>
        <?php else: ?><p><?= nl2br(h($e['description'])) ?></p><?php endif; ?>
        <?php if (!$e['archived_at'] && $e['status']==='published'): ?>
        <div class="wf-experience-actions"><a class="button" href="?view=hosted-experiences&amp;event=<?= h($e['id']) ?>#roster-results">Guest list &amp; check-in</a></div>
        <?php endif; ?>
    </article>
    <?php endforeach; ?>
</section>
