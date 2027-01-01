<?php
$id = (int)$p['id'];
$learning = $service->learning($ownerId, $id, null, null, $videoLanguage);
$day = max(1, min(count($unit['days']), (int)$learning['day']));
$completed = (int)$learning['completed'];
$attempts = (int)$learning['attempts'];
$results = ['independent' => $panelText('Sin ayuda','Independently'), 'assisted' => $panelText('Con ayuda','With help'), 'repeated' => $panelText('Con repetición','With repetition'), 'practice' => $panelText('Por practicar','To practice')];
$recommendation = $learning['recommendation'];
?>
<article class="card profile" id="profile-<?= $id ?>" data-color="<?= $esc($p['color']??'blue') ?>">
    <header>
        <?php if ($families): ?>
            <img class="profile-avatar" src="<?= $url('mochi/art/'.$p['avatar'].'.webp') ?>" alt="" width="96" height="88">
        <?php endif; ?>
        <div class="profile-name">
            <h3><?= $esc($p['display_name']) ?></h3>
            <?php if ($families): ?>
                <p><?=  $p['username'] ? $panelText('Usuario · ','Username · ').$esc($p['username']) : $panelText('Configura el usuario y la contraseña en Editar perfil.','Set a username and password in Edit profile.') ?></p>
            <?php endif; ?>
        </div>
        <span class="tag"><?= $families ? $panelText('Nivel 5 · ','Level 5 · ') : '' ?><?= $p['language'] === 'es' ? $panelText('Español','Spanish') : $panelText('Inglés','English') ?><?= $families?'':' · '.(int)$p['session_minutes'].' min' ?></span>
    </header>
    <?php if ($families): ?>
        <a class="button alt" href="<?= $url('panel/mochi?lang='.$videoLanguage.'&space=child&profile='.$id.'#pause-title') ?>"><?= $panelText('Pausar o reanudar Mochi','Pause or resume Mochi') ?></a>
    <?php require __DIR__.'/progress.php'; require __DIR__.'/workshop.php'; require __DIR__.'/game-levels.php'; else: ?>
    <p class="lesson"><strong><?= $panelText('Día','Day') ?> <?= $day ?> <?= $panelText('de','of') ?> <?= count($unit['days']) ?></strong> · <?= $esc($unit['days'][$day - 1]['title']) ?></p>
    <?php endif; ?>
    <form action="<?= $panelForm ?>" method="post" class="launches">
        <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
        <input type="hidden" name="profile_id" value="<?= $id ?>">
        <input type="hidden" name="action" value="solo">
        <button class="button launch" name="destination" value="default"><?= $panelText('Entrar al perfil','Open profile') ?> <?= $icon('arrow') ?></button>
        <button class="button alt" name="destination" value="games"><?= $icon('games') ?> <?= $panelText('Juegos','Games') ?></button>
        <button class="button alt" name="destination" value="videos"><?= $icon('videos') ?> Videos</button>
    </form>
    <?php if (!$families): ?>
    <section class="progress-card">
        <h4><?= $panelText('Progreso','Progress') ?></h4>
        <p class="muted"><?= $completed ?> <?= $completed === 1 ? $panelText('lección completada','lesson completed') : $panelText('lecciones completadas','lessons completed') ?> · <?= $attempts ?> <?= $attempts === 1 ? $panelText('intento','attempt') : $panelText('intentos','attempts') ?></p>
        <dl class="metrics">
            <?php foreach (['independent' => $panelText('Sin ayuda','Independently'), 'assisted' => $panelText('Con ayuda','With help'), 'repeated' => $panelText('Con repetición','With repetition'), 'explored' => $panelText('Exploraciones','Explorations')] as $key => $label): ?>
                <div><dt><?= $label ?></dt><dd><?= (int)$learning[$key] ?></dd></div>
            <?php endforeach; ?>
        </dl>
        <p class="recommendation"><strong><?= $panelText('Siguiente paso','Next step') ?></strong><?= $esc($recommendation) ?></p>
    </section>
    <?php if ($learning['recent']): ?>
        <details>
            <summary><?= $panelText('Actividad reciente','Recent activity') ?></summary>
            <ul class="activity">
                <?php foreach ($learning['recent'] as $entry): ?>
                    <li>
                        <span><span lang="en"><?= $esc($entry['label']) ?></span> · <?= $esc($results[$entry['result']] ?? $panelText('Práctica','Practice')) ?></span>
                        <time datetime="<?= date(DATE_ATOM, (int)$entry['at']) ?>"><?= date('d/m/Y · H:i', (int)$entry['at']) ?></time>
                    </li>
                <?php endforeach; ?>
            </ul>
        </details>
    <?php endif; ?>
    <?php endif; ?>
    <details>
        <summary><?= $panelText('Editar perfil','Edit profile') ?></summary>
        <form action="<?= $panelForm ?>" method="post">
            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
            <input type="hidden" name="profile_id" value="<?= $id ?>">
            <label><?= $panelText('Nombre o apodo','Name or nickname') ?><input name="display_name" value="<?= $esc($p['display_name']) ?>" required maxlength="80"></label>
            <?php if ($families): $fields=$p; require __DIR__.'/child-fields.php'; endif; ?>
            <div class="fields">
                <label><?= $panelText('Idioma del niño','Child’s language') ?>
                    <select name="language" aria-describedby="language-help-<?= $id ?>">
                        <option value="es" <?= $p['language'] === 'es' ? 'selected' : '' ?>><?= $panelText('Español','Spanish') ?></option>
                        <option value="en" <?= $p['language'] === 'en' ? 'selected' : '' ?>><?= $panelText('Inglés','English') ?></option>
                    </select>
                </label>
                <p class="muted" id="language-help-<?= $id ?>"><?= $panelText('Este idioma se usa en los juegos, los cuentos y la voz de Mochi.','Mochi uses this language for games, stories and spoken instructions.') ?></p>
                <label><?= $panelText('Etapa de aprendizaje','Learning stage') ?>
                    <select name="step">
                        <?php foreach (['M1', 'M2', 'M3'] as $step): ?>
                            <option value="<?= $step ?>" <?= $p['step'] === $step ? 'selected' : '' ?>><?= $step ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <?php foreach ([
                    ...($families?[]:['session_minutes' => [$panelText('Duración (minutos)','Duration (minutes)'), 5, 30]]),
                    'hint_fade_after' => [$panelText('Aciertos antes de reducir las pistas','Correct answers before reducing hints'), 2, 12],
                    'brightness' => [$panelText('Brillo (%)','Brightness (%)'), 20, 100],
                    'motion' => [$panelText('Movimiento (%)','Motion (%)'), 0, 100],
                    ...($families?[]:['volume'=>[$panelText('Volumen (%)','Volume (%)'),0,100]]),
                ] as $key => [$label, $min, $max]): ?>
                    <label><?= $label ?>
                        <input type="number" required name="<?= $key ?>" min="<?= $min ?>" max="<?= $max ?>" value="<?= (int)$p[$key] ?>">
                    </label>
                <?php endforeach; ?>
            </div>
            <button class="button" name="action" value="profile"><?= $panelText('Guardar cambios','Save changes') ?></button>
        </form>
    </details>
    <?php if ($families): ?>
        <details>
            <summary><?= $panelText('Mi libro','My book') ?></summary>
            <?php foreach ((new \App\Services\MochiAlbum((new \App\Repositories\Connection())->pdo()))->items($id) as $entry): ?>
                <form method="post" action="<?= $panelForm ?>" class="actions">
                    <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                    <input type="hidden" name="profile_id" value="<?= $id ?>">
                    <input type="hidden" name="creation_id" value="<?= (int)$entry['id'] ?>">
                    <?php if ($entry['kind']==='paint'): ?>
                        <img class="drawing-thumb" src="<?= $url('panel/mochi?profile='.$id.'&creation='.$entry['id']) ?>" width="110" height="110" alt="">
                        <label><?= $panelText('¿Qué te dijo que era? Ponle título.','What did they say it was? Give it a title.') ?>
                            <input name="title" maxlength="70" value="<?= $esc($entry['label']) ?>" required>
                        </label>
                        <button class="button alt" name="action" value="title-creation"><?= $panelText('Guardar título','Save title') ?></button>
                    <?php else: ?>
                        <span><?= $esc($entry['label']) ?></span>
                    <?php endif; ?>
                    <a href="<?= $url('panel/mochi?profile='.$id.'&creation='.$entry['id']) ?>" download
                      <?php if ($entry['drawing_id']): ?>data-drawing="<?= $esc($entry['drawing_id']) ?>" data-id="<?= (int)$entry['id'] ?>"<?php endif; ?>><?= $panelText('Descargar','Download') ?></a>
                    <button class="button alt" name="action" value="remove-creation" formnovalidate><?= $panelText('Borrar','Delete') ?></button>
                </form>
            <?php endforeach; ?>
        </details>
    <?php endif; ?>
    <details>
        <summary><?= $panelText('Descargar informe','Download report') ?></summary>
        <form action="<?= $panelForm ?>" method="post">
            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
            <input type="hidden" name="profile_id" value="<?= $id ?>">
            <div class="fields">
                <label><?= $panelText('Desde','From') ?><input type="date" name="from" value="<?= date('Y-m-01') ?>" required></label>
                <label><?= $panelText('Hasta','To') ?><input type="date" name="to" value="<?= date('Y-m-d') ?>" required></label>
            </div>
            <label><?= $panelText('Notas de la familia (opcional)','Family notes (optional)') ?><textarea name="notes" rows="3" maxlength="2000"></textarea></label>
            <button class="button" name="action" value="report"><?= $panelText('Descargar informe','Download report') ?></button>
        </form>
    </details>
</article>
