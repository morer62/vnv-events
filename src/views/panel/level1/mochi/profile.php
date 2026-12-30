<?php
$id = (int)$p['id'];
$learning = $service->learning($ownerId, $id);
$day = max(1, min(count($unit['days']), (int)$learning['day']));
$completed = (int)$learning['completed'];
$attempts = (int)$learning['attempts'];
$results = ['independent' => 'Sin ayuda', 'assisted' => 'Con ayuda', 'repeated' => 'Con repetición', 'practice' => 'Por practicar'];
$recommendation = $learning['recommendation'];
if ($p['language'] === 'en') {
    $recommendation = $recommendation === 'Try the next story together.'
        ? 'Exploren juntos la siguiente historia.'
        : str_replace(['Practice “', '” with a real object or picture.'], ['Practiquen «', '» con un objeto o una imagen.'], $recommendation);
}
?>
<article class="card profile" id="profile-<?= $id ?>" data-color="<?= $esc($p['color']??'blue') ?>">
    <header>
        <?php if ($families): ?>
            <img class="profile-avatar" src="<?= $url('mochi/art/'.$p['avatar'].'.webp') ?>" alt="" width="96" height="88">
        <?php endif; ?>
        <div class="profile-name">
            <h3><?= $esc($p['display_name']) ?></h3>
            <?php if ($families): ?>
                <p><?= $p['username'] ? 'Usuario · '.$esc($p['username']) : 'Configura el usuario y la contraseña en Editar perfil.' ?></p>
            <?php endif; ?>
        </div>
        <span class="tag"><?= $families ? 'Nivel 5 · ' : '' ?><?= $p['language'] === 'es' ? 'Español' : 'Inglés' ?><?= $families?'':' · '.(int)$p['session_minutes'].' min' ?></span>
    </header>
    <?php if ($families): require __DIR__.'/progress.php'; require __DIR__.'/workshop.php'; require __DIR__.'/game-levels.php'; else: ?>
    <p class="lesson"><strong>Día <?= $day ?> de <?= count($unit['days']) ?></strong> · <?= $esc($unit['days'][$day - 1]['title']) ?></p>
    <?php endif; ?>
    <form action="<?= $panel ?>" method="post" class="launches">
        <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
        <input type="hidden" name="profile_id" value="<?= $id ?>">
        <input type="hidden" name="action" value="solo">
        <button class="button launch" name="destination" value="default">Entrar al perfil <?= $icon('arrow') ?></button>
        <button class="button alt" name="destination" value="games"><?= $icon('games') ?> Juegos</button>
        <button class="button alt" name="destination" value="videos"><?= $icon('videos') ?> Videos</button>
    </form>
    <?php if (!$families): ?>
    <section class="progress-card">
        <h4>Progreso</h4>
        <p class="muted"><?= $completed ?> <?= $completed === 1 ? 'lección completada' : 'lecciones completadas' ?> · <?= $attempts ?> <?= $attempts === 1 ? 'intento' : 'intentos' ?></p>
        <dl class="metrics">
            <?php foreach (['independent' => 'Sin ayuda', 'assisted' => 'Con ayuda', 'repeated' => 'Con repetición', 'explored' => 'Exploraciones'] as $key => $label): ?>
                <div><dt><?= $label ?></dt><dd><?= (int)$learning[$key] ?></dd></div>
            <?php endforeach; ?>
        </dl>
        <p class="recommendation"><strong>Siguiente paso</strong><?= $esc($recommendation) ?></p>
    </section>
    <?php if ($learning['recent']): ?>
        <details>
            <summary>Actividad reciente</summary>
            <ul class="activity">
                <?php foreach ($learning['recent'] as $entry): ?>
                    <li>
                        <span><span lang="en"><?= $esc($entry['label']) ?></span> · <?= $esc($results[$entry['result']] ?? 'Práctica') ?></span>
                        <time datetime="<?= date(DATE_ATOM, (int)$entry['at']) ?>"><?= date('d/m/Y · H:i', (int)$entry['at']) ?></time>
                    </li>
                <?php endforeach; ?>
            </ul>
        </details>
    <?php endif; ?>
    <?php endif; ?>
    <details>
        <summary>Editar perfil</summary>
        <form action="<?= $panel ?>" method="post">
            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
            <input type="hidden" name="profile_id" value="<?= $id ?>">
            <label>Nombre o apodo<input name="display_name" value="<?= $esc($p['display_name']) ?>" required maxlength="80"></label>
            <?php if ($families): $fields=$p; require __DIR__.'/child-fields.php'; endif; ?>
            <div class="fields">
                <label>Idioma
                    <select name="language">
                        <option value="es" <?= $p['language'] === 'es' ? 'selected' : '' ?>>Español</option>
                        <option value="en" <?= $p['language'] === 'en' ? 'selected' : '' ?>>Inglés</option>
                    </select>
                </label>
                <label>Etapa de aprendizaje
                    <select name="step">
                        <?php foreach (['M1', 'M2', 'M3'] as $step): ?>
                            <option value="<?= $step ?>" <?= $p['step'] === $step ? 'selected' : '' ?>><?= $step ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <?php foreach ([
                    ...($families?[]:['session_minutes' => ['Duración (minutos)', 5, 30]]),
                    'hint_fade_after' => ['Aciertos antes de reducir las pistas', 2, 12],
                    'brightness' => ['Brillo (%)', 20, 100],
                    'motion' => ['Movimiento (%)', 0, 100],
                    ...($families?[]:['volume'=>['Volumen (%)',0,100]]),
                ] as $key => [$label, $min, $max]): ?>
                    <label><?= $label ?>
                        <input type="number" required name="<?= $key ?>" min="<?= $min ?>" max="<?= $max ?>" value="<?= (int)$p[$key] ?>">
                    </label>
                <?php endforeach; ?>
            </div>
            <button class="button" name="action" value="profile">Guardar cambios</button>
        </form>
    </details>
    <?php if ($families): ?>
        <details>
            <summary>Mi libro</summary>
            <?php foreach ((new \App\Services\MochiAlbum((new \App\Repositories\Connection())->pdo()))->items($id) as $entry): ?>
                <form method="post" action="<?= $panel ?>" class="actions">
                    <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                    <input type="hidden" name="profile_id" value="<?= $id ?>">
                    <input type="hidden" name="creation_id" value="<?= (int)$entry['id'] ?>">
                    <?php if ($entry['kind']==='paint'): ?>
                        <img class="drawing-thumb" src="<?= $url('panel/mochi?profile='.$id.'&creation='.$entry['id']) ?>" width="110" height="110" alt="">
                        <label><?= $en?'What did they say it was? Give it a title.':'¿Qué te dijo que era? Ponle título.' ?>
                            <input name="title" maxlength="70" value="<?= $esc($entry['label']) ?>" required>
                        </label>
                        <button class="button alt" name="action" value="title-creation">Guardar título</button>
                    <?php else: ?>
                        <span><?= $esc($entry['label']) ?></span>
                    <?php endif; ?>
                    <a href="<?= $url('panel/mochi?profile='.$id.'&creation='.$entry['id']) ?>" download
                      <?php if ($entry['drawing_id']): ?>data-drawing="<?= $esc($entry['drawing_id']) ?>" data-id="<?= (int)$entry['id'] ?>"<?php endif; ?>>Descargar</a>
                    <button class="button alt" name="action" value="remove-creation" formnovalidate>Borrar</button>
                </form>
            <?php endforeach; ?>
        </details>
    <?php endif; ?>
    <details>
        <summary>Descargar informe</summary>
        <form action="<?= $panel ?>" method="post">
            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
            <input type="hidden" name="profile_id" value="<?= $id ?>">
            <div class="fields">
                <label>Desde<input type="date" name="from" value="<?= date('Y-m-01') ?>" required></label>
                <label>Hasta<input type="date" name="to" value="<?= date('Y-m-d') ?>" required></label>
            </div>
            <label>Notas de la familia (opcional)<textarea name="notes" rows="3" maxlength="2000"></textarea></label>
            <button class="button" name="action" value="report">Descargar informe</button>
        </form>
    </details>
</article>
