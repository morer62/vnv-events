<?php declare(strict_types=1); ?>
<section class="wf-panel-page wf-operations-page">
    <?php panelPageIntro('The Waterfront Mom Club','Club messages','chat','Private conversations about Waterfront events.'); ?>
    <?php if ($eventThread): ?>
        <article class="wf-club-event-details wf-club-thread" id="conversation">
            <a href="?view=club-chat">← All club messages</a>
            <h2><?= h($eventThread['title']) ?></h2>
            <p class="kicker"><?= h($admin?$eventThread['name']:'Waterfront team') ?></p>
            <div data-club-thread data-admin="<?= (int)$admin ?>" data-peer="<?= h($admin?$eventThread['name']:'Waterfront') ?>" aria-live="polite" role="log">
                <?php foreach ($eventThread['messages'] as $message): ?>
                    <div class="<?= (bool)$message['from_club']===$admin?'mine':'reply' ?>">
                        <strong><?= (bool)$message['from_club']===$admin?'You':h($admin?$eventThread['name']:'Waterfront') ?></strong>
                        <p><?= h($message['body']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php startForm('club-event-message',['experience'=>$eventThread['experience_id'],'member'=>$eventThread['member_id']]); ?>
            <label>Your message<textarea name="body" required rows="3" maxlength="2000"></textarea></label>
            <?php button('Send message'); ?>
        </article>
    <?php elseif (!$eventInbox): ?>
        <article class="wf-block"><h2>No conversations yet</h2>
            <?php if (!$admin): ?><a href="?view=experiences&amp;club=1">Choose a club event to ask a question</a><?php endif; ?>
        </article>
    <?php else: ?>
        <div class="wf-club-events-grid">
        <?php foreach ($eventInbox as $conversation): ?>
            <a class="wf-club-event-card" href="?view=club-chat&amp;experience=<?= h($conversation['experience_id']) ?><?= $admin?'&amp;member='.h($conversation['member_id']):'' ?>#conversation">
                <p class="kicker"><?= h($admin?$conversation['name']:'Waterfront team') ?></p>
                <h2><?= h($conversation['title']) ?></h2>
                <small><?= h(eastern($conversation['latest'])) ?></small>
            </a>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
