<?php
use App\Services\MochiFamilyService;
use App\Services\MochiPlaySite;

if (!MochiFamilyService::enabled()) return;
$mochiEnglish = $panelEnglish ?? (($language ?? 'en') === 'en');
$mochiLocale = $mochiEnglish ? 'en' : 'es';
$mochiLinks = [
    'privacy' => $mochiEnglish ? 'Privacy' : 'Privacidad',
    'support' => $mochiEnglish ? 'Support' : 'Ayuda',
];
if (empty($admin) && !isset($_SESSION['mochi_solo']['child_id'])) {
    $mochiLinks['delete'] = $mochiEnglish ? 'Delete family account' : 'Eliminar cuenta familiar';
}
?>
<nav class="switch" aria-label="<?= $mochiEnglish ? 'Family information' : 'Información para familias' ?>">
    <?php foreach ($mochiLinks as $mochiKey => $mochiLabel): ?>
        <a href="<?= htmlspecialchars(MochiPlaySite::path("login?lang=$mochiLocale&info=$mochiKey"), ENT_QUOTES, 'UTF-8') ?>"><?= $mochiLabel ?></a>
    <?php endforeach; ?>
</nav>
