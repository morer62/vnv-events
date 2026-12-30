<?php
$en=$videoLanguage==='en';
$translate=static fn(string $es,string $english):string=>$en?$english:$es;
$catalog=$library->catalog($ownerId);
$settings=[];
foreach ($profiles as $profile) $settings[$profile['id']]=$library->options((int)$profile['id']);
?>
<section id="family-videos" class="section" lang="<?= $videoLanguage ?>" data-panel="<?= $panel ?>" data-csrf="<?= $esc($csrf) ?>">
    <div class="fv-top">
        <div>
            <h2><?= $translate('Los videos de tus hijos','Your children’s videos') ?></h2>
            <p><?= $translate('Enciende los videos que quieres que vea cada uno.','Turn on the videos you want each child to see.') ?></p>
        </div>
    </div>
    <div class="fv-tabs">
        <button type="button" data-filter="all" aria-pressed="true"><?= $translate('Todos','All') ?></button>
        <button type="button" data-filter="mochi" aria-pressed="false"><?= $translate('De Mochi','From Mochi') ?></button>
    </div>
    <p role="status" class="fv-status"></p>
    <div class="fv-grid">
        <?php foreach ($catalog as $id=>$video):
            $title=$video['title'][(int)$en];
            $cover=isset($video['file'])?$url('mochi-play?media='.$video['file']):$url('mochi/art/'.$video['art'][0].'.webp');
        ?>
            <article class="fv-item" data-kind="mochi" data-id="<?= $esc($id) ?>">
                <div class="fv-cover">
                    <img src="<?= $cover ?>" loading="lazy" alt="">
                    <span><?= isset($video['file'])?'2–3 min':'2:15' ?></span>
                </div>
                <div class="fv-info">
                    <small>Mochi</small>
                    <h3><?= $esc($title) ?></h3>
                    <?php foreach ($profiles as $profile): ?>
                        <label class="fv-row">
                            <?= $esc($profile['display_name']) ?>
                            <input type="checkbox" role="switch" data-profile="<?= (int)$profile['id'] ?>" aria-label="<?= $esc($title.' · '.$profile['display_name']) ?>" <?= ($settings[$profile['id']][$id]['enabled']??1)?'checked':'' ?>>
                        </label>
                    <?php endforeach; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
