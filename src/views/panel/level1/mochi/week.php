<?php
// Included only after the parent dashboard has authenticated the adult.
if (!isset($user, $esc)) {
    http_response_code(403);
    exit;
}

$weekDays = [];
$englishTasks = [
    1=>'Point to the fruit and say “The apple and the banana.”',
    2=>'Choose a cup and say “The cup is blue.”',
    3=>'Make the gesture and say “I want to drink water.”',
    4=>'Ask for something you like by saying “I want bread, please.”',
    5=>'Compare two cups and say “I want the big cup.”',
    6=>'Set the table and say “The spoon is on the table.”',
    7=>'Pack the basket and say “We’re bringing fruit to the picnic.”',
];
$weekPath = dirname(__DIR__, 5) . '/content/mochi/week-01.json';
try {
    if (is_readable($weekPath)) {
        $week = json_decode(file_get_contents($weekPath), true, 12, JSON_THROW_ON_ERROR);
        $weekDays = is_array($week['days'] ?? null) ? $week['days'] : [];
    }
} catch (Throwable $e) {
    error_log('[Mochi weekly vocabulary] ' . get_class($e));
}
?>
<section id="week-words" class="section card" aria-labelledby="week-words-heading">
    <h2 id="week-words-heading"><?= $panelText('Palabras de la semana','Words of the week') ?></h2>
    <?php if (!$weekDays): ?>
        <p class="muted"><?= $panelText('La guía no está disponible en este momento. Inténtalo más tarde.','The guide is unavailable right now. Please try again later.') ?></p>
    <?php else: ?>
        <p class="muted"><?= $panelText('Abre un día para practicar en español. El inglés es una referencia para adultos.','Open a day to practice in English. The Spanish words are there for reference.') ?></p>
        <?php foreach ($weekDays as $day): ?>
            <details>
                <summary><?= $panelText('Día','Day') ?> <?= (int)$day['day'] ?> · <?= $esc($unit['days'][$day['day']-1]['title']) ?></summary>
                <p><strong><?= $panelText('Práctica','Practice') ?></strong> <?= $esc($panelEnglish?$englishTasks[$day['day']]:$day['task']) ?></p>
                <ul>
                    <?php foreach ($day['words'] as $word): ?>
                        <li>
                            <span aria-hidden="true"><?= $esc($word['icon']) ?></span>
                            <strong><?= $esc($word[$videoLanguage]) ?></strong>
                            <span lang="<?= $panelEnglish?'es':'en' ?>"><?= $esc($word[$panelEnglish?'es':'en']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </details>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
