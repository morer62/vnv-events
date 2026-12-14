<?php $myCodes=$club->partners()->myCodes($u); ?>
<section><p class="kicker">The Waterfront Mom Club</p><h1>My Benefit Codes</h1>
<p>Find the private codes you’ve claimed from Preferred Partners.</p>
<p><a class="button wf-secondary" href="?view=partners">Browse Preferred Partners</a></p>
<?php if (!$myCodes): ?>
<article class="wf-block"><h2>No codes claimed yet</h2><p>Open a published offer in Preferred Partners to generate a code. It will appear here.</p></article>
<?php else: ?><div class="activity-grid">
<?php foreach ($myCodes as $code):
$used=$code['redeemed_at']!==null;
$valid=!$used && $code['partner_status']==='published' && trim($code['benefit'])!=='';
?><article class="wf-block">
<span class="wf-user-badge <?= $valid?'is-active':'is-pending' ?>"><?= $used?'Used':($valid?'Ready to use':'Unavailable') ?></span>
<h2><?= h($code['partner']) ?></h2>
<?php if ($valid): ?><p><?= h($code['benefit']) ?></p><p class="wf-benefit-code"><span>Your private code</span><strong><?= h($code['code']) ?></strong></p>
<p>Show this code to redeem the offer. It can be used once.</p>
<?php else: ?><p><code><?= h($code['code']) ?></code></p>
<p><?= $used ? 'Used on '.h(eastern($code['redeemed_at'])) : 'This offer is no longer available.' ?></p><?php endif; ?>
</article><?php endforeach; ?>
</div><?php endif; ?></section>
