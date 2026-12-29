<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Mochi · <?= $esc($unit['title']) ?></title>
    <link rel="stylesheet" href="<?= $url('mochi/parents.css?v=family-02') ?>">
</head>
<body class="mochi-parent">
<main class="sheet">
    <button class="button" type="button" onclick="window.print()">Imprimir ficha</button>
    <h1>Mochi · <?= $esc($unit['title']) ?></h1>
    <p>Señala un dibujo y di la palabra en español o en inglés.</p>
    <ul class="words">
        <?php foreach ($unit['items'] as $item): ?>
            <li>
                <span aria-hidden="true"><?= $esc($item['icon']) ?></span>
                <strong lang="en"><?= $esc($item['en']) ?></strong>
                <?= $esc($item['es']) ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <ol class="days">
        <?php foreach ($unit['days'] as $day): ?>
            <li>
                <strong><?= $esc($day['title']) ?></strong>
                <?php if ($day['words']): ?>
                    <?php $esWords = array_column($unit['items'], 'es', 'en'); ?>
                    <span> · <?= $esc(implode(', ', array_map(static fn($v) => $esWords[$v], $day['words']))) ?></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</main>
</body>
</html>
