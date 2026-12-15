<?php declare(strict_types=1); ?>
<div class="wf-invite-fields">
    <?php field('Title','title','text','',$draftExperience['title'] ?? ''); ?>
    <label>Category <select name="category" required>
        <?php foreach (Club::CATEGORIES as $key=>$name): ?><option value="<?= h($key) ?>"<?= ($draftExperience['category'] ?? '')===$key?' selected':'' ?>><?= h($name) ?></option><?php endforeach; ?>
    </select></label>
    <?php field('Location','location','text','',$draftExperience['location'] ?? '');
    field('Capacity','capacity','number','',(string)($draftExperience['capacity'] ?? '')); ?>
</div>
<label>Description <textarea name="description" required maxlength="3000" rows="4"><?= h($draftExperience['description'] ?? '') ?></textarea></label>
<div class="wf-invite-fields">
    <?php foreach (['starts'=>'Start (Eastern)','ends'=>'End (Eastern)','deadline'=>'Registration deadline (Eastern)'] as $key=>$label):
        $dbKey = $key==='deadline' ? 'deadline' : $key.'_at';
        field($label,$key,'datetime-local','',isset($draftExperience[$dbKey])?easternInput($draftExperience[$dbKey]):'');
    endforeach; ?>
</div>
