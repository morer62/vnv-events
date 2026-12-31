<!doctype html>
<html lang="<?= $videoLanguage ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Mochi · <?= $esc($unit['title']) ?></title>
    <link rel="stylesheet" href="<?= $url('mochi/parents.css?v=family-02') ?>">
</head>
<body class="mochi-parent">
<main class="sheet">
    <button class="button" type="button" onclick="window.print()"><?= $panelText('Imprimir ficha','Print worksheet') ?></button>
    <h1>Mochi · <?= $esc($unit['title']) ?></h1>
    <p><?= $panelText('Señala un dibujo y di la palabra en español o en inglés.','Point to a picture and say the word in English or Spanish.') ?></p>
    <ul class="words">
        <?php foreach ($unit['items'] as $item): ?>
            <li>
                <span aria-hidden="true"><?= $esc($item['icon']) ?></span>
                <strong><?= $esc($item[$videoLanguage]) ?></strong>
                <span lang="<?= $panelEnglish?'es':'en' ?>"><?= $esc($item[$panelEnglish?'es':'en']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
    <ol class="days">
        <?php foreach ($unit['days'] as $day): ?>
            <li>
                <strong><?= $esc($day['title']) ?></strong>
                <?php if ($day['words']): ?>
                    <?php $words = array_column($unit['items'], $videoLanguage, 'en'); ?>
                    <span> · <?= $esc(implode(', ', array_map(static fn($v) => $words[$v], $day['words']))) ?></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</main>
</body>
</html>
