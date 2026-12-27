<?php
declare(strict_types=1);

$onlyIncident = !empty($reportEvent['feedback_id']);
$response = inputText($_POST,'response');
?>
<dialog class="wf-request-details wf-report-dialog" aria-labelledby="wf-report-heading"
    data-wf-report-dialog<?= $view==='home' ? ' data-wf-prompt' : '' ?>>
    <header>
        <div>
            <p class="kicker">The Waterfront Mom Club</p>
            <h2 id="wf-report-heading"><?= $onlyIncident?'Tell us what happened':'How was your experience?' ?></h2>
        </div>
        <button type="button" aria-label="Close feedback" data-wf-report-close>×</button>
    </header>
    <div class="wf-report-event">
        <strong><?= h($reportEvent['title']) ?></strong>
        <small><?= h(eastern($reportEvent['starts_at'])) ?> · <?= h($reportEvent['organization'] ?? 'Waterfront') ?></small>
    </div>
    <p>We hold our members and sponsors to a high standard. If anything made you feel uncomfortable, please tell us. We take every concern seriously.</p>
    <?php if ($error && inputText($_POST,'action')==='experience-report'): ?><p role="alert"><?= h($error) ?></p><?php endif; ?>
    <?php startForm('experience-report',['experience'=>$reportEvent['id']]); ?>
        <?php if ($onlyIncident): ?>
            <input type="hidden" name="response" value="incident">
        <?php else: ?>
            <fieldset class="wf-report-choices" aria-label="How did it go?">
                <?php foreach (Club::EXPERIENCE_RATINGS + ['incident'=>'Report an incident'] as $value=>$label): ?>
                    <label><input type="radio" name="response" value="<?= h($value) ?>" required<?= $response===$value?' checked':'' ?>>
                        <span><?= h($label) ?></span>
                    </label>
                <?php endforeach; ?>
            </fieldset>
        <?php endif; ?>
        <label class="wf-report-note">
            <span data-wf-report-label><?= $onlyIncident?'What happened?':'Anything you’d like to share? (optional)' ?></span>
            <textarea name="message" maxlength="2000" rows="3"<?= $onlyIncident?' required':'' ?>><?= h(inputText($_POST,'message')) ?></textarea>
        </label>
        <p class="wf-report-private">Only you and the club administrators can see this. Nothing is posted publicly.</p>
        <div class="wf-report-actions">
            <button type="button" class="button wf-secondary" data-wf-report-close>Maybe later</button>
            <button type="submit">Send privately</button>
        </div>
    </form>
</dialog>
