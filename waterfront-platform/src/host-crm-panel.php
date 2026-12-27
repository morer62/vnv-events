<?php declare(strict_types=1);
$crm=$club->hostCrm();
$events=$crm->events($u);
$filters=['q'=>trim(inputText($_GET,'q')),'category'=>inputText($_GET,'category'),'source'=>inputText($_GET,'source')];
$contacts=$crm->contacts($u,...array_values($filters));
$editing=inputText($_GET,'contact');
$contact=$editing==='' ? [] : (array_column($contacts,null,'id')[$editing] ?? []);
$showForm=isset($_GET['new']) || ($contact['manual'] ?? false);
if ($showForm && inputText($_POST,'action')==='host-contact-save' && !empty($error)) {
    foreach (['name','email','phone','category','notes'] as $key) $contact[$key]=inputText($_POST,$key);
    $contact['source_id']=inputText($_POST,'source');
}
$eventLabel=static fn(array $event): string=>$event['title'].' · '.ExperienceCalendar::localDate($event['starts_at']);
$openEvents=$home['sponsor_active'] ? array_filter($events,static fn($event)=>min((int)$event['deadline'],(int)$event['starts_at'])>time() && in_array($event['method'],['free','organizer'],true)) : [];
?>
<section class="wf-panel-page wf-operations-page wf-guest-crm">
    <?php panelPageIntro($home['sponsor_profile']['organization'] ?? 'Vendor / Sponsor workspace','Guest CRM','users',
        'Your contacts, connection requests and guests in one place.',
        ['url'=>'?view=guest-crm&new=1#guest-contact','label'=>'Add contact','primary'=>true]); ?>
    <nav class="wf-host-nav" aria-label="Sponsor workspace">
        <a href="?view=hosted-experiences"><?= panelIcon('calendar') ?> Hosted Experiences</a>
        <?php if ($home['connections']!==null): ?><a href="?view=messages"><?= panelIcon('chat') ?> Messages</a>
        <a href="?view=profile#private-connections"><?= panelIcon('users') ?> Manage connections</a><?php endif; ?>
        <a href="?view=home"><?= panelIcon('home') ?> Club home</a>
        <?php if (!empty($home['billing_access'])): ?><a href="<?= h(MembershipBilling::paymentUrl()) ?>?section=history"><?= panelIcon('chart') ?> Payment History</a><?php endif; ?>
    </nav>
    <?php if ($showForm): ?>
    <section class="wf-invite-panel" id="guest-contact">
        <h2><?= $editing ? 'Edit contact' : 'Add contact' ?></h2>
        <?php startForm('host-contact-save',['contact'=>$editing]); ?>
        <div class="wf-invite-fields">
            <?php field('Name','name','text','',$contact['name'] ?? ''); ?>
            <label>Email <input name="email" type="email" maxlength="190" value="<?= h($contact['email'] ?? '') ?>"></label>
            <label>Phone <input name="phone" type="tel" maxlength="40" value="<?= h($contact['phone'] ?? '') ?>"></label>
            <label>Category <select name="category">
                <?php foreach (HostCrm::CATEGORIES as $key=>$label): if ($key==='connections') continue; ?>
                <option value="<?= h($key) ?>"<?= ($contact['category'] ?? 'guests')===$key?' selected':'' ?>><?= h($label) ?></option>
                <?php endforeach; ?>
            </select></label>
            <label>Previous experience <select name="source">
                <option value="">No previous experience</option>
                <?php foreach ($events as $event): if ((int)$event['starts_at']>time()) continue; ?>
                <option value="<?= h($event['id']) ?>"<?= ($contact['source_id'] ?? '')===$event['id']?' selected':'' ?>><?= h($eventLabel($event)) ?></option>
                <?php endforeach; ?>
            </select></label>
        </div>
        <label>Private notes <textarea name="notes" rows="3" maxlength="1000"><?= h($contact['notes'] ?? '') ?></textarea></label>
        <div class="wf-row-actions"><button>Save contact</button><a class="wf-row-action" href="?view=guest-crm">Cancel</a></div>
        </form>
        <?php if ($editing): ?>
        <details><summary>Remove contact</summary>
            <?php startForm('host-contact-remove',['contact'=>$editing]); button('Remove this contact'); ?>
        </details>
        <?php endif; ?>
    </section>
    <?php endif; ?>
    <form method="get" class="wf-invite-panel">
        <input type="hidden" name="view" value="guest-crm">
        <div class="wf-invite-fields">
            <label>Find a contact <input type="search" name="q" placeholder="Name, email or phone" value="<?= h($filters['q']) ?>"></label>
            <label>Category <select name="category">
                <option value="">All categories</option>
                <?php foreach (HostCrm::CATEGORIES as $key=>$label): ?>
                <option value="<?= h($key) ?>"<?= $filters['category']===$key?' selected':'' ?>><?= h($label) ?></option>
                <?php endforeach; ?>
            </select></label>
            <label>Experience <select name="source">
                <option value="">All experiences</option>
                <?php foreach ($events as $event): ?>
                <option value="<?= h($event['id']) ?>"<?= $filters['source']===$event['id']?' selected':'' ?>><?= h($eventLabel($event)) ?></option>
                <?php endforeach; ?>
            </select></label>
        </div>
        <div class="wf-row-actions">
            <button>Apply filters</button><a class="wf-row-action" href="?view=guest-crm">Clear</a>
            <a class="wf-row-action" href="?<?= h(http_build_query(['view'=>'guest-csv']+$filters)) ?>">Export CSV</a>
        </div>
    </form>
    <h2>Contacts (<?= count($contacts) ?>)</h2>
    <?php if (!$contacts): ?><p><?= array_filter($filters)?'No contacts match your filters.':'Add your first contact or open an experience to view its guest list.' ?></p>
    <?php else: ?>
    <div class="wf-table-wrap" role="region" aria-label="Guest contacts" tabindex="0">
        <table class="wf-user-table">
            <thead><tr><th scope="col">Name</th><th scope="col">Category</th><th scope="col">Experiences</th><th scope="col">Contact &amp; notes</th></tr></thead>
            <tbody>
            <?php foreach ($contacts as $row): ?>
            <tr>
                <td><?php if (!empty($row['avatar'])): ?><img class="wf-crm-avatar" width="36" height="36" src="?view=profile-photo&amp;id=<?= h($row['id']) ?>&amp;slot=0" alt=""><?php endif; ?>
                    <strong><?= h($row['name']) ?></strong>
                    <?php if (!empty($row['connection'])): ?><br><small><?= match($row['connection']) {
                        'accepted'=>'Connected','incoming'=>'Request received',default=>'Request sent',
                    } ?></small><?php endif; ?>
                    <?php if (!empty($row['connection']) && ($row['connection']==='accepted' || $row['has_messages'])): ?>
                        <div class="wf-row-actions">
                            <a class="wf-row-action" href="?view=messages&amp;member=<?= h($row['id']) ?>"><?= panelIcon('chat') ?> <?= $row['connection']==='accepted'?'Open chat':'Read question' ?></a>
                        </div>
                    <?php endif; ?>
                </td>
                <td><span class="wf-user-badge<?= $row['category']==='attendees'?' is-active':'' ?>"><?= h(HostCrm::CATEGORIES[$row['category']]) ?></span></td>
                <td><?= h(implode(' / ',$row['sources']) ?: '—') ?>
                    <?php if ($row['payment']): ?><br><small>Payment <?= h(strtolower($row['payment'])) ?></small><?php endif; ?>
                </td>
                <td><?php if ($row['manual']): ?>
                    <?= h($row['email']) ?> <?= h($row['phone']) ?>
                    <?php if ($row['notes']): ?><p><?= nl2br(h($row['notes'])) ?></p><?php endif; ?>
                    <a href="?view=guest-crm&amp;contact=<?= h($row['id']) ?>#guest-contact">Edit contact</a>
                    <?php elseif (!empty($row['connection'])): ?>
                        <div class="wf-row-actions">
                            <?php if ($row['connection']==='incoming'):
                                startForm('connection-response',['member'=>$row['id'],'accept'=>'1']); button('Accept & chat');
                                startForm('connection-response',['member'=>$row['id']]); button('Decline');
                            endif; ?>
                            <a href="<?= h(MemberProfiles::url($row['id'])) ?>">View profile</a>
                        </div>
                    <?php else: ?>Club member<?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
    <?php if ($openEvents): ?><p>To invite returning guests, choose an upcoming experience.</p>
    <div class="wf-row-actions">
        <?php foreach ($openEvents as $event): ?>
        <a class="wf-row-action" href="?view=hosted-experiences&amp;event=<?= h($event['id']) ?>#invite-guests"><?= h($eventLabel($event)) ?></a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>
