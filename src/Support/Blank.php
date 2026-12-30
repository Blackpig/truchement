<?php

namespace BlackpigCreatif\Truchement\Support;

final class Blank
{
    private const string MEDIA_TAGS = '<img><iframe><video><audio><embed><object>';

    // An empty RichEditor dehydrates to "<p></p>" and similar markup, which must count as missing.
    public static function check(mixed $value): bool
    {
        if (! is_string($value)) {
            return blank($value);
        }

        $text = html_entity_decode(strip_tags($value, self::MEDIA_TAGS), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_match('/^[\s\x{00A0}\x{200B}\x{FEFF}]*$/u', $text) === 1;
    }
}
