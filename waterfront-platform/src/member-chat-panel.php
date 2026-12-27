<?php
$activePeer = $chatThread['peer'] ?? null;
$experienceId=inputText($_GET,'experience');
$chatEvent=array_column($home['experiences'],null,'id')[$experienceId] ?? null;
$aboutExperience=$activePeer && $chatEvent && ($chatEvent['host_id'] ?? '')===$activePeer['id'];
$older = inputText($_GET,'before');
$threadUrl = static fn(string $member): string => '?view=messages&member='.$member;
?>
<div id="wf-messages-page" class="ophyra-chat wf-direct-chat <?= $activePeer?'has-thread':'is-inbox' ?>" data-wf-chat>
    <aside class="chat-rail" aria-label="Conversations">
        <div class="chat-brand-card"><small>The Waterfront Mom Club</small><h2>Private messages</h2></div>
            <div class="chat-search-wrap"<?= !$chatInbox?' hidden':'' ?>><label class="wf-visually-hidden" for="wf-chat-search">Search conversations</label>
                <input class="chat-search" type="search" id="wf-chat-search" data-wf-chat-search placeholder="Search conversations"></div>
            <div class="wf-chat-rail-heading"><div class="chat-section-title">Conversations</div>
                <a class="wf-row-action" href="?view=directory">Find profiles</a>
                <a class="wf-row-action" href="?view=connections">My Connections</a></div>
            <p data-wf-chat-inbox-empty<?= $chatInbox?' hidden':'' ?>>Connect with a member or sponsor to start a private chat. <a href="?view=directory">Find profiles</a></p>
            <p data-wf-chat-no-results hidden>No matching conversations.</p>
            <div data-wf-chat-inbox-list>
            <?php foreach ($chatInbox as $person): $current=$activePeer && $person['id']===$activePeer['id']; ?>
                <a href="<?= h($threadUrl($person['id'])) ?>" class="chat-card<?= $current?' active':'' ?>"<?= $current?' aria-current="page"':'' ?>
                    data-wf-chat-card data-name="<?= h($person['name']) ?>" data-person="<?= h($person['id']) ?>" data-unread="<?= (int)$person['unread'] ?>">
                    <div class="chat-avatar" aria-hidden="true"><?php if (!empty($person['avatar'])): ?><img src="?view=profile-photo&amp;id=<?= h($person['id']) ?>&amp;slot=0" alt="" loading="lazy"><?php else: ?><?= h(memberInitials($person['name'])) ?><?php endif; ?></div>
                    <div><div class="chat-name"><?= h($person['name']) ?></div>
                    <?php if ($person['preview']!==''): ?><div class="chat-preview"><?= h($person['preview']) ?></div><?php endif; ?>
                    <?php if ($person['time']!==''): ?><time class="wf-chat-last-time"><?= h($person['time']) ?></time><?php endif; ?></div>
                    <?php if ($person['unread']>0): ?><span class="chat-count" aria-label="<?= $person['unread'] ?> unread"><?= $person['unread'] ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
            </div>
    </aside>
    <section class="chat-stage" aria-label="Private conversation">
        <?php if ($activePeer): ?>
            <header class="chat-topbar">
                <a class="chat-back" href="?view=messages">← All conversations</a>
                <div class="wf-chat-person">
                    <span class="chat-avatar">
                        <?php if ($club->memberProfiles()->sharedAvatar($activePeer['id'])): ?><img src="?view=profile-photo&amp;id=<?= h($activePeer['id']) ?>&amp;slot=0" alt="<?= h($activePeer['name']) ?>">
                        <?php else: ?><?= h(memberInitials($activePeer['name'])) ?><?php endif; ?>
                    </span>
                    <h3><a href="?view=member-profile&amp;member=<?= h($activePeer['id']) ?>"><?= h($activePeer['name']) ?></a></h3>
                </div>
                <span class="chat-status-pill"><?= $activePeer['relation']==='accepted'?'Private connection':'Event question' ?></span>
            </header>
            <section class="chat-messages" id="chat-messages" role="log" aria-live="polite" aria-label="Messages" tabindex="0"
                <?php if ($older===''): ?>data-wf-chat-feed data-peer="<?= h($activePeer['id']) ?>" data-latest="<?= h($chatThread['latest']) ?>"<?php endif; ?>>
                <?php if ($older!==''): ?><a class="chat-dayline" href="<?= h($threadUrl($activePeer['id'])) ?>">Latest messages</a><?php endif; ?>
                <a class="chat-dayline" data-wf-chat-older href="<?= h($threadUrl($activePeer['id']).'&before='.$chatThread['older']) ?>"<?= $chatThread['older']===''?' hidden':'' ?>>Older messages</a>
                <?php if (!$chatThread['messages']): ?><div class="chat-empty" data-wf-chat-empty><h3>Start a conversation</h3></div><?php endif; ?>
                <?php foreach ($chatThread['messages'] as $message): ?>
                    <article class="chat-bubble <?= $message['mine']?'me':'them' ?>" data-chat-id="<?= h($message['id']) ?>">
                        <?php if (!empty($message['photo'])): ?><a class="wf-chat-photo" href="?view=memories&amp;<?= !empty($message['photo']['post'])?'post='.h($message['photo']['id']):'experience='.h($message['photo']['event']).'#event-photo-'.h($message['photo']['id']) ?>">Reply to an event photo</a><?php endif; ?>
                        <div class="chat-message-text"><?= h($message['text']) ?></div><div class="timestamp"><?= h($message['time']) ?></div>
                    </article>
                <?php endforeach; ?>
            </section>
            <?php if (!empty($chatPhoto)): ?><p class="wf-chat-reply-note">Replying privately to an event photo. <a href="<?= h($threadUrl($activePeer['id'])) ?>">Remove photo reference</a></p><?php endif; ?>
            <?php if ($aboutExperience): ?>
                <p class="wf-chat-reply-note"><a href="?view=experiences&amp;details=<?= h($experienceId) ?>#discover-details">← <?= h($chatEvent['title']) ?></a></p>
            <?php endif; ?>
            <?php if ($activePeer['relation']==='incoming'): ?>
                <div class="wf-row-actions wf-chat-reply-note">
                    <?php startForm('connection-response',['member'=>$activePeer['id'],'accept'=>'1']); button('Accept & reply');
                    startForm('connection-response',['member'=>$activePeer['id']]); button('Decline'); ?>
                </div>
            <?php elseif ($activePeer['relation']==='outgoing'): ?>
                <p class="wf-chat-reply-note">Your question was sent. The host can reply after accepting your request.</p>
            <?php else: ?>
            <div id="chat-compose">
            <?php startForm('chat-send',['member'=>$activePeer['id']]+(!empty($chatPhoto)?['photo_id'=>$chatPhoto]:[])
                +($aboutExperience?['experience'=>$experienceId]:[]),false,'chat-compose'); ?>
                <div class="chat-compose-inner">
                    <label class="wf-visually-hidden" for="wf-chat-message">Message</label>
                    <input type="text" name="message" id="wf-chat-message" maxlength="1500" required autocomplete="off" placeholder="Write a message"<?= inputText($_POST,'action')==='chat-send'?' value="'.h(inputText($_POST,'message')).'"':'' ?>>
                    <button aria-label="Send" type="submit"><?= panelIcon('send') ?><span>Send</span></button>
                </div>
                <p class="wf-chat-send-status" data-wf-send-status role="status" hidden></p>
            </form>
            </div>
            <?php endif; ?>
        <?php else: ?><div class="chat-empty"><h3>Choose a conversation</h3><p>Messages are available between accepted connections.</p></div><?php endif; ?>
    </section>
</div>
