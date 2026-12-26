<?php
declare(strict_types=1);
$sponsorFilters=['all'=>'All','pending'=>'Awaiting review','approved'=>'Approved','declined'=>'Declined','draft'=>'Draft','incomplete'=>'Profile incomplete'];
$sponsorFilter=inputText($_GET,'tab');
if (!isset($sponsorFilters[$sponsorFilter])) $sponsorFilter='all';
$sponsorSearch=mb_substr(trim(inputText($_GET,'q')),0,120);
$personId=inputText($_GET,'person');
$legacy=inputText($_GET,'directory')==='unlinked';
$sponsorUrl=static fn(array $params=[])=>'?'.http_build_query(['view'=>'operations','section'=>'sponsors']+$params);
$directoryUrl=$sponsorUrl(['tab'=>$sponsorFilter,'q'=>$sponsorSearch]);
?>
<nav class="wf-user-tabs" aria-label="Sponsor and partner management">
    <a href="?view=operations&amp;section=membership">Membership requests</a>
    <a href="<?= h($directoryUrl) ?>"<?= !$legacy?' aria-current="page"':'' ?>>Sponsor directory</a>
    <a href="?view=operations&amp;section=partner-categories">Listing categories</a>
</nav>
<?php if ($legacy): ?>
<h2>Unlinked listings</h2>
<p>Link an existing listing to a sponsor account. These records are preserved.</p>
<?php $listing=$club->partners()->adminListing($u,inputText($_GET,'listing'));
if ($listing && !$listing['account_id']): ?>
    <section class="wf-block wf-partner-editor" id="partner-editor"><h3><?= h($listing['name']) ?></h3>
    <?php partnerForm($listing,$club->partners()->selectableAccounts($u,$listing['id']),''); ?></section>
<?php endif; ?>
<div class="wf-table-wrap" role="region" aria-label="Unlinked partner listings" tabindex="0"><table class="wf-user-table">
<thead><tr><th scope="col">Listing</th><th scope="col">Category</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead><tbody>
<?php $unlinked=$club->partners()->unlinkedListings($u); foreach ($unlinked as $listing): ?>
<tr><td><?= h($listing['name']) ?></td><td><?= h(Partners::CATEGORIES[$listing['category_slug']][0] ?? '') ?></td><td><?= h(ucfirst($listing['status'])) ?></td>
<td><a class="wf-row-action" href="<?= h($sponsorUrl(['directory'=>'unlinked','listing'=>$listing['id']]).'#partner-editor') ?>">Edit listing</a></td></tr>
<?php endforeach; if (!$unlinked): ?><tr><td colspan="4">No unlinked partner listings.</td></tr><?php endif; ?>
</tbody></table></div>
<?php elseif ($personId!==''):
$sponsor=$club->sponsors()->workspace($u,person:$personId)[0] ?? null;
if (!$sponsor): ?><p role="status">Sponsor account not found.</p><?php else:
$listing=$sponsor['listing_id']?$club->partners()->adminListing($u,$sponsor['listing_id']):null;
$openListing=inputText($_GET,'listing_editor')==='1' || inputText($_POST,'action')==='partner-save';
?>
<section class="wf-block wf-list-detail" id="sponsor-details">
    <a href="<?= h($directoryUrl) ?>">Back to sponsor directory</a>
    <h2><?= h($sponsor['organization']) ?></h2>
    <p><a href="<?= h(MemberProfiles::url($personId)) ?>">View profile</a></p>
    <details class="wf-partner-editor" id="partner-editor"<?= $openListing?' open':'' ?>>
        <summary><?= $listing?'Edit member-facing listing':'Add member-facing listing' ?></summary>
        <?php if ($sponsor['status']!=='suspended' || $listing): ?>
            <p>Manage how this sponsor appears under Preferred Partners for members.</p>
            <?php partnerForm($listing,[$sponsor],$personId,true); ?>
        <?php else: ?><p>Restore this account before adding a listing.</p><?php endif; ?>
    </details>
</section>
<?php endif; else: ?>
<p>Review sponsor profiles and manage their member-facing listings in the same place.</p>
<nav class="wf-user-tabs" aria-label="Sponsor profile status"><?php foreach ($sponsorFilters as $key=>$label): ?>
    <a href="<?= h($sponsorUrl(['tab'=>$key,'q'=>$sponsorSearch])) ?>"<?= $key===$sponsorFilter?' aria-current="page"':'' ?>><?= h($label) ?></a>
<?php endforeach; ?></nav>
<form method="get" class="wf-user-search">
    <input type="hidden" name="view" value="operations"><input type="hidden" name="section" value="sponsors"><input type="hidden" name="tab" value="<?= h($sponsorFilter) ?>">
    <label for="wf-sponsor-search">Search by organization, name or email</label><div><input id="wf-sponsor-search" name="q" type="search" maxlength="120" value="<?= h($sponsorSearch) ?>"><button>Find profiles</button></div>
</form>
<div class="wf-table-wrap" role="region" aria-label="Sponsor profile list" tabindex="0"><table class="wf-user-table">
<thead><tr><th scope="col">Organization</th><th scope="col">Contact</th><th scope="col">Profile review</th><th scope="col">Member listing</th><th scope="col">Actions</th></tr></thead><tbody>
<?php $sponsorQueue=$club->sponsors()->workspace($u,$sponsorFilter,$sponsorSearch); foreach ($sponsorQueue as $item): ?>
<tr><td><strong><?= h($item['organization']) ?></strong></td><td><?= h($item['name']) ?><br><small><?= h($item['email']) ?></small></td>
<td><?= h($sponsorFilters[$item['state']] ?? '') ?><?= $item['status']==='suspended'?' · Account suspended':'' ?></td>
<td><?= h($item['listing_status']?ucfirst($item['listing_status']):'No listing') ?></td>
<td><a class="wf-row-action" href="<?= h(MemberProfiles::url($item['user_id'])) ?>">View profile</a></td></tr>
<?php endforeach; if (!$sponsorQueue): ?><tr><td colspan="5">No matching sponsor profiles.</td></tr><?php endif; ?>
</tbody></table></div>
<p><a href="?view=operations&amp;section=users&amp;tab=members&amp;program=sponsor#invite-member">Invite a sponsor in Users</a>
<?php if ($club->partners()->unlinkedListings($u)): ?> · <a href="<?= h($sponsorUrl(['directory'=>'unlinked'])) ?>">Review unlinked listings</a><?php endif; ?></p>
<?php endif; ?>
