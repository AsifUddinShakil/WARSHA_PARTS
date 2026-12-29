<?php

namespace App\Support;

use Illuminate\Support\Facades\Lang;

class UiTranslator
{
    /**
     * @return array<string, string>
     */
    public static function dictionary(): array
    {
        $dictionary = Lang::get('ui', [], 'ar');

        return is_array($dictionary) ? $dictionary : [];
    }

    public static function translate(string $text): string
    {
        if (app()->getLocale() !== 'ar') {
            return $text;
        }

        return static::translateText($text, static::dictionary());
    }

    public static function translateHtml(string $html): string
    {
        if (app()->getLocale() !== 'ar') {
            return $html;
        }

        $dictionary = static::dictionary();
        $protected = [];

        $html = preg_replace_callback('/<(script|style|svg)\b[^>]*>[\s\S]*?<\/\1>/i', function (array $match) use (&$protected): string {
            $placeholder = "\x00WPSAFE".count($protected)."\x00";
            $protected[$placeholder] = $match[0];

            return $placeholder;
        }, $html) ?? $html;

        $html = preg_replace_callback('/>([^<]+)</', function (array $match) use ($dictionary): string {
            return '>'.static::translateText($match[1], $dictionary).'<';
        }, $html) ?? $html;

        $html = preg_replace_callback('/\b(placeholder|title|aria-label|alt)="([^"]*)"/i', function (array $match) use ($dictionary): string {
            $value = trim($match[2]);
            $translated = static::translateText($value, $dictionary);

            return $match[1].'="'.$translated.'"';
        }, $html) ?? $html;

        return strtr($html, $protected);
    }

    /**
     * @param  array<string, string>  $dictionary
     */
    private static function translateText(string $text, array $dictionary): string
    {
        $trimmed = trim($text);

        if ($trimmed === '' || ! preg_match('/[A-Za-z]/', $trimmed)) {
            return $text;
        }

        if (isset($dictionary[$trimmed])) {
            return static::withSurroundingWhitespace($text, $trimmed, $dictionary[$trimmed]);
        }

        $decoded = html_entity_decode($trimmed, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($decoded !== $trimmed && isset($dictionary[$decoded])) {
            return static::withSurroundingWhitespace($text, $trimmed, $dictionary[$decoded]);
        }

        if (preg_match('/^(\d+|\d+%)\s+(.+)$/', $trimmed, $matches) && isset($dictionary[$matches[2]])) {
            return static::withSurroundingWhitespace($text, $trimmed, $matches[1].' '.$dictionary[$matches[2]]);
        }

        if (str_contains($trimmed, ' · ')) {
            $segments = array_map(
                fn (string $segment): string => static::translateText($segment, $dictionary),
                explode(' · ', $trimmed),
            );

            return static::withSurroundingWhitespace($text, $trimmed, implode(' · ', $segments));
        }

        if (preg_match('/^(.+?)\s+(\d+)$/', $trimmed, $matches) && isset($dictionary[$matches[1]])) {
            return static::withSurroundingWhitespace($text, $trimmed, $dictionary[$matches[1]].' '.$matches[2]);
        }

        $longestPrefix = null;
        foreach ($dictionary as $key => $value) {
            if (str_ends_with($key, ' ') && str_starts_with($trimmed, $key) && ($longestPrefix === null || strlen($key) > strlen($longestPrefix))) {
                $longestPrefix = $key;
            }
        }

        if ($longestPrefix !== null) {
            return static::withSurroundingWhitespace($text, $trimmed, $dictionary[$longestPrefix].substr($trimmed, strlen($longestPrefix)));
        }

        return $text;
    }

    /**
     * @param  array<string, string>  $dictionary
     */
    private static function withSurroundingWhitespace(string $original, string $trimmed, string $translated): string
    {
        $leading = substr($original, 0, strpos($original, $trimmed));
        $trailing = substr($original, strpos($original, $trimmed) + strlen($trimmed));

        return $leading.$translated.$trailing;
    }
}
