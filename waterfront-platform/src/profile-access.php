<?php declare(strict_types=1); ?>
  <?php if ($term || !$onboarding || in_array($u['status'],['active','expired'],true)): ?>
  <div class="wf-profile-access">
    <?php if (!$onboarding): ?><h2 id="wf-access-title">Club access</h2><?php endif; ?>
    <?php if (!empty($term['complimentary'])): ?><p class="wf-profile-status">Complimentary</p><?php endif; ?>
    <?php if ($term): ?><dl class="wf-profile-facts">
      <?php if ($term['state']==='scheduled'): ?><div><dt>Starts</dt><dd><?= h(profileDate($term['starts_at'])) ?></dd></div><?php endif; ?>
      <div><dt><?= $term['state']==='expired' ? 'Ended' : 'Valid through' ?></dt><dd><?= h(profileDate($term['ends_at']-1)) ?></dd></div>
      <?php if (!$mobilePanel && $term['state']==='active' && ($latestRenewal['state'] ?? '')==='fulfilled' && ($nextExpiry=$club->memberAccess()->nextExpiry($u['id'],$term['ends_at']))): ?>
        <div><dt>Next term valid through</dt><dd><?= h(profileDate($nextExpiry-1)) ?></dd></div>
      <?php endif; ?>
    </dl><?php elseif ($u['status']==='pending'): ?><p>Club access starts after the Waterfront team activates your membership.</p><?php endif; ?>
    <details class="wf-profile-editor">
      <summary>Access &amp; referrals</summary>
    <?php if ($region=$home['member_region']): ?><dl class="wf-profile-facts">
      <div><dt>County</dt><dd><?= h($region['county'] ?: 'Not assigned yet') ?></dd></div>
      <?php if ($region['referral_code']): ?><div><dt>Your referral code</dt><dd><code><?= h($region['referral_code']) ?></code></dd></div>
      <div><dt>Verified referrals</dt><dd><?= h($region['referrals']) ?></dd></div><?php endif; ?>
    </dl><?php endif; ?>
    </details>
  </div>
  <?php endif; ?>
