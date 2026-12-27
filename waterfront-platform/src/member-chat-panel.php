<?php
$clubMode=$view==='club-chat';
$activePeer=$chatThread['peer']??null;
$older=$clubMode?'':inputText($_GET,'before');
$inboxUrl=$clubMode?'?view=club-chat':'?view=messages';
$threadUrl=static fn(string $id): string => $inboxUrl.'&member='.rawurlencode($id);
$companies=array_column($chatInbox,'company','id');
$groups=['Conversations'=>[], 'Available contacts'=>[]];
foreach ($chatInbox as $person) {
    $groups[$person['has_messages']?'Conversations':'Available contacts'][]=$person;
}
$eventDraft=!$clubMode && $activePeer && !empty($chatEvent) && empty($chatPhoto)
    && ($activePeer['relation']==='accepted' || !$chatThread['messages']);
$firstQuestion=$eventDraft && $activePeer['relation']!=='accepted' && !$chatThread['messages'];
$canSend=$activePeer && ($clubMode || $activePeer['relation']==='accepted' || $firstQuestion);
$photoUrl=static fn(array $photo): string => '?view=memories&'.(!empty($photo['post'])?'post='.$photo['id']:'experience='.$photo['event'].'#event-photo-'.$photo['id']);
$experienceUrl=static fn(string $id): string => '?view=experiences&details='.$id.'#discover-details';
?>
<div id="wf-messages-page" class="ophyra-chat wf-direct-chat <?= $activePeer?'has-thread':'is-inbox' ?>" data-chat-root data-wf-chat<?= $clubMode?' data-club-chat':'' ?>>
    <aside class="chat-rail" aria-label="Conversations">
        <div class="chat-brand-card">
            <small>Waterfront Chat</small>
            <h2><?= $clubMode?'Club messages':'One place for members and hosts.' ?></h2>
        </div>
        <div class="chat-search-wrap">
            <input class="chat-search" type="search" data-chat-search data-wf-chat-search aria-label="Search conversations" placeholder="Search people, companies or messages...">
        </div>
        <p data-wf-chat-no-results hidden>No matching conversations.</p>
        <?php foreach ($groups as $label=>$people): $contacts=$label==='Available contacts'; ?>
        <div class="chat-section-title"<?= $contacts && !$people?' hidden':'' ?>><?= $label ?></div>
        <div <?= $contacts?'data-chat-contacts':'data-chat-list' ?><?= $contacts && !$people?' hidden':'' ?>>
            <?php if (!$contacts): ?><p data-wf-chat-inbox-empty<?= $people?' hidden':'' ?>>No active conversations yet.</p><?php endif; ?>
            <?php foreach ($people as $person):
                $current=$activePeer && $person['id']===$activePeer['id'];
                $company=$person['company']??'';
            ?>
                <a href="<?= h($person['url']??$threadUrl($person['id'])) ?>" class="chat-card <?= $contacts?'contact':'thread' ?><?= $current?' active':'' ?>"<?= $current?' aria-current="page"':'' ?>
                    data-wf-chat-card data-person="<?= h($person['id']) ?>" data-search-text="<?= h($person['name'].' '.$company.' '.$person['preview']) ?>">
                    <div class="chat-avatar" aria-hidden="true"><?php if (!empty($person['avatar'])): ?><img src="?view=profile-photo&amp;id=<?= h($person['id']) ?>&amp;slot=0" alt="" loading="lazy"><?php else: ?><?= h(memberInitials($person['name'])) ?><?php endif; ?></div>
                    <div>
                        <div class="chat-name"><?= h($person['name']) ?></div>
                        <?php if ($company!==''): ?><div class="chat-company"><?= h($company) ?></div><?php endif; ?>
                        <?php if ($person['preview']!==''): ?><div class="chat-preview"><?= h($person['preview']) ?></div><?php endif; ?>
                    </div>
                    <?php if ($contacts): ?><span class="chat-plus" aria-hidden="true">+</span>
                    <?php elseif ($person['unread']>0): ?><span class="chat-count" aria-label="<?= $person['unread'] ?> unread"><?= $person['unread'] ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
    </aside>
    <section class="chat-stage" aria-label="Private conversation">
        <?php if ($activePeer): ?>
            <header class="chat-topbar">
                <div>
                    <a class="chat-back" href="<?= h($inboxUrl) ?>" data-chat-back>Back to chats</a>
                    <h3><?= h($activePeer['name']) ?></h3>
                    <?php if ($clubMode): ?>
                        <p><?php if ($admin): ?><?= h($eventThread['title']) ?><?php else: ?><a href="<?= h($experienceUrl($eventThread['experience_id'])) ?>"><?= h($eventThread['title']) ?></a><?php endif; ?></p>
                    <?php elseif (!empty($companies[$activePeer['id']])): ?><p><?= h($companies[$activePeer['id']]) ?></p><?php endif; ?>
                </div>
                <span class="chat-status-pill">Secure thread</span>
            </header>
            <section class="chat-messages" id="chat-messages" role="log" aria-live="polite" aria-label="Messages" tabindex="0"
                <?php if ($clubMode): ?>data-club-thread data-admin="<?= (int)$admin ?>" data-peer="<?= h($activePeer['name']) ?>"
                <?php elseif ($older==='' && !$firstQuestion): ?>data-wf-chat-feed data-peer="<?= h($activePeer['id']) ?>" data-latest="<?= h($chatThread['latest']) ?>"<?php endif; ?>>
                <?php if (!$clubMode): ?>
                    <?php if ($older!==''): ?><a class="chat-dayline" href="<?= h($threadUrl($activePeer['id'])) ?>">Latest messages</a><?php endif; ?>
                    <a class="chat-dayline" data-wf-chat-older href="<?= h($threadUrl($activePeer['id']).'&before='.$chatThread['older']) ?>"<?= $chatThread['older']===''?' hidden':'' ?>>Older messages</a>
                <?php endif; ?>
                <?php if (!$chatThread['messages']): ?><div class="chat-empty" data-wf-chat-empty><h3>This thread is ready.</h3><p>Send your first message below.</p></div><?php endif; ?>
                <?php foreach ($chatThread['messages'] as $message): ?>
                    <article class="chat-bubble <?= $message['mine']?'me':'them' ?>" data-chat-id="<?= h($message['id']) ?>">
                        <?php if (!$message['mine']): ?><div class="sender-info"><?= h($activePeer['name']) ?></div><?php endif; ?>
                        <?php if (!empty($message['photo'])): ?>
                            <a class="wf-chat-reference" href="<?= h($photoUrl($message['photo'])) ?>">Reply to an event photo</a>
                        <?php elseif (!empty($message['experience'])): ?>
                            <a class="wf-chat-reference" href="<?= h($experienceUrl($message['experience']['id'])) ?>"><?= h($message['experience']['title']) ?></a>
                        <?php endif; ?>
                        <div class="chat-message-text"><?= h($message['text']) ?></div>
                        <div class="timestamp"><?= h($message['time']) ?></div>
                    </article>
                <?php endforeach; ?>
            </section>
            <?php if ($canSend): ?>
                <div id="chat-compose">
                <?php if ($clubMode): ?>
                    <?php startForm('club-event-message',['experience'=>$eventThread['experience_id'],'member'=>$eventThread['member_id']],false,'chat-compose'); ?>
                <?php else: ?>
                    <?php startForm('chat-send',['member'=>$activePeer['id']]+(!empty($chatPhoto)?['photo_id'=>$chatPhoto['id']]:[])
                        +($eventDraft?['experience'=>$chatEvent['id']]:[]),false,'chat-compose'); ?>
                    <?php if ($eventDraft || !empty($chatPhoto)): ?>
                        <div class="wf-chat-reply-note" data-draft-reference>
                            <?php if ($eventDraft): ?><a href="<?= h($experienceUrl($chatEvent['id'])) ?>"><?= h($chatEvent['title']) ?></a>
                            <?php else: ?><a href="<?= h($photoUrl($chatPhoto)) ?>">Replying privately to an event photo.</a><?php endif; ?>
                            <?php if (!$firstQuestion): ?><a href="<?= h($threadUrl($activePeer['id'])) ?>" aria-label="Remove reference">×</a><?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($firstQuestion): ?><p class="wf-chat-reply-note">The host can reply after accepting your connection request.</p><?php endif; ?>
                <?php endif; ?>
                <div class="chat-compose-inner">
                    <label class="wf-visually-hidden" for="wf-chat-message">Message</label>
                    <input type="text" name="<?= $clubMode?'body':'message' ?>" id="wf-chat-message" maxlength="<?= $clubMode?2000:1500 ?>" required autocomplete="off" placeholder="Write a clear message..."<?= inputText($_POST,'action')==='chat-send'?' value="'.h(inputText($_POST,'message')).'"':'' ?>>
                    <button type="submit">Send</button>
                </div>
                <p class="wf-chat-send-status" data-wf-send-status role="status" hidden></p>
            </form>
            </div>
            <?php elseif ($activePeer['relation']==='incoming'): ?>
                <div class="wf-row-actions wf-chat-reply-note">
                    <?php startForm('connection-response',['member'=>$activePeer['id'],'accept'=>'1']); button('Accept & reply');
                    startForm('connection-response',['member'=>$activePeer['id']]); button('Decline'); ?>
                </div>
            <?php else: ?>
                <p class="wf-chat-reply-note">The host can reply after accepting your connection request.</p>
            <?php endif; ?>
        <?php else: ?>
            <div class="chat-empty"><h3>Select a conversation</h3><p>Choose a contact or an existing conversation to start messaging.</p></div>
        <?php endif; ?>
    </section>
</div>
