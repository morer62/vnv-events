<?php

namespace App\Utils;

final class VnvPublicTypography
{
    private const ORNAMENTS = '/[\x{1F000}-\x{1FAFF}\x{2300}-\x{23FF}\x{25A0}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0E}\x{FE0F}\x{200D}\x{20E3}]/u';
    private const ARROW = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17 17 7M7 7h10v10"/></svg>';

    public static function cleanHtml(string $html): string
    {
        $nodes = '~<!--.*?-->|<(script|style|svg|textarea|select|title)\b[^>]*>.*?</\1\s*>|<(?:"[^"]*"|\'[^\']*\'|[^\'">])*>|[^<]+~isu';
        return preg_replace_callback($nodes, static function (array $match): string {
            $node = $match[0];
            if (preg_match('/^<(title|select)\b/i', $node)) {
                return preg_replace(self::ORNAMENTS, '', $node) ?? $node;
            }
            if (str_starts_with($node, '<')) {
                return $node;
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
}
