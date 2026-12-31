<?php
$challenge=(new \App\Services\MochiChallenges((new \App\Repositories\Connection())->pdo()))->parent($ownerId,$id);
$level=$challenge['level'];
$hardest=$challenge['hardest'];
?>
<section class="challenge-summary">
    <h4><?= $en?'Lily Leap · Mochi Flies':'Salta hojas · Vuelo de Mochi' ?></h4>
    <div class="time-stats">
        <span><?= $en?'Current level':'Nivel actual' ?><strong><?= $level>60?($en?'Endless Pond':'Estanque infinito'):$level ?></strong></span>
        <span><?= $en?'Stars earned':'Estrellas ganadas' ?><strong>★ <?= $challenge['stars'] ?></strong></span>
        <span><?= $en?'Flight record':'Récord de vuelo' ?><strong><?= $challenge['flight']['record'] ?></strong></span>
        <span><?= $en?'Hardest level':'Nivel más difícil' ?><strong><?= $hardest?($en?'Level ':'Nivel ').$hardest['level'].' · '.$hardest['falls'].($en?' falls':' caídas'):'—' ?></strong></span>
    </div>
    <form method="post" action="<?= $panelForm ?>">
        <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
        <input type="hidden" name="profile_id" value="<?= $id ?>">
        <input type="hidden" name="level" value="<?= $level ?>">
        <button name="action" value="skip-leap" class="button alt"><?= $en?'Skip this level':'Pasar este nivel' ?> · <?= $level ?></button>
    </form>
</section>
