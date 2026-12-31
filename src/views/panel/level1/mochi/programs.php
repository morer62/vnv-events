<section class="section card" id="programs">
    <h2><?= $panelText('Videos de la semana','Weekly videos') ?></h2>
    <?php
        $db = (new \App\Repositories\Connection())->pdo();
        $count = (int)$db->query("SELECT count(*) FROM mochi_programs WHERE type='episode'")->fetchColumn();
        $bank = \App\Services\MochiPrograms::episodes();
    ?>
    <p><?= $panelText('Semana ','Week ') ?><?= 3+intdiv($count,5) ?> · <?= $count%5 ?><?= $panelText(' de 5 videos. La semana se abre al completar los cinco videos anteriores.',' of 5 videos. The next week opens when the previous five videos are complete.') ?></p>
    <details>
        <summary><?= $panelText('Agregar video','Add video') ?></summary>
        <form method="post" action="<?= $panelForm ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
            <label><?= $panelText('Video MP4 · 2 a 3 minutos','MP4 video · 2 to 3 minutes') ?><input required type="file" name="film" accept="video/mp4"></label>
            <?php foreach (['es'=>$panelText('Español','Spanish'),'en'=>$panelText('Inglés','English')] as $lang=>$label): ?>
                <div class="fields">
                    <label><?= $panelText('Título ·','Title ·') ?> <?= $label ?><input required name="title_<?= $lang ?>" maxlength="90"></label>
                    <label><?= $panelText('Frase ·','Phrase ·') ?> <?= $label ?><input required name="phrase_<?= $lang ?>" maxlength="90"></label>
                </div>
            <?php endforeach; ?>
            <?php for ($i=0;$i<5;$i++): ?>
                <div class="fields">
                    <label><?= $panelText('Palabra en español','Word in Spanish') ?><input name="words_es[]" maxlength="25" required></label>
                    <label><?= $panelText('Palabra en inglés','Word in English') ?><input name="words_en[]" maxlength="25" required></label>
                    <label><?= $panelText('Dibujo','Illustration') ?>
                        <select name="art[]" required>
                            <option value=""><?= $panelText('Elige un dibujo','Choose an illustration') ?></option>
                            <?php foreach ($bank as $unit): foreach ($unit['art'] as $j=>$art): ?>
                                <option value="<?= $art ?>"><?= $esc($unit['words'][(int)$panelEnglish][$j]) ?></option>
                            <?php endforeach; endforeach; ?>
                        </select>
                    </label>
                    <img alt="" hidden width="80" height="80" data-art="<?= $url('mochi/art/') ?>">
                </div>
            <?php endfor; ?>
            <button class="button" name="action" value="episode"><?= $panelText('Guardar video','Save video') ?></button>
        </form>
    </details>
</section>
<section class="section card" id="books">
    <h2><?= $panelText('Cuentacuentos','Story Time') ?></h2>
    <details>
        <summary><?= $panelText('Nuevo cuento','New story') ?></summary>
        <form method="post" action="<?= $panelForm ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
            <div class="fields">
                <label><?= $panelText('Título en español','Title in Spanish') ?><input name="book_es" required maxlength="90"></label>
                <label><?= $panelText('Título en inglés','Title in English') ?><input name="book_en" required maxlength="90"></label>
            </div>
            <p class="muted"><?= $panelText('De 4 a 8 hojas. Cada hoja reúne dos escenas y admite hasta 16 palabras por idioma.','4 to 8 pages. Each page has two scenes and up to 16 words per language.') ?></p>
            <div id="book-pages">
                <?php for ($i=0;$i<8;$i++): ?>
                <div class="fields">
                    <h4><?= $panelText('Hoja ','Page ') ?><?= intdiv($i,2)+1 ?> · <?= $panelText('Escena ','Scene ') ?><?= $i%2+1 ?></h4>
                    <label><?= $panelText('Español','Spanish') ?><textarea name="page_es[]" maxlength="150" required></textarea></label>
                    <label><?= $panelText('Inglés','English') ?><textarea name="page_en[]" maxlength="150" required></textarea></label>
                    <label><?= $panelText('Ilustración','Illustration') ?><input type="file" name="picture_<?= $i ?>" accept="image/png,image/jpeg,image/webp" required></label>
                </div>
                <?php endfor; ?>
            </div>
            <button type="button" id="add-page" class="button alt"><?= $panelText('Agregar hoja','Add page') ?></button>
            <button name="action" value="book" class="button"><?= $panelText('Guardar borrador','Save draft') ?></button>
        </form>
    </details>
    <?php foreach ($db->query("SELECT * FROM mochi_programs WHERE type='book' ORDER BY id DESC") as $row):
        $book=json_decode($row['data'],true,512,JSON_THROW_ON_ERROR); ?>
        <details>
            <summary><?= $esc($book['title'][(int)$panelEnglish]) ?> · <?= $row['approved']?$panelText('Publicado','Published'):$panelText('Borrador','Draft') ?></summary>
            <?php foreach ($book['pages'] as $page): ?>
                <img width="142" alt="" src="<?= $url('mochi-play?media='.$page['file']) ?>">
                <p><?= $esc($page['text'][(int)$panelEnglish]) ?> · <?= $esc($page['text'][(int)!$panelEnglish]) ?></p>
            <?php endforeach; ?>
            <?php if (!$row['approved']): ?>
                <form method="post" action="<?= $panelForm ?>">
                    <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                    <input type="hidden" name="book_id" value="<?= (int)$row['id'] ?>">
                    <button name="action" value="publish-book" class="button"><?= $panelText('Aprobar y publicar','Approve and publish') ?></button>
                </form>
            <?php endif; ?>
        </details>
    <?php endforeach; ?>
</section>
