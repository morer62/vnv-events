<section class="section card" id="programs">
    <h2>Videos de la semana</h2>
    <?php
        $db = (new \App\Repositories\Connection())->pdo();
        $count = (int)$db->query("SELECT count(*) FROM mochi_programs WHERE type='episode'")->fetchColumn();
        $bank = \App\Services\MochiPrograms::episodes();
    ?>
    <p>Semana <?= 3+intdiv($count,5) ?> · <?= $count%5 ?> de 5 videos. La semana se abre al completar los cinco videos anteriores.</p>
    <details>
        <summary>Agregar video</summary>
        <form method="post" action="<?= $panel ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
            <label>Video MP4 · 2 a 3 minutos<input required type="file" name="film" accept="video/mp4"></label>
            <?php foreach (['es'=>'Español','en'=>'English'] as $lang=>$label): ?>
                <div class="fields">
                    <label>Título · <?= $label ?><input required name="title_<?= $lang ?>" maxlength="90"></label>
                    <label>Frase · <?= $label ?><input required name="phrase_<?= $lang ?>" maxlength="90"></label>
                </div>
            <?php endforeach; ?>
            <?php for ($i=0;$i<5;$i++): ?>
                <div class="fields">
                    <label>Palabra en español<input name="words_es[]" maxlength="25" required></label>
                    <label>Word in English<input name="words_en[]" maxlength="25" required></label>
                    <label>Dibujo
                        <select name="art[]" required>
                            <option value="">Elige un dibujo</option>
                            <?php foreach ($bank as $unit): foreach ($unit['art'] as $j=>$art): ?>
                                <option value="<?= $art ?>"><?= $esc($unit['words'][0][$j]) ?></option>
                            <?php endforeach; endforeach; ?>
                        </select>
                    </label>
                    <img alt="" hidden width="80" height="80" data-art="<?= $url('mochi/art/') ?>">
                </div>
            <?php endfor; ?>
            <button class="button" name="action" value="episode">Guardar video</button>
        </form>
    </details>
</section>
<section class="section card" id="books">
    <h2>Cuentacuentos</h2>
    <details>
        <summary>Nuevo cuento</summary>
        <form method="post" action="<?= $panel ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
            <div class="fields">
                <label>Título en español<input name="book_es" required maxlength="90"></label>
                <label>Title in English<input name="book_en" required maxlength="90"></label>
            </div>
            <p class="muted">De 4 a 8 hojas. Cada hoja reúne dos escenas y admite hasta 16 palabras por idioma.</p>
            <div id="book-pages">
                <?php for ($i=0;$i<8;$i++): ?>
                <div class="fields">
                    <h4>Hoja <?= intdiv($i,2)+1 ?> · Escena <?= $i%2+1 ?></h4>
                    <label>Español<textarea name="page_es[]" maxlength="150" required></textarea></label>
                    <label>English<textarea name="page_en[]" maxlength="150" required></textarea></label>
                    <label>Ilustración<input type="file" name="picture_<?= $i ?>" accept="image/png,image/jpeg,image/webp" required></label>
                </div>
                <?php endfor; ?>
            </div>
            <button type="button" id="add-page" class="button alt">Agregar hoja</button>
            <button name="action" value="book" class="button">Guardar borrador</button>
        </form>
    </details>
    <?php foreach ($db->query("SELECT * FROM mochi_programs WHERE type='book' ORDER BY id DESC") as $row):
        $book=json_decode($row['data'],true,512,JSON_THROW_ON_ERROR); ?>
        <details>
            <summary><?= $esc($book['title'][0]) ?> · <?= $row['approved']?'Publicado':'Borrador' ?></summary>
            <?php foreach ($book['pages'] as $page): ?>
                <img width="142" alt="" src="<?= $url('mochi-play?media='.$page['file']) ?>">
                <p><?= $esc($page['text'][0]) ?> · <?= $esc($page['text'][1]) ?></p>
            <?php endforeach; ?>
            <?php if (!$row['approved']): ?>
                <form method="post" action="<?= $panel ?>">
                    <input type="hidden" name="csrf" value="<?= $esc($csrf) ?>">
                    <input type="hidden" name="book_id" value="<?= (int)$row['id'] ?>">
                    <button name="action" value="publish-book" class="button">Aprobar y publicar</button>
                </form>
            <?php endif; ?>
        </details>
    <?php endforeach; ?>
</section>
