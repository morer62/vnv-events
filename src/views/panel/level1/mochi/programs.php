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
