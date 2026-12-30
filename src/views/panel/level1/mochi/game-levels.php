<?php
$lvLang=$videoLanguage==='en'?1:0;
$lvT=static fn($es,$en)=>$lvLang?$en:$es;
$lvGames=\App\Services\MochiGameLevels::NAMES;
$lvResets=$gameLevels->resets($id);
$lvActivity=new \App\Services\MochiActivities((new \App\Repositories\Connection())->pdo());
$lvChild=$p['display_name'];
$lvMessage=$_SESSION['mochi_level_message'][$id]??null;
unset($_SESSION['mochi_level_message'][$id]);
?>
<details id="levels-<?= $id ?>" class="game-levels" <?= $lvMessage?'open':'' ?>>
    <summary><?= $lvT('Niveles de los juegos','Game levels') ?></summary>
    <?php if ($lvMessage): ?><p role="status"><?= $esc($lvMessage) ?></p><?php endif; ?>
    <?php foreach ($lvGames+['all'=>['Todos los juegos','All games']] as $key=>$labels):
        $name=$labels[$lvLang];
        $all=$key==='all';
        $pending=!$all && isset($lvResets[$key]) && !$lvResets[$key]['applied'];
        $question=$lvT("¿{$name} vuelve al nivel 1? {$lvChild} conserva sus estrellas y sus amigos.","Move {$name} back to level 1? {$lvChild} keeps the stars and friends.");
    ?>
        <form method="post" class="fv-row">
            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
            <input type="hidden" name="profile_id" value="<?= $id ?>">
            <input type="hidden" name="game" value="<?= $esc($key) ?>">
            <?php if (!$all): ?>
                <span><?= $esc($name) ?> · <?= $lvT('Nivel','Level') ?> <?= $lvActivity->map($id,$key)['n'] ?>
                    <?= $pending?$lvT('· Al salir del juego','· When play ends'):'' ?></span>
            <?php endif; ?>
            <button type="button" class="button alt" data-level-confirm="<?= $esc($question) ?>">
                <?= $all?$lvT('Volver todos al nivel 1','Move all games back to level 1'):$lvT('Volver al nivel 1','Back to level 1') ?>
            </button>
            <?php if (isset($lvResets[$key]) || ($all && $lvResets)): ?>
                <button class="button" name="action" value="undo-level"><?= $lvT('Deshacer','Undo') ?></button>
            <?php endif; ?>
        </form>
    <?php endforeach; ?>
    <dialog class="fv-dialog">
        <p></p>
        <button type="button" class="button" data-confirm><?= $lvT('Sí, volver al nivel 1','Yes, back to level 1') ?></button>
        <button type="button" class="button alt" data-cancel><?= $lvT('Dejarlo como está','Leave it as is') ?></button>
    </dialog>
</details>
