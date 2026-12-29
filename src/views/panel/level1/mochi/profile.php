<?php
$id = (int)$p['id'];
$learning = $service->learning($ownerId, $id);
$day = max(1, min(count($unit['days']), (int)$learning['day']));
?>
<article class="card profile" id="profile-<?= $id ?>">
    <header>
        <h3><?= $esc($p['display_name']) ?></h3>
        <span class="tag"><?= $families?'Nivel 5 · ':'' ?><?= $p['language'] === 'es' ? 'Español' : 'English' ?> · <?= (int)$p['session_minutes'] ?> min</span>
    </header>
    <p class="lesson"><strong>Day <?= $day ?> of <?= count($unit['days']) ?></strong> · <?= $esc($unit['days'][$day - 1]['title']) ?></p>
    <form action="<?= \App\Services\MochiPlaySite::path('panel/mochi') ?>" method="post">
        <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
        <input type="hidden" name="profile_id" value="<?= $id ?>">
        <button class="button launch" name="action" value="solo">Play on this device →</button>
    </form>
    <section class="progress-card">
        <h4>Learning report</h4>
        <p class="muted"><?= (int)$learning['completed'] ?> completed · <?= (int)$learning['attempts'] ?> attempts</p>
        <dl class="metrics">
            <?php foreach (['independent' => 'Independent', 'assisted' => 'With help', 'repeated' => 'Repeated', 'explored' => 'Explored'] as $key => $label): ?>
                <div><dt><?= $label ?></dt><dd><?= (int)$learning[$key] ?></dd></div>
            <?php endforeach; ?>
        </dl>
        <p class="recommendation"><strong>Try next</strong><?= $esc($learning['recommendation']) ?></p>
    </section>
    <?php if ($learning['recent']): ?>
        <details>
            <summary>Recent activity</summary>
            <ul class="activity">
                <?php foreach ($learning['recent'] as $entry): ?>
                    <li>
                        <span><?= $esc($entry['label']) ?> · <?= $esc($entry['result']) ?></span>
                        <time datetime="<?= date(DATE_ATOM, (int)$entry['at']) ?>"><?= date('M j, g:i a', (int)$entry['at']) ?></time>
                    </li>
                <?php endforeach; ?>
            </ul>
        </details>
    <?php endif; ?>
    <details>
        <summary>Edit profile</summary>
        <form action="<?= \App\Services\MochiPlaySite::path('panel/mochi') ?>" method="post">
            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
            <input type="hidden" name="profile_id" value="<?= $id ?>">
            <label>Name<input name="display_name" value="<?= $esc($p['display_name']) ?>" required maxlength="80"></label>
            <div class="fields">
                <label>Language
                    <select name="language">
                        <option value="es" <?= $p['language'] === 'es' ? 'selected' : '' ?>>Español</option>
                        <option value="en" <?= $p['language'] === 'en' ? 'selected' : '' ?>>English</option>
                    </select>
                </label>
                <label>Current step
                    <select name="step">
                        <?php foreach (['M1', 'M2', 'M3'] as $step): ?>
                            <option value="<?= $step ?>" <?= $p['step'] === $step ? 'selected' : '' ?>><?= $step ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <?php foreach ([
                    'session_minutes' => ['Session minutes', 5, 30],
                    'hint_fade_after' => ['Correct responses before hints fade', 2, 12],
                    'brightness' => ['Brightness %', 20, 100],
                    'motion' => ['Motion %', 0, 100],
                    'volume' => ['Volume %', 0, 100],
                ] as $key => [$label, $min, $max]): ?>
                    <label><?= $label ?>
                        <input type="number" required name="<?= $key ?>" min="<?= $min ?>" max="<?= $max ?>" value="<?= (int)$p[$key] ?>">
                    </label>
                <?php endforeach; ?>
            </div>
            <button class="button" name="action" value="profile">Save profile</button>
        </form>
    </details>
    <details>
        <summary>Download report</summary>
        <form action="<?= \App\Services\MochiPlaySite::path('panel/mochi') ?>" method="post">
            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
            <input type="hidden" name="profile_id" value="<?= $id ?>">
            <div class="fields">
                <label>From<input type="date" name="from" value="<?= date('Y-m-01') ?>" required></label>
                <label>To<input type="date" name="to" value="<?= date('Y-m-d') ?>" required></label>
            </div>
            <label>Parent notes (optional)<textarea name="notes" rows="3" maxlength="2000"></textarea></label>
            <button class="button" name="action" value="report">Download report</button>
        </form>
    </details>
</article>
