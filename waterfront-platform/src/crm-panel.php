<?php
declare(strict_types=1);

$crm=$club->crm();
$options=$crm->options($u);
$group=inputText($_GET,'group');
$group=isset(Crm::GROUPS[$group])?$group:'';
$leadId=inputText($_GET,'lead');
$lead=in_array($section,['crm-lead','crm-history'],true) && $leadId!=='' ? $crm->lead($u,$leadId) : null;
if ($lead) $group=Crm::group($lead['profile']);
$url=static fn(string $section, array $params=[]): string => '?'.http_build_query(['view'=>'operations','section'=>$section]+$params);
$current=static fn(bool $yes): string => $yes?' aria-current="page"':'';
$filterCategories=static fn(string $group): array => array_filter($options['category'],static fn(array $item): bool => $group==='' || Crm::group($item['profile'])===$group);
$typeLabels=['category'=>'Subcategories','stage'=>'Stages','status'=>'Statuses'];
?>
<nav class="wf-partner-nav" aria-label="CRM navigation">
    <a href="<?= h($url('crm',['group'=>$group])) ?>"<?= $current(in_array($section,['crm','crm-history'],true)) ?>>Leads</a>
    <a href="<?= h($url('crm-lead',['group'=>$group ?: 'partners'])) ?>"<?= $current($section==='crm-lead'&&!$lead) ?>>Add New Lead</a>
    <a href="<?= h($url('crm-settings',['type'=>'category'])) ?>"<?= $current($section==='crm-settings') ?>>CRM Settings</a>
</nav>
<?php if ($section==='crm'):
    $filters=['group'=>$group];
    foreach (['search','category','stage','status','archived'] as $key) $filters[$key]=inputText($_GET,$key);
    if ($group!=='' && $filters['category']!=='' && !in_array($filters['category'],array_column($filterCategories($group),'id'),true)) $filters['category']='';
    $leads=$crm->leads($u,$filters);
    $archived=$filters['archived']==='1';
    $leadFilterCount=count(array_filter(array_intersect_key($filters,array_flip(['search','category','stage','status'])), static fn($value)=>$value!==''));
?>
<p>Track private outreach. CRM status is separate from an account’s actual membership or payment status.</p>
<nav class="wf-crm-group-nav" aria-label="Lead groups">
    <?php foreach (Crm::GROUPS as $key=>$label): ?><a href="<?= h($url('crm',['group'=>$key,'archived'=>$archived?'1':'0'])) ?>"<?= $current($group===$key) ?>><?= h($label) ?></a><?php endforeach; ?>
    <a href="<?= h($url('crm',['archived'=>$archived?'1':'0'])) ?>"<?= $current($group==='') ?>>All leads</a>
</nav>
<nav class="wf-partner-nav" aria-label="Lead archive">
    <a href="<?= h($url('crm',array_replace($filters,['archived'=>'0']))) ?>"<?= $current(!$archived) ?>>Active leads</a>
    <a href="<?= h($url('crm',array_replace($filters,['archived'=>'1']))) ?>"<?= $current($archived) ?>>Archived leads</a>
</nav>
<details class="wf-list-filters">
<summary><span><?= panelIcon('settings') ?> Search &amp; filters</span><?php if ($leadFilterCount): ?><small><?= $leadFilterCount ?> active</small><?php endif; ?></summary>
<form method="get" class="wf-crm-filter">
    <input type="hidden" name="view" value="operations"><input type="hidden" name="section" value="crm">
    <input type="hidden" name="group" value="<?= h($group) ?>"><input type="hidden" name="archived" value="<?= $archived?'1':'0' ?>">
    <label>Search leads <input name="search" maxlength="120" value="<?= h($filters['search']) ?>" placeholder="Name, business, email or phone"></label>
    <?php foreach (['category'=>'Subcategory','stage'=>'Stage','status'=>'Status'] as $type=>$label): ?>
        <label><span id="crm-filter-<?= h($type) ?>"><?= h($label) ?></span><select name="<?= h($type) ?>" aria-labelledby="crm-filter-<?= h($type) ?>"><option value="">All <?= h(strtolower($typeLabels[$type])) ?></option>
        <?php foreach ($type==='category'?$filterCategories($group):$options[$type] as $option): ?>
            <option value="<?= h($option['id']) ?>"<?= $filters[$type]===$option['id']?' selected':'' ?>><?= h($option['name']) ?></option>
        <?php endforeach; ?></select></label>
    <?php endforeach; ?>
    <div class="wf-filter-actions"><button>Filter leads</button><?php if ($leadFilterCount): ?><a class="wf-row-action" href="<?= h($url('crm',['group'=>$group,'archived'=>$archived?'1':'0'])) ?>">Clear filters</a><?php endif; ?></div>
</form>
</details>
<div class="wf-table-wrap wf-focus-table" role="region" aria-label="CRM leads" tabindex="0">
    <table class="wf-user-table wf-list-wide">
        <thead><tr><th scope="col">Lead</th><th scope="col">Contact</th><th scope="col">Subcategory</th><th scope="col">Stage</th><th scope="col">Outreach status</th><th scope="col">Follow-up</th><th scope="col">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($leads as $row): ?>
            <tr><td><strong><?= h($row['name']) ?></strong><?php if (!empty($row['fields']['organization'])): ?><br><?= h($row['fields']['organization']) ?><?php endif; ?></td>
            <td><?php if ($row['email']!==''): ?><a href="mailto:<?= h($row['email']) ?>"><?= h($row['email']) ?></a><br><?php endif; ?>
                <?= h($row['phone'] ?: ($row['fields']['direct_contact'] ?? $row['fields']['consented_contact'] ?? ($row['email']===''?'—':''))) ?></td>
            <td><?= h($row['category_name']) ?><?php if (!$row['profile']): ?><br><small>Unclassified</small><?php endif; ?></td>
            <td><?= h($row['stage_name']) ?></td><td><span class="wf-user-badge<?= $row['status_name']==='Interested'?' is-active':'' ?>"><?= h($row['status_name']) ?></span></td>
            <td><?= h($row['fields']['follow_up'] ?? '—') ?></td>
            <td><div class="wf-row-actions"><a class="wf-row-action" href="<?= h($url('crm-lead',['lead'=>$row['id']])) ?>">Edit</a><a class="wf-row-action" href="<?= h($url('crm-history',['lead'=>$row['id']])) ?>">History</a></div></td></tr>
        <?php endforeach; if (!$leads): ?><tr><td colspan="7">No leads match these filters.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php elseif ($section==='crm-settings'):
    $type=inputText($_GET,'type');
    if (!isset($typeLabels[$type])) $type='category';
    $edit=inputText($_GET,'edit');
    $option=null;
    foreach ($options[$type] as $row) if ($row['id']===$edit) $option=$row;
?>
<nav class="wf-partner-nav" aria-label="CRM setup">
    <?php foreach ($typeLabels as $key=>$label): ?><a href="<?= h($url('crm-settings',['type'=>$key])) ?>"<?= $current($type===$key) ?>><?= h($label) ?></a><?php endforeach; ?>
</nav>
<div class="wf-table-wrap" role="region" aria-label="<?= h($typeLabels[$type]) ?>" tabindex="0">
<table class="wf-partner-table"><thead><tr><th scope="col">Name</th><?php if ($type==='category'): ?><th scope="col">Group</th><th scope="col">Form</th><?php elseif ($type==='stage'): ?><th scope="col">Order</th><?php endif; ?><th scope="col">Action</th></tr></thead>
<tbody><?php foreach ($options[$type] as $row): ?><tr><td><?= h($row['name']) ?></td>
    <?php if ($type==='category'): ?><td><?= h(Crm::GROUPS[Crm::group($row['profile'])] ?? 'Unclassified') ?></td><td><?= h(Crm::PROFILES[$row['profile']] ?? 'Legacy') ?></td>
    <?php elseif ($type==='stage'): ?><td><?= h($row['sort_order']) ?></td><?php endif; ?>
    <td><a href="<?= h($url('crm-settings',['type'=>$type,'edit'=>$row['id']])) ?>#crm-option-editor">Edit</a></td></tr>
<?php endforeach; if (!$options[$type]): ?><tr><td colspan="<?= $type==='category'?4:($type==='stage'?3:2) ?>">No <?= h(strtolower($typeLabels[$type])) ?> yet.</td></tr><?php endif; ?></tbody></table>
</div>
<section class="wf-block wf-partner-editor" id="crm-option-editor">
    <h2><?= $option?'Edit':'Add' ?> <?= h($type==='category'?'subcategory':$type) ?></h2>
    <?php startForm('crm-option-save',['type'=>$type,'id'=>$option['id'] ?? '']); ?>
    <label>Name <input name="name" required maxlength="120" value="<?= h($option['name'] ?? '') ?>"></label>
    <?php if ($type==='category'): ?>
        <label>Group and contact form <select name="profile" required><option value="">Choose a form</option>
        <?php foreach (Crm::PROFILES as $key=>$label): ?><option value="<?= h($key) ?>"<?= ($option['profile'] ?? '')===$key?' selected':'' ?>><?= h(Crm::GROUPS[Crm::group($key)].' / '.$label) ?></option><?php endforeach; ?>
        </select></label>
    <?php elseif ($type==='stage'): ?><label>Pipeline order <input type="number" name="sort_order" min="0" max="9999" value="<?= h($option['sort_order'] ?? 0) ?>"></label><?php endif; ?>
    <?php button($option?'Save changes':'Add '.($type==='category'?'subcategory':$type)); ?>
</section>
<?php elseif ($section==='crm-lead'):
    $formPost=(($_POST['action'] ?? '')==='crm-lead-save');
    $saved=static fn(string $key,string $default=''): string => $formPost && is_string($_POST[$key] ?? null)?$_POST[$key]:(string)($lead[$key] ?? $default);
    $owners=$crm->owners($u);
    $formGroups = $lead ? '' : ($group ?: 'partners');
    $subcategories=$filterCategories($formGroups);
    $selectedCategory=$saved('category',(string)($lead['category_id'] ?? ''));
?>
<?php if (!$lead): ?><nav class="wf-crm-group-nav" aria-label="New lead group">
    <?php foreach (Crm::GROUPS as $key=>$label): ?><a href="<?= h($url('crm-lead',['group'=>$key])) ?>"<?= $current($formGroups===$key) ?>><?= h($label) ?></a><?php endforeach; ?>
</nav><?php endif; ?>
<?php if (!$subcategories || !$options['stage'] || !$options['status']): ?><p>Set up a subcategory, stage and status before adding a lead. <a href="<?= h($url('crm-settings')) ?>">Open CRM Settings</a>.</p><?php endif; ?>
<section class="wf-block wf-crm-editor">
    <h2><?= $lead?'Edit lead':'New lead: '.h(Crm::GROUPS[$formGroups]) ?></h2>
    <?php startForm('crm-lead-save',$lead?['lead'=>$lead['id']]:[]); ?>
    <label><span id="crm-subcategory">Subcategory</span><select name="category" aria-labelledby="crm-subcategory" data-wf-crm-category required><option value="">Choose a subcategory</option>
        <?php foreach ($subcategories as $opt): ?><option value="<?= h($opt['id']) ?>" data-profile="<?= h($opt['profile']) ?>"<?= $selectedCategory===$opt['id']?' selected':'' ?>><?= h($opt['name']) ?></option><?php endforeach; ?>
    </select></label>
    <label>Name <input name="name" required maxlength="140" value="<?= h($saved('name')) ?>"></label>
    <label>Email <input name="email" type="email" maxlength="190" value="<?= h($saved('email')) ?>"></label>
    <label>Phone <input name="phone" type="tel" maxlength="40" value="<?= h($saved('phone')) ?>"></label>
    <?php foreach (Crm::PROFILES as $profile=>$label):
        if (!$lead && Crm::group($profile)!==$formGroups) continue;
        $fieldValue=static function(string $key) use ($lead,$profile,$formPost): string {
            $value=$formPost?($_POST['profile_fields'][$profile][$key] ?? null):null;
            return is_string($value)?$value:(string)($lead['fields'][$key] ?? '');
        }; ?>
        <fieldset class="wf-crm-wide wf-crm-fields" data-wf-crm-profile="<?= h($profile) ?>"><legend><?= h($label) ?> details</legend>
            <?php foreach (Crm::fields($profile) as $key=>$spec): [$fieldLabel,$kind,$limit]=$spec; $fieldName='profile_fields['.$profile.']['.$key.']'; $value=$fieldValue($key); ?>
                <label<?= $kind==='textarea'?' class="wf-crm-wide"':'' ?>><span id="crm-field-<?= h($profile.'-'.$key) ?>"><?= h($fieldLabel) ?></span>
                <?php if ($kind==='textarea'): ?><textarea name="<?= h($fieldName) ?>" maxlength="<?= h($limit) ?>"><?= h($value) ?></textarea>
                <?php elseif ($kind==='select'): ?><select name="<?= h($fieldName) ?>" aria-labelledby="crm-field-<?= h($profile.'-'.$key) ?>"><option value="">Not recorded</option>
                    <?php foreach ($spec[3] as $choice): ?><option<?= $value===$choice?' selected':'' ?>><?= h($choice) ?></option><?php endforeach; ?>
                </select><?php else: ?><input name="<?= h($fieldName) ?>" type="<?= h($kind) ?>" value="<?= h($value) ?>" maxlength="<?= h($limit) ?>"<?= $kind==='number'?' min="1" max="10"':'' ?>>
                <?php endif; ?></label>
            <?php endforeach; ?>
            <?php if ($profile==='member'): $owner=$fieldValue('owner_id'); ?>
            <label><span id="crm-member-owner">Owner</span><select name="profile_fields[member][owner_id]" aria-labelledby="crm-member-owner"><option value="">Unassigned</option>
                <?php if ($owner!=='' && !isset($owners[$owner])): ?><option value="<?= h($owner) ?>" selected>Previous owner</option><?php endif; ?>
                <?php foreach ($owners as $id=>$name): ?><option value="<?= h($id) ?>"<?= $owner===$id?' selected':'' ?>><?= h($name) ?></option><?php endforeach; ?>
            </select></label>
            <?php endif; ?>
        </fieldset>
    <?php endforeach; ?>
    <?php foreach (['stage'=>'Stage','status'=>'Outreach status'] as $key=>$label): ?>
        <label><span id="crm-form-<?= h($key) ?>"><?= h($label) ?></span><select name="<?= h($key) ?>" required aria-labelledby="crm-form-<?= h($key) ?>">
        <?php foreach ($options[$key] as $opt):
            $default = $key==='status' && $opt['name']==='To Be Contacted' && !$lead && !$formPost; ?>
            <option value="<?= h($opt['id']) ?>"<?= $saved($key,(string)($lead[$key.'_id'] ?? ''))===$opt['id'] || $default?' selected':'' ?>><?= h($opt['name']) ?></option>
        <?php endforeach; ?></select></label>
    <?php endforeach; ?>
    <details class="wf-crm-wide"><summary>Additional contact details</summary>
        <label>Address <input name="address" maxlength="300" data-wf-address autocomplete="off" value="<?= h($saved('address')) ?>"></label>
        <label>Language <select name="language"><?php foreach (['english','spanish','portuguese','french','other'] as $language): ?><option value="<?= h($language) ?>"<?= $saved('language','english')===$language?' selected':'' ?>><?= h(ucfirst($language)) ?></option><?php endforeach; ?></select></label>
    </details>
    <label class="wf-crm-wide">Notes <textarea name="comments" maxlength="1000"><?= h($saved('comments')) ?></textarea></label>
    <label class="wf-crm-wide">Change note for history <textarea name="change_note" maxlength="1000" placeholder="Why did the stage or status change?"><?= h($saved('change_note')) ?></textarea></label>
    <?php button($lead?'Save lead':'Create lead'); ?>
</section>
<?php if ($lead): ?>
<div class="wf-crm-actions"><a href="<?= h($url('crm-history',['lead'=>$lead['id']])) ?>">View status history</a>
    <?php startForm('crm-lead-archive',['lead'=>$lead['id'],'archived'=>$lead['archived']?'0':'1','group'=>$group]); button($lead['archived']?'Restore lead':'Archive lead'); ?>
</div><?php endif; ?>
<?php elseif ($lead):
    $history=$crm->history($u,$lead['id']);
?>
<p><strong><?= h($lead['name']) ?></strong> · <a href="<?= h($url('crm-lead',['lead'=>$lead['id']])) ?>">Edit lead</a></p>
<div class="wf-table-wrap" role="region" aria-label="Lead status history" tabindex="0"><table class="wf-user-table">
    <thead><tr><th scope="col">When</th><th scope="col">Stage</th><th scope="col">Status</th><th scope="col">Note</th><th scope="col">By</th></tr></thead>
    <tbody><?php foreach ($history as $change): ?><tr><td><?= h(eastern($change['created_at'])) ?></td>
        <td><?= h($change['old_stage'] ?: '—') ?> → <?= h($change['new_stage']) ?></td>
        <td><?= h($change['old_status'] ?: '—') ?> → <?= h($change['new_status']) ?></td>
        <td><?= h($change['note']) ?></td><td><?= h($change['actor_name']) ?></td></tr><?php endforeach; ?></tbody>
</table></div>
<?php endif; ?>
