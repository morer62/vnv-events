<?php declare(strict_types=1);
$draftValue=static fn(string $key,string $saved=''): string=>isset($draftInput) && array_key_exists($key,$draftInput)
    ? inputText($draftInput,$key) : $saved;
?>
<div class="wf-invite-fields">
    <?php field('Title','title','text','',$draftValue('title',$draftExperience['title'] ?? '')); ?>
    <label>Category <select name="category" required>
        <?php foreach (Club::CATEGORIES as $key=>$name): ?><option value="<?= h($key) ?>"<?= $draftValue('category',$draftExperience['category'] ?? '')===$key?' selected':'' ?>><?= h($name) ?></option><?php endforeach; ?>
    </select></label>
    <?php field('Location','location','text','',$draftValue('location',$draftExperience['location'] ?? ''));
    field('Capacity','capacity','number','',$draftValue('capacity',(string)($draftExperience['capacity'] ?? ''))); ?>
</div>
<label>Description <textarea name="description" required maxlength="3000" rows="4"><?= h($draftValue('description',$draftExperience['description'] ?? '')) ?></textarea></label>
<div class="wf-invite-fields">
    <?php foreach (['starts'=>'Start (Eastern)','ends'=>'End (Eastern)','deadline'=>'Registration deadline (Eastern)'] as $key=>$label):
        $dbKey = $key==='deadline' ? 'deadline' : $key.'_at';
        field($label,$key,'datetime-local','',$draftValue($key,isset($draftExperience[$dbKey])?easternInput($draftExperience[$dbKey]):''));
    endforeach; ?>
</div>
