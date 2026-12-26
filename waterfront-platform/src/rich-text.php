<?php declare(strict_types=1);

// Store plain text, not HTML. Old descriptions and bios can be edited in place.
function wfRich(string $text): string
{
    $paragraphs = [];
    $lines = [];
    $items = [];
    $flush = static function () use (&$paragraphs, &$lines, &$items): void {
        if ($lines) $paragraphs[] = '<p>'.implode('<br>', $lines).'</p>';
        if ($items) $paragraphs[] = '<ul><li>'.implode('</li><li>', $items).'</li></ul>';
        $lines = $items = [];
    };
    foreach (preg_split('/\R/u', $text) ?: [] as $line) {
        $line = trim($line);
        if ($line === '') { $flush(); continue; }
        $bullet = str_starts_with($line, '- ');
        if (($bullet && $lines) || (!$bullet && $items)) $flush();
        $escaped = htmlspecialchars($bullet ? substr($line, 2) : $line, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $formatted = preg_replace_callback('/\*\*([^*]+)\*\*|\*([^*]+)\*/u',
            static fn(array $match): string => isset($match[2]) ? '<em>'.$match[2].'</em>' : '<strong>'.$match[1].'</strong>',
            $escaped) ?? $escaped;
        if ($bullet) $items[] = $formatted;
        else $lines[] = $formatted;
    }
    $flush();
    return implode('', $paragraphs);
}

function wfSponsorEditor(string $value, string $label='About your business'): void
{
    wfEditor('description', $value, Sponsors::DESCRIPTION_LIMIT, 4, true, $label, showCount: true);
}

function wfEditor(string $name, string $value, int $max, int $rows=4, bool $required=false, string $label='Description', bool $showCount=false): void
{
    $id = 'wf-text-'.bin2hex(random_bytes(6));
    ?>
    <div class="wf-rich-editor" data-wf-editor>
        <?php if ($showCount): ?>
        <div class="wf-rich-heading">
            <label for="<?= $id ?>"><?= h($label) ?></label>
            <span id="<?= $id ?>-count" data-wf-count>Up to <?= number_format($max) ?> characters</span>
        </div>
        <?php endif; ?>
        <div class="wf-rich-bar" role="group" aria-label="Text formatting" hidden>
            <button type="button" data-wf-format="bold" aria-label="Bold"><strong>B</strong></button>
            <button type="button" data-wf-format="italic" aria-label="Italic"><em>I</em></button>
            <button type="button" data-wf-format="list" aria-label="Bullet list">• List</button>
            <button type="button" data-wf-format="preview" aria-controls="<?= $id ?>-preview" aria-expanded="false">Preview</button>
        </div>
        <textarea id="<?= $id ?>" aria-label="<?= h($label) ?>" name="<?= h($name) ?>" maxlength="<?= $max ?>" rows="<?= $rows ?>"<?= $required?' required':'' ?><?php if ($showCount): ?> aria-describedby="<?= $id ?>-count"<?php endif; ?>><?= h($value) ?></textarea>
        <div class="wf-rich-preview wf-rich" id="<?= $id ?>-preview" hidden></div>
    </div>
    <?php
}
