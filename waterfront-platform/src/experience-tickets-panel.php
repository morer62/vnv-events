<?php
// Included by the Level 1 experience workspace.
if ($e['method']==='organizer' || !empty($e['checkout_url']) || !empty($e['contact_kind'])): ?>
<section class="wf-event-full wf-ticket-card" id="experience-tickets" aria-labelledby="wf-ticket-title">
    <h4 id="wf-ticket-title">Organizer-managed registration</h4>
    <p>Guests pay the organizer directly. The organizer checks payments and confirms guests in the roster.</p>
    <?php if ($e['method']==='organizer'): $admissions=$club->experienceAdmissions($u,$eventId); ?>
    <dl class="wf-admissions-counts">
        <div><dt>Confirmed by organizer</dt><dd><?= $admissions['confirmed'] ?></dd></div>
        <div><dt>Awaiting confirmation</dt><dd><?= $admissions['requested'] ?></dd></div>
        <div><dt>Checked in</dt><dd><?= $admissions['checked_in'] ?></dd></div>
        <div><dt>Unconfirmed places</dt><dd><?= max(0,(int)$e['capacity']-$admissions['confirmed']) ?></dd></div>
    </dl>
    <?php endif; ?>
    <a class="wf-row-action" href="<?= h(experienceUrl(['details'=>$eventId,'tab'=>'guests'],'#roster-results')) ?>">Open guest list ↗</a>
</section>
<?php return; endif;
$ticketConfig = $club->ticketConfiguration($u, $eventId);
$typeNames = array_column($ticketConfig['types'], 'name', 'id');
$stageNames = array_column($ticketConfig['stages'], 'name', 'id');
$canConfigureTickets = $e['status'] === 'draft' && !$showArchive;
?>
<section class="wf-event-full wf-ticket-layout" id="experience-tickets" aria-labelledby="wf-ticket-title">
    <div class="wf-ticket-heading">
        <div><h4 id="wf-ticket-title">Tickets</h4>
            <p><?= $canConfigureTickets ? 'Set each ticket type, sales window and allocation. Members and sponsors can buy either category.' : 'Ticket configuration is read-only. Manage arrivals in Reservations &amp; Check-in.' ?></p>
        </div>
        <span class="wf-user-badge"><?= h($canConfigureTickets ? 'Draft setup' : match($e['method']) {'manual'=>'Manual admissions','free'=>'Free RSVP','paid'=>'Online sales',default=>'Read-only'}) ?></span>
    </div>
    <?php if ($e['method']==='paid' && !$mobilePanel && !PlayReview::enabled()):
        $sold=$club->ticketSales()->receipts($u,$eventId); ?>
        <section class="wf-ticket-card">
            <h5><?= count($sold) ?> tickets sold · <?= h(MembershipBilling::dollars((int)array_sum(array_column($sold,'amount_cents')))) ?> USD</h5>
            <ul class="wf-ticket-list">
            <?php foreach ($sold as $sale): ?>
                <li><strong><?= h($sale['buyer']) ?> · <?= h($sale['ticket_type']) ?></strong>
                    <span><?= h(MembershipBilling::dollars((int)$sale['amount_cents'])) ?></span>
                    <p><?= h(ucfirst($sale['ticket_category']).' · '.$sale['stage'].' · '.eastern($sale['verified_at'])) ?></p>
                </li>
            <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
    <?php if (!empty($e['host_organization']) && $e['status']==='published'): $admissions=$club->experienceAdmissions($u,$eventId); ?>
    <section class="wf-ticket-card" aria-labelledby="wf-admissions-title">
        <h5 id="wf-admissions-title">Admission summary</h5>
        <dl class="wf-admissions-counts">
        <div><dt>Confirmed RSVPs</dt><dd><?= $admissions['rsvp'] ?></dd></div>
        <div><dt>Complimentary tickets</dt><dd><?= $admissions['courtesy'] ?></dd></div>
        <div><dt>Pending invitations</dt><dd><?= $admissions['invited'] ?></dd></div>
        <div><dt>Waitlisted</dt><dd><?= $admissions['waiting'] ?></dd></div>
        <div><dt>Checked in</dt><dd><?= $admissions['checked_in'] ?></dd></div>
        <div><dt>Places remaining</dt><dd><?= max(0,(int)$e['capacity']-$admissions['rsvp']-$admissions['courtesy']-$admissions['invited']) ?></dd></div>
        </dl>
        <p>Online ticket sales are not available for this experience.</p>
    </section>
    <?php endif; ?>
    <div class="wf-ticket-grid">
        <section class="wf-ticket-card" aria-labelledby="wf-ticket-types">
            <h5 id="wf-ticket-types">Ticket types</h5>
            <?php if ($typeNames): ?>
                <ul class="wf-ticket-list">
                <?php foreach ($ticketConfig['types'] as $type): ?>
                    <li><strong><?= h(ucfirst($type['category']).' · '.$type['name']) ?></strong><span><?= h(MembershipBilling::dollars((int)$type['price_cents'])) ?></span>
                        <?php if ($type['description'] !== ''): ?><p><?= h($type['description']) ?></p><?php endif; ?>
                    </li>
                <?php endforeach; ?>
                </ul>
            <?php else: ?><p>No custom ticket types yet.</p><?php endif; ?>
            <?php if ($canConfigureTickets): ?>
                <details><summary>Add ticket type</summary>
                <?php startForm('ticket-draft-configure', ['experience'=>$eventId, 'kind'=>'type']); ?>
                <div class="wf-ticket-fields">
                    <label>Ticket name <input name="name" required maxlength="120"></label>
                    <label>Category <select name="ticket_category"><option value="general">General</option><option value="sponsor">Sponsor</option></select></label>
                    <label>Price in USD <?= wfMoneyInput('price') ?></label>
                    <label class="wf-ticket-span">Description <textarea name="description" rows="2" maxlength="500"></textarea></label>
                </div>
                <?php button('Save ticket type'); ?>
                </details>
            <?php endif; ?>
        </section>
        <section class="wf-ticket-card" aria-labelledby="wf-ticket-stages">
            <h5 id="wf-ticket-stages">Sales stages</h5>
            <?php if ($stageNames): ?>
                <ul class="wf-ticket-list">
                <?php foreach ($ticketConfig['stages'] as $stage): ?>
                    <li><strong><?= h($stage['name']) ?></strong><span><?= (int)$stage['discount_percent'] ?>% off</span>
                        <p><?= h(eastern($stage['starts_at'])) ?> &ndash; <?= h(eastern($stage['ends_at'])) ?></p></li>
                <?php endforeach; ?>
                </ul>
            <?php else: ?><p>No sales stages yet.</p><?php endif; ?>
            <?php if ($canConfigureTickets): ?>
                <details><summary>Add sales stage</summary>
                <?php startForm('ticket-draft-configure', ['experience'=>$eventId, 'kind'=>'stage']); ?>
                <div class="wf-ticket-fields">
                    <label>Stage name <input name="name" required maxlength="120"></label>
                    <label>Discount percent <input name="discount" type="number" min="0" max="100" value="0" required></label>
                    <label>Starts (Eastern) <input name="starts" type="datetime-local" required></label>
                    <label>Ends (Eastern) <input name="ends" type="datetime-local" required></label>
                </div>
                <?php button('Save sales stage'); ?>
                </details>
            <?php endif; ?>
        </section>
    </div>
    <section class="wf-ticket-card" aria-labelledby="wf-ticket-inventory">
        <h5 id="wf-ticket-inventory">Inventory</h5>
        <?php if ($ticketConfig['inventory']): ?>
            <div class="wf-table-wrap wf-ticket-table" role="region" aria-label="Ticket inventory" tabindex="0">
                <table class="wf-user-table"><thead><tr>
                    <th scope="col">Ticket type</th><th scope="col">Stage</th><th scope="col">Allocated</th>
                </tr></thead><tbody>
                <?php foreach ($ticketConfig['inventory'] as $row): ?>
                    <tr><td><?= h($typeNames[$row['ticket_type_id']] ?? '') ?></td><td><?= h($stageNames[$row['stage_id']] ?? '') ?></td><td><?= (int)$row['quantity'] ?></td></tr>
                <?php endforeach; ?>
                </tbody></table>
            </div>
        <?php else: ?><p><?= $canConfigureTickets && (!$typeNames || !$stageNames) ? 'Add a ticket type and a sales stage to allocate places.' : 'No places have been allocated to custom tickets.' ?></p><?php endif; ?>
        <?php if ($canConfigureTickets && $typeNames && $stageNames): ?>
            <details><summary>Set allocation</summary>
            <?php startForm('ticket-draft-configure', ['experience'=>$eventId, 'kind'=>'inventory']); ?>
            <div class="wf-ticket-fields">
                <label>Ticket type <select name="ticket_type" required><option value="">Choose ticket</option><?php foreach ($typeNames as $id=>$name): ?><option value="<?= h($id) ?>"><?= h($name) ?></option><?php endforeach; ?></select></label>
                <label>Stage <select name="stage" required><option value="">Choose stage</option><?php foreach ($stageNames as $id=>$name): ?><option value="<?= h($id) ?>"><?= h($name) ?></option><?php endforeach; ?></select></label>
                <label>Allocated places <input name="quantity" type="number" min="0" max="100000" required></label>
            </div>
            <?php button('Save inventory'); ?>
            </details>
        <?php endif; ?>
        <?php if ($canConfigureTickets && !isset($e['host_organization']) && !$mobilePanel && !PlayReview::enabled()
            && array_sum(array_column($ticketConfig['inventory'],'quantity'))>0): ?>
            <p><?= (int)array_sum(array_column($ticketConfig['inventory'],'quantity')) ?> of <?= (int)$e['capacity'] ?> places allocated. Prices and quantities are fixed once published.</p>
            <?php startForm('publish-paid-experience',['experience'=>$eventId]); button('Publish & sell tickets'); ?>
        <?php endif; ?>
    </section>
</section>
