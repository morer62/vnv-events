<?php
$en=$videoLanguage==='en';
$translate=static fn(string $es,string $english):string=>$en?$english:$es;
$limits=$library->limits($ownerId);
$settings=[];
foreach ($profiles as $profile) $settings[$profile['id']]=$library->options((int)$profile['id']);
$media=static fn(string $id,string $part):string=>$url('panel/mochi?family_video=media&id='.$id.'&part='.$part);
$items=$library->listing($ownerId);
$catalog=$library->catalog($ownerId);
$duration=static fn(int $seconds):string=>sprintf('%d:%02d',intdiv($seconds,60),$seconds%60);
?>
<section id="family-videos" class="section" data-page="<?= $spaceVideoPage??'' ?>" lang="<?= $videoLanguage ?>" data-panel="<?= $panel ?>" data-csrf="<?= $esc($csrf) ?>" data-owner="<?= $ownerId ?>" data-max="<?= $limits['video_max_bytes'] ?>">
    <div class="fv-top">
        <div>
            <h2><?= $translate('Videos','Videos') ?></h2>
            <p><?= $translate('Enciende los videos que quieres que vea cada uno.','Turn on the videos you want each child to see.') ?></p>
        </div>
        <div class="fv-buttons">
            <button type="button" class="button" data-upload>+ <?= $translate('Subir un video','Upload a video') ?></button>
            <button type="button" class="button alt fv-record" data-upload="record"><?= $translate('Grabar ahora','Record now') ?></button>
        </div>
    </div>
    <details class="fv-languages">
        <summary><?= $translate('Elegir idioma para los 12 episodios','Choose a language for all 12 episodes') ?></summary>
        <p><?= $translate('Aplica la selección a los videos de Mochi. También puedes activar cada video por separado.',
            'Apply your choice to the Mochi videos. You can also turn on individual videos.') ?></p>
        <?php foreach ($profiles as $profile): ?>
            <form class="fv-buttons" data-speech-profile="<?= (int)$profile['id'] ?>">
                <label><?= $esc($profile['display_name']) ?>
                    <select name="language" required>
                        <option value=""><?= $translate('Elige un idioma','Choose a language') ?></option>
                        <option value="es">Español</option>
                        <option value="en">English</option>
                        <option value="both"><?= $translate('Ambos','Both') ?></option>
                    </select>
                </label>
                <button class="button" type="submit"><?= $translate('Aplicar','Apply') ?></button>
            </form>
        <?php endforeach; ?>
    </details>
    <div class="fv-tabs">
        <button type="button" data-filter="approved" aria-pressed="true"><?= $translate('Lo que ven mis hijos','What my kids see') ?></button>
        <button type="button" data-filter="pending" aria-pressed="false"><?= $translate('Para aprobar','To approve') ?></button>
        <button type="button" data-upload><?= $translate('Subir un video','Upload a video') ?></button>
    </div>
    <?php foreach ($profiles as $profile):
        $active=array_filter($settings[$profile['id']],fn($v)=>$v['enabled']);
        $hasVideos=(bool)array_intersect_key($catalog,$active);
    ?>
        <p class="fv-empty" <?= $hasVideos?'hidden':'' ?> data-profile="<?= (int)$profile['id'] ?>"><?= $esc($profile['display_name']) ?> <?= $translate('todavía no tiene videos. Escoge uno de Mochi o sube uno tuyo.','has no videos yet. Pick one from Mochi or upload your own.') ?></p>
    <?php endforeach; ?>
    <p role="status" class="fv-status"></p>
    <?php require __DIR__.'/family-lists.php'; ?>

    <dialog class="fv-dialog" id="fv-upload">
        <form>
            <div class="fv-top">
                <h3><?= $translate('De mi familia','From my family') ?></h3>
                <button type="button" data-close aria-label="<?= $translate('Cerrar','Close') ?>">×</button>
            </div>
            <p><?= $translate('Solo tu familia puede verlo.','Only your family can see it.') ?></p>
            <p>MP4, MOV, WebM, MP3, M4A</p>
            <label><?= $translate('Archivo','File') ?>
                <input type="file" name="file" accept=".mp4,.mov,.webm,.mp3,.m4a" required>
            </label>
            <label class="fv-check">
                <input type="checkbox" name="permission" required>
                <?= $translate('Tengo permiso para usar este video con mi familia.','I have permission to use this video with my family.') ?>
            </label>
            <button class="button"><?= $translate('Subir video','Upload a video') ?></button>
        </form>
    </dialog>
    <div class="fv-grid">
        <?php foreach ($items as $item):
            $id=$item['id'];
            $ready=in_array($item['status'],['ready','saved'],true);
            $saved=$item['status']==='saved';
            $title=$item['title']?:'Mochi';
        ?>
            <article class="fv-item" data-kind="family" data-id="<?= $esc($id) ?>" data-status="<?= $item['status'] ?>">
                <?php if ($ready): ?>
                    <div class="fv-cover">
                        <img src="<?= $media($id,'cover') ?>" loading="lazy" alt="">
                        <span><?= $duration((int)$item['duration']) ?></span>
                    </div>
                <?php endif; ?>
                <div class="fv-info">
                    <small><?= $translate('De mi familia','From my family') ?></small>
                    <h3><?= $esc($title) ?></h3>
                    <?php if ($ready): ?>
                        <video controls playsinline preload="none" poster="<?= $media($id,'cover') ?>" src="<?= $media($id,'clip') ?>"></video>
                        <?php if ($saved): ?>
                            <?php require __DIR__.'/family-switches.php'; ?>
                        <?php else: ?>
                            <p><?= $translate('Tu video está listo','Your video is ready') ?></p>
                        <?php endif; ?>
                        <button class="button alt" type="button" data-edit><?= $translate('Editar','Edit') ?></button>
                        <dialog class="fv-dialog fv-edit">
                            <form enctype="multipart/form-data">
                                <input type="hidden" name="id" value="<?= $esc($id) ?>">
                                <div class="fv-top">
                                    <h3><?= $translate('Tu video está listo','Your video is ready') ?> · <?= $duration((int)$item['duration']) ?></h3>
                                    <button type="button" data-close aria-label="<?= $translate('Cerrar','Close') ?>">×</button>
                                </div>
                                <fieldset>
                                    <legend><?= $translate('Elige la portada','Choose the cover') ?></legend>
                                    <div class="fv-frames">
                                        <?php for ($n=1;$n<=($item['cover']==4?4:3);$n++): ?>
                                            <label>
                                                <input type="radio" name="cover" value="<?= $n ?>" <?= $item['cover']==$n?'checked':'' ?> aria-label="<?= $translate('Portada','Cover') ?> <?= $n ?>">
                                                <img src="<?= $media($id,(string)$n) ?>" alt="" loading="lazy">
                                            </label>
                                        <?php endfor; ?>
                                    </div>
                                    <label><?= $translate('Subir una foto','Upload a photo') ?>
                                        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
                                    </label>
                                </fieldset>
                                <label><?= $translate('Título','Title') ?>
                                    <input name="title" maxlength="100" required value="<?= $esc($title) ?>">
                                </label>
                                <label><?= $translate('De qué trata','What it’s about') ?>
                                    <textarea name="description" maxlength="600" rows="3"><?= $esc($item['description']) ?></textarea>
                                </label>
                                <button type="button" class="button alt" data-suggest>✦ <?= $translate('Escribirlo por mí','Write it for me') ?></button>
                                <div class="fv-consent" hidden>
                                    <p><?= $translate('Enviaremos el audio y 3 imágenes a la IA para proponer la descripción y las palabras. No enviamos nombres.','We’ll send the audio and 3 images to the AI to suggest the description and words. We don’t send names.') ?></p>
                                    <p><?= $translate('El audio y las imágenes pueden contener datos personales.','The recording and images may contain personal information.') ?></p>
                                    <button type="button" class="button" data-consent><?= $translate('Enviar a la IA','Send to AI') ?></button>
                                    <button type="button" class="button alt" data-cancel><?= $translate('Cancelar','Cancel') ?></button>
                                </div>
                                <fieldset>
                                    <legend><?= $translate('Palabras para practicar al final','Words to practice at the end') ?></legend>
                                    <div class="fv-words">
                                        <?php $words=json_decode($item['words'],true);
                                        for ($n=0;$n<5;$n++): ?>
                                            <input name="words[]" aria-label="<?= $translate('Palabra','Word') ?> <?= $n+1 ?>" maxlength="25" value="<?= $esc($words[$n]??'') ?>">
                                        <?php endfor; ?>
                                    </div>
                                </fieldset>
                                <fieldset>
                                    <legend><?= $translate('¿Quién lo puede ver?','Who can watch?') ?></legend>
                                    <?php foreach ($profiles as $profile): ?>
                                        <label class="fv-check">
                                            <input type="checkbox" name="profiles[]" value="<?= (int)$profile['id'] ?>" <?= ($settings[$profile['id']][$id]['enabled']??0)?'checked':'' ?>>
                                            <?= $esc($profile['display_name']) ?>
                                        </label>
                                    <?php endforeach; ?>
                                </fieldset>
                                <p role="status"></p>
                                <button class="button"><?= $translate('Guardar','Save') ?></button>
                            </form>
                        </dialog>
                    <?php elseif ($item['status']==='uploading'): ?>
                        <p><?= $translate('Subiendo… Puedes seguir en otra cosa.','Uploading… You can do something else.') ?></p>
                        <progress max="<?= (int)$item['bytes'] ?>" value="<?= (int)$item['uploaded'] ?>"></progress>
                        <button type="button" class="button alt" data-resume><?= $translate('Reanudar','Resume') ?></button>
                    <?php elseif ($item['status']==='failed'): ?>
                        <p><?= $translate('No pudimos abrir este archivo. Prueba con un MP4.','We couldn’t open this file. Try an MP4.') ?></p>
                    <?php else: ?>
                        <p><?= $translate('Mochi está preparando tu video.','Mochi is getting your video ready.') ?></p>
                    <?php endif; ?>
                    <?php if ($item['status']!=='processing'): ?>
                        <button type="button" class="fv-delete" data-delete><?= $translate('Borrar','Delete') ?></button>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
        <?php foreach ($catalog as $id=>$video):
            if (isset($video['owner_id'])) continue;
            $title=$video['title'][(int)$en];
            $cover=isset($video['file'])?$url('mochi-play?media='.$video['file']):$url('mochi/art/'.$video['art'][0].'.webp');
        ?>
            <article class="fv-item" data-kind="mochi" data-id="<?= $esc($id) ?>">
                <div class="fv-cover">
                    <img src="<?= $cover ?>" loading="lazy" alt="">
                    <span><?= isset($video['duration'])?$duration($video['duration']):'2–3 min' ?></span>
                </div>
                <div class="fv-info">
                    <small>Mochi<?php if (isset($video['language'])): ?> · <?= $video['language']==='es'?'Español':'English' ?> · <?= $duration($video['duration']) ?><?php endif; ?></small>
                    <h3 lang="<?= $video['language']??$videoLanguage ?>"><?= $esc($title) ?></h3>
                    <video controls playsinline preload="none" poster="<?= $cover ?>" src="<?= $url('panel/mochi?family_video=media&platform=1&id='.rawurlencode($id).'&lang='.(int)(($video['language']??$videoLanguage)==='en')) ?>"></video>
                    <?php require __DIR__.'/family-switches.php'; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
