<?php
$choice=\App\Services\MochiVoiceChoice::state();
?>
<section id="mochi-voice" class="section card">
    <h2><?= $panelText('La voz de Mochi','Mochi\'s voice') ?></h2>
    <p><?= $panelText('La voz de Mochi está hecha con inteligencia artificial.','Mochi\'s voice is made with artificial intelligence.') ?></p>
    <p><?= $panelText('Voz actual','Current voice') ?> · <strong><?= $esc($choice['active']) ?></strong></p>
    <p><?= $panelText('Frases por grabar','Phrases left to record') ?> · <?= (int)$choice['pending'] ?></p>
    <?php if ($choice['requested']): ?>
        <p role="status"><?= $panelText('Preparando','Preparing') ?> <?= $esc($choice['requested']) ?>.
            <?= $panelText('La voz cambiará al abrir Mochi después de terminar todas las grabaciones.','The voice will change the next time Mochi opens after all recordings are ready.') ?>
            <?php if ($choice['last_error']): ?><?= $panelText('La grabación se pausó. Se volverá a intentar.','Recording paused. It will retry.') ?><?php endif ?>
        </p>
    <?php endif ?>
    <div class="fv-grid">
        <?php foreach (\App\Services\MochiVoiceChoice::VOICES as $voice): ?>
            <article class="fv-info">
                <h3><?= $esc(ucfirst($voice)) ?></h3>
                <details>
                    <summary><?= $panelText('Oír','Listen') ?></summary>
                    <audio controls preload="none" src="<?= $url('mochi/audio/sample-'.$voice.'-'.$videoLanguage.'.mp3') ?>"></audio>
                </details>
                <form method="post" action="<?= $panelForm ?>">
                    <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                    <input type="hidden" name="voice" value="<?= $esc($voice) ?>">
                    <button class="button" name="action" value="choose-voice" <?= $choice['requested']===$voice||(!$choice['requested']&&$choice['active']===$voice)?'disabled':'' ?>>
                        <?= $panelText('Usar esta','Use this one') ?>
                    </button>
                </form>
            </article>
        <?php endforeach ?>
    </div>
</section>