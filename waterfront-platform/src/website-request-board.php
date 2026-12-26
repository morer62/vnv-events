<?php
declare(strict_types=1);

$queueLink = static fn (string $tab, int $page = 1): string => '?view=home&requests=' . rawurlencode($tab)
    . ($page > 1 ? '&request_page=' . $page : '') . '#website-requests';
?>
<section class="wf-block wf-request-board" id="website-requests" aria-labelledby="website-requests-title">
    <h2 id="website-requests-title">Website requests</h2>
    <p>Review website inquiries here. Open a linked application to see the full profile and manage approval.</p>
    <?php if ($websiteRequests === null): ?>
        <p role="status">Website requests are temporarily unavailable. Your other club tools are still available.</p>
    <?php else: ?>
        <nav class="wf-request-tabs" aria-label="Website request status">
            <?php foreach (WebsiteRequests::TABS as $state => $label): ?>
                <a href="<?= h($queueLink($state)) ?>" <?= $websiteRequests['tab'] === $state ? 'aria-current="page"' : '' ?>>
                    <?= h($label) ?> <span><?= h($websiteRequests['counts'][$state]) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <?php if (!$websiteRequests['items']): ?><p>No requests in this view.</p><?php endif; ?>
        <ul class="wf-request-list">
            <?php foreach ($websiteRequests['items'] as $request):
                $interests = json_decode($request['interests'], true) ?: [];
                $proposal = WebsiteRequests::partnerProposal($interests);
                $type=isset(MembershipBilling::PROGRAMS[$request['program'] ?? ''])?$request['program']:($proposal?'sponsor':'member');
                $accountId=$request['account_id'];
                $accountStatus=$request['account_status'];
                $state=$request['application_state'];
                $stage=match(true) {
                    !$accountId=>'Website inquiry only',
                    $accountStatus==='suspended'=>'Suspended account',
                    $accountStatus==='active'=>'Active membership',
                    $accountStatus==='expired'=>'Expired membership',
                    $state==='declined'=>'Declined',
                    $request['payment_verified']!==null=>'Payment verified · Awaiting activation',
                    $request['offer_state']==='direct'=>$websiteRequests['checkout_open']?'Approved · Awaiting payment':'Approved · Checkout closed',
                    $state==='offer_pending'=>'Approved · Agreement pending',
                    $request['published_at']!==null=>$websiteRequests['sponsor_rate_set']?'Published · Awaiting authorization':'Published · Set sponsor rate',
                    $state==='requested'=>'Application in review',
                    default=>'Registered · Application incomplete',
                };
                $queue=($accountStatus==='pending' && !in_array($state,['declined','fulfilled'],true))?'applications':'history';
                $profileUrl=$accountStatus==='suspended' ? '?view=operations&section=users&tab=members&person='.$accountId.'#account-details'
                    : '?view=operations&section=membership&queue='.$queue.'&person='.$accountId.'#membership-dossier';
                if ($proposal) $interests = [];
                $interestLabels = array_map(static fn ($key) => WebsiteRequests::INTERESTS[$key][0],
                    array_filter($interests, static fn ($key) => is_string($key) && isset(WebsiteRequests::INTERESTS[$key])));
                $labels = ['review'=>'Mark reviewed', 'archive'=>'Archive', 'restore'=>'Restore to follow-up'];
                $actions = match ($request['status']) {
                    'new'=>['review','archive'], 'reviewed'=>['archive'], default=>['restore'],
                };
            ?>
                <li class="wf-request-row">
                    <div><span class="wf-request-role is-<?= h($type) ?>"><?= h(MembershipBilling::PROGRAMS[$type]) ?></span><strong><?= h($proposal['organization'] ?? $request['name']) ?></strong><?php if ($proposal): ?><br><?= h($request['name']) ?><?php endif; ?></div>
                    <div><small>Membership</small><?= h($stage) ?></div>
                    <div><small><?= h($request['city'] . ' · ' . $request['county']) ?></small><?= h(ExperienceCalendar::localDate($request['received_at'])) ?></div>
                    <div class="wf-request-actions">
                        <?php if ($accountId): ?><a class="button" href="<?= h($profileUrl) ?>">View profile</a><?php endif; ?>
                        <button type="button" class="<?= $accountId?'wf-secondary':'button' ?>" data-wf-request-open="request-<?= h($request['id']) ?>">View details</button>
                    </div>
                    <dialog id="request-<?= h($request['id']) ?>" class="wf-request-details" aria-labelledby="title-<?= h($request['id']) ?>">
                        <header>
                            <div><p class="kicker">Waterfront website · <?= $proposal ? 'Partner proposal' : 'Express interest' ?></p><h3 id="title-<?= h($request['id']) ?>"><?= h($proposal['organization'] ?? $request['name']) ?></h3></div>
                            <button class="wf-secondary" type="button" data-wf-request-close aria-label="Close request details">×</button>
                        </header>
                        <dl>
                            <?php if ($proposal): ?><div><dt>Contact</dt><dd><?= h($request['name']) ?></dd></div><?php endif; ?>
                            <div><dt>Email</dt><dd><a href="mailto:<?= h($request['email']) ?>"><?= h($request['email']) ?></a></dd></div>
                            <div><dt>Phone</dt><dd><?php if ($request['phone']): ?><a href="tel:+<?= h(preg_replace('/\D+/', '', $request['phone'])) ?>"><?= h($request['phone']) ?></a><?php else: ?>Not provided<?php endif; ?></dd></div>
                            <div><dt>Location</dt><dd><?= h($request['city'] . ' · ' . $request['county'] . ' County') ?></dd></div>
                            <div><dt>Received · Miami time</dt><dd><?= h(ExperienceCalendar::localDate($request['received_at'])) ?></dd></div>
                            <div><dt>Membership</dt><dd><?= h($stage) ?></dd></div>
                            <?php if ($request['status']==='reviewed'): ?>
                            <div><dt>Pending follow-up</dt><dd>Last updated<?= $request['reviewer_name']?' by '.h($request['reviewer_name']):'' ?> · <?= h(ExperienceCalendar::localDate($request['updated_at'])) ?>. Reviewed and restored inquiries stay here until archived.</dd></div>
                            <?php endif; ?>
                            <?php if ($proposal): ?>
                            <div><dt>Categories</dt><dd><?= h(implode(' · ', array_map(static fn($category) => WebsiteRequests::PARTNER_INTERESTS[$category] ?? '', $proposal['categories']))) ?></dd></div>
                            <div><dt>Admission</dt><dd><?= h(WebsiteRequests::PARTNER_FORMATS[$proposal['format']] ?? 'Not provided') ?></dd></div>
                            <div><dt>Proposed experience</dt><dd><?= nl2br(h($proposal['proposal'])) ?></dd></div>
                            <div><dt>Monthly commitment</dt><dd>Confirmed, including preferred pricing for paid member experiences.</dd></div>
                            <?php else: ?><div><dt>Interests</dt><dd><?= h($interestLabels ? implode(' · ', $interestLabels) : 'None selected') ?></dd></div><?php endif; ?>
                        </dl>
                        <div class="wf-actions">
                            <?php if ($accountId): ?><a class="button" href="<?= h($profileUrl) ?>">View <?= h(MembershipBilling::PROGRAMS[$request['program'] ?? ''] ?? 'account') ?> profile</a>
                            <?php else: ?><p>No verified account matches this email yet.</p><?php endif; ?>
                            <?php foreach ($actions as $action) {
                                startForm('website-interest-transition', ['request'=>$request['id'], 'transition'=>$action]);
                                button($labels[$action]);
                            } ?>
                        </div>
                    </dialog>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if ($websiteRequests['pages'] > 1): ?>
            <nav class="wf-request-tabs" aria-label="Website request pages">
                <?php if ($websiteRequests['page'] > 1): ?><a href="<?= h($queueLink($websiteRequests['tab'], $websiteRequests['page']-1)) ?>">← Previous</a><?php endif; ?>
                <span>Page <?= h($websiteRequests['page']) ?> of <?= h($websiteRequests['pages']) ?></span>
                <?php if ($websiteRequests['page'] < $websiteRequests['pages']): ?><a href="<?= h($queueLink($websiteRequests['tab'], $websiteRequests['page']+1)) ?>">Next →</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
