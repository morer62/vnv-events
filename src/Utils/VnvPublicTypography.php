<?php

namespace App\Utils;

final class VnvPublicTypography
{
    private const ORNAMENTS = '/[\x{1F000}-\x{1FAFF}\x{2300}-\x{23FF}\x{25A0}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0E}\x{FE0F}\x{200D}\x{20E3}]/u';
    private const ARROW = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17 17 7M7 7h10v10"/></svg>';

    public static function cleanHtml(string $html, string $pageUrl = ''): string
    {
        $path = rtrim((string)parse_url($pageUrl, PHP_URL_PATH), '/');
        $isStudio = in_array($path, ['/vnv-sessions', '/podcasts'], true);
        $insideH1 = false;
        $nodes = '~<!--.*?-->|<(script|style|svg|textarea|select|title)\b[^>]*>.*?</\1\s*>|<(?:"[^"]*"|\'[^\']*\'|[^\'">])*>|[^<]+~isu';
        return preg_replace_callback($nodes, static function (array $match) use ($isStudio, &$insideH1): string {
            $node = $match[0];
            if (preg_match('/^<title\b/i', $node)) {
                $node = preg_replace('/&amp;(?:amp;)+/i', '&amp;', self::normalizeCopy($node)) ?? $node;
            }
            if (preg_match('/^<(title|select)\b/i', $node)) {
                return preg_replace(self::ORNAMENTS, '', $node) ?? $node;
            }
            if (preg_match('/^<\/?h1\b/i', $node)) {
                $insideH1 = $node[1] !== '/';
            }
            if (preg_match('/^<meta\b/i', $node)) {
                return self::cleanMeta($node, $isStudio);
            }
            if (preg_match('/^<a\b/i', $node)) {
                $node = str_replace(
                    ['https://maps.google.com/?q=10258+NW+47th+St+Sunrise+FL+33351', 'href="https://maps.app.goo.gl/"', "href='https://maps.app.goo.gl/'"],
                    ['https://maps.app.goo.gl/XE7zewaukQPHUwbFA', 'href="https://maps.app.goo.gl/XE7zewaukQPHUwbFA"', "href='https://maps.app.goo.gl/XE7zewaukQPHUwbFA'"],
                    $node
                );
            }
            if (str_starts_with($node, '<')) {
                return str_replace('tel:+13052042547', 'tel:+13052045427', $node);
            }
            if (!$insideH1) {
                $node = self::normalizeCopy($node);
            }
            $node = preg_replace_callback('/&#(?:x[0-9a-f]+|\d+);/i', static function (array $entity): string {
                $character = html_entity_decode($entity[0], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                return preg_match(self::ORNAMENTS, $character) || preg_match('/[\x{2190}-\x{21FF}]/u', $character)
                    ? $character : $entity[0];
            }, $node) ?? $node;
            $node = preg_replace(self::ORNAMENTS, '', $node) ?? $node;
            return preg_replace('/[\x{2190}-\x{21FF}]/u', ' ' . self::ARROW, $node) ?? $node;
        }, $html) ?? $html;
    }

    private static function cleanMeta(string $tag, bool $isStudio): string
    {
        if (!preg_match('/\b(?:name|property)\s*=\s*([\x22\x27])(keywords|description|og:title|og:description|twitter:title|twitter:description)\1/i', $tag, $match)) {
            return $tag;
        }

        $property = strtolower($match[2]);
        return preg_replace_callback('/(\bcontent\s*=\s*)([\x22\x27])(.*?)\2/is', static function (array $parts) use ($property, $isStudio): string {
            $value = html_entity_decode($parts[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($property === 'keywords') {
                $keywords = array_map('trim', explode(',', $value));
                $keywords = array_filter($keywords, static fn (string $keyword): bool =>
                    $keyword !== ''
                    && stripos($keyword, 'Avomeal') === false
                    && ($isStudio || stripos($keyword, 'VNV Studio') === false)
                );
                $value = implode(', ', $keywords);
            } elseif (str_ends_with($property, ':title')) {
                $value = preg_replace('/&(?:amp;)+/i', '&', $value) ?? $value;
            }

            return $parts[1] . $parts[2] . htmlspecialchars(self::normalizeCopy($value), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . $parts[2];
        }, $tag, 1) ?? $tag;
    }

    private static function normalizeCopy(string $text): string
    {
        $text = preg_replace('/\bDJ\b/i', 'DJ', $text) ?? $text;
        $text = preg_replace('/\bdjs\b/i', 'DJs', $text) ?? $text;
        $text = preg_replace_callback('/\bdecor\b/i', static fn (array $match): string =>
            $match[0] === 'DECOR' ? 'DÉCOR' : ($match[0][0] === 'D' ? 'Décor' : 'décor'), $text) ?? $text;
        $text = preg_replace('/\bGourmet\s+to[\s-]+go\b/i', 'Gourmet To Go', $text) ?? $text;
        $text = preg_replace('/\b(?:(?:close to|nearly|around|about|approximately|roughly)\s+)?200\+?\s+events\s+(?:annually|per year|a year)\b/i', '200+ events a year', $text) ?? $text;
        return preg_replace('/(?:\+1[\s.-]*)?(?:\(305\)\s*|305[\s.-]*)204[\s.-]*2547\b/', '305-204-5427', $text) ?? $text;
    }
}
