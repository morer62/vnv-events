<?php declare(strict_types=1);
$draftValue=static fn(string $key,string $saved=''): string=>isset($draftInput) && array_key_exists($key,$draftInput)
    ? inputText($draftInput,$key) : $saved;
?>
<div class="wf-experience-editor">
<div class="wf-invite-fields">
    <?php field('Title','title','text','',$draftValue('title',$draftExperience['title'] ?? '')); ?>
    <label>Category <select name="category" required>
        <?php foreach (Club::CATEGORIES as $key=>$name): ?><option value="<?= h($key) ?>"<?= $draftValue('category',$draftExperience['category'] ?? '')===$key?' selected':'' ?>><?= h($name) ?></option><?php endforeach; ?>
    </select></label>
    <?php field('Venue name','location','text','',$draftValue('location',$draftExperience['location'] ?? ''));
    field('Capacity','capacity','number','',$draftValue('capacity',(string)($draftExperience['capacity'] ?? ''))); ?>
</div>
<?php require __DIR__ . '/experience-media-fields.php'; ?>
<div class="wf-description-field"><strong>Description</strong>
    <?php wfEditor('description', $draftValue('description',$draftExperience['description'] ?? ''), 3000, 5, true); ?>
</div>
<?php if (!empty($pendingDraft) && ($firstRequired || ($draftExperience['id'] ?? '')===$business['first_experience_id'])): ?>
    <?php
    $previousPrice=$annualPath['vendor_price'] ?? '';
    try { $savedPrice=$previousPrice===''?'':MembershipBilling::dollars(MembershipBilling::parseDollars($previousPrice)); }
    catch (ClubError) { $savedPrice=''; }
    ?>
    <label>Preferred pricing for members <?= wfMoneyInput('vendor_price',$draftValue('vendor_price',$savedPrice)) ?></label>
    <?php if ($previousPrice!=='' && $savedPrice===''): ?><p>Previous pricing note: <?= h($previousPrice) ?></p><?php endif; ?>
    <label class="choice"><input type="checkbox" name="monthly_commitment" value="1" required<?= $draftValue('monthly_commitment',$annualPath['vendor_title']?'1':'')==='1'?' checked':'' ?>> I will offer at least one experience each month at preferred member pricing.</label>
<?php endif; ?>
<?php
$startLocal=isset($draftExperience['starts_at']) ? easternInput($draftExperience['starts_at']) : '';
$duration=isset($draftExperience['ends_at']) ? (int)ceil(($draftExperience['ends_at']-$draftExperience['starts_at'])/60) : 120;
$selectedDuration=(int)$draftValue('duration_minutes',(string)$duration);
$durations=array_unique([...range(15,240,15),...range(270,720,30),$selectedDuration]);
sort($durations);
?>
<fieldset class="wf-event-timing">
    <legend>When is the experience?</legend>
    <div class="wf-invite-fields">
        <label>Event date <input type="date" name="event_date" required value="<?= h($draftValue('event_date',empty($repeatSource)?substr($startLocal,0,10):'')) ?>"></label>
        <label>Start time <input type="time" name="start_time" required value="<?= h($draftValue('start_time',substr($startLocal,11))) ?>"></label>
        <label>Duration <select name="duration_minutes" required>
            <?php foreach ($durations as $minutes): if ($minutes<=0) continue; ?>
                <option value="<?= $minutes ?>"<?= $selectedDuration===$minutes?' selected':'' ?>><?= h(ExperienceCalendar::durationLabel($minutes)) ?></option>
            <?php endforeach; ?>
        </select></label>
    </div>
    <small>Miami local time. Registration closes when the experience starts.</small>
</fieldset>
</div>
