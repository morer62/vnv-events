<?php
$en=$videoLanguage==='en';
$translate=static fn(string $es,string $english):string=>$en?$english:$es;
$limits=$library->limits($ownerId);
$media=static fn(string $id,string $part):string=>$url('panel/mochi?family_video=media&id='.$id.'&part='.$part);
$items=$library->listing($ownerId);
$catalog=$library->catalog($ownerId);
$duration=static fn(int $seconds):string=>sprintf('%d:%02d',intdiv($seconds,60),$seconds%60);
?>
<section id="family-videos" class="section" data-page="<?= $spaceVideoPage??'' ?>" lang="<?= $videoLanguage ?>" data-panel="<?= $panel ?>" data-csrf="<?= $esc($csrf) ?>" data-owner="<?= $ownerId ?>" data-max="<?= $limits['video_max_bytes'] ?>">
    <?php require __DIR__.'/family-lists.php'; ?>
    <p role="status" class="fv-status"></p>
    <dialog class="fv-dialog" id="fv-upload">
        <form>
            <div class="fv-top">
                <h3><?= $translate('De mi familia','From my family') ?></h3>
                <button type="button" data-close aria-label="<?= $translate('Cerrar','Close') ?>">×</button>
            </div>
            <p><?= $translate('Solo tu familia puede verlo.','Only your family can see it.') ?></p>
            <p>MP4, MOV, WebM, MP3, M4A</p>
            <label><?= $translate('Archivo','File') ?>
                <input type="file" name="file" multiple accept=".mp4,.mov,.webm,.mp3,.m4a" required>
            </label>
            <label><?= $translate('Colección','Collection') ?><select name="list"></select></label>
            <label><?= $translate('Idioma','Language') ?><select name="language"><option value="both"><?= $translate('Ambos','Both') ?></option><option value="es">Español</option><option value="en">English</option></select></label>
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
            <?php if ($item['youtube']): ?>
                <article class="fv-item" data-kind="youtube" data-lang="<?= $item['language'] ?>" data-id="<?= $esc($id) ?>" data-youtube-id="<?= $esc($item['youtube']) ?>">
                    <div class="fv-cover"><img src="<?= $art('rana') ?>" alt="" loading="lazy"></div>
                    <div class="fv-info"><small>YouTube</small><h3><?= $esc($title) ?></h3>
                        <button type="button" class="fv-delete" data-delete><?= $translate('Borrar','Delete') ?></button>
                    </div>
                </article>
                <?php continue; ?>
            <?php endif ?>
            <article class="fv-item" data-kind="family" data-lang="<?= $item['language'] ?>" data-id="<?= $esc($id) ?>" data-status="<?= $item['status'] ?>">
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
                        <?php if (!$saved): ?><p><?= $translate('Tu video está listo','Your video is ready') ?></p><?php endif ?>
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
                                <p><?= $translate('Para elegir quién lo ve, abre la imagen y marca sus colecciones.','To choose who can watch, open the picture and select collections.') ?></p>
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
            <article class="fv-item" data-kind="mochi" data-lang="<?= $video['language']??'both' ?>" data-id="<?= $esc($id) ?>">
                <div class="fv-cover">
                    <img src="<?= $cover ?>" loading="lazy" alt="">
                    <span><?= isset($video['duration'])?$duration($video['duration']):'2–3 min' ?></span>
                </div>
                <div class="fv-info">
                    <small>Mochi<?php if (isset($video['language'])): ?> · <?= $video['language']==='es'?'Español':'English' ?> · <?= $duration($video['duration']) ?><?php endif; ?></small>
                    <h3 lang="<?= $video['language']??$videoLanguage ?>"><?= $esc($title) ?></h3>
                    <video controls playsinline preload="none" poster="<?= $cover ?>" src="<?= $url('panel/mochi?family_video=media&platform=1&id='.rawurlencode($id).'&lang='.(int)(($video['language']??$videoLanguage)==='en')) ?>"></video>
                    <span class="fv-new"><?= $translate('Nuevo','New') ?></span>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
