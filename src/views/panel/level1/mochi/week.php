<?php
// Included only after the parent dashboard has authenticated the adult.
if (!isset($user, $esc)) {
    http_response_code(403);
    exit;
}

$weekDays = [];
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
<section id="week-words" class="section card" lang="es" aria-labelledby="week-words-heading">
    <h2 id="week-words-heading">Palabras de la semana</h2>
    <?php if (!$weekDays): ?>
        <p class="muted">La guía no está disponible en este momento. Inténtalo más tarde.</p>
    <?php else: ?>
        <p class="muted">Abre un día para practicar en español. El inglés es una referencia para adultos.</p>
        <?php foreach ($weekDays as $day): ?>
            <details>
                <summary>Día <?= (int)$day['day'] ?> · <?= $esc($day['title']) ?></summary>
                <p><strong>Práctica:</strong> <?= $esc($day['task']) ?></p>
                <ul>
                    <?php foreach ($day['words'] as $word): ?>
                        <li>
                            <span aria-hidden="true"><?= $esc($word['icon']) ?></span>
                            <strong><?= $esc($word['es']) ?></strong>
                            <span lang="en"><?= $esc($word['en']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </details>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
