<?php

namespace Tualo\Office\PugTexts\Pug;

use InvalidArgumentException;
use RuntimeException;
use Tualo\Office\Basic\TualoApplication as App;
use Tualo\Office\PUG\IPUGFunction;
use Tualo\Office\PugTexts\TextPath;

class Text implements IPUGFunction
{
    public static function register(): array
    {
        return ['pug_name' => 'text', 'function' => self::get(...)];
    }

    public static function get(string $path, string $format = 'plain'): string
    {
        $path = TextPath::validate($path);
        $db = App::get('session')->getDB();
        $row = $db->singleRow('select content from pug_texts where path={path}', ['path' => $path]);
        if ($row === false) {
            App::logger('PugTexts')->warning('Pug-Text nicht gefunden.', ['path' => $path]);
        }
        $value = $row === false ? "$path not defined" : $row['content'];
        return match ($format) {
            'plain' => $value,
            'markdown' => TextMarkdown::render($value),
            'url' => $row === false ? '#' : self::url($value),
            default => throw new InvalidArgumentException('Unbekanntes Ausgabeformat für einen Pug-Text.'),
        };
    }

    private static function url(string $value): string
    {
        $value = trim($value);
        if (preg_match('~[\x00-\x20\x7f\\\\]~', $value)
            || (preg_match('~\A[a-z][a-z0-9+.-]*:~i', $value) && !preg_match('~\Ahttps?://~i', $value))) {
            throw new RuntimeException('Der Pug-Text enthält keine zulässige URL.');
        }
        return $value;
    }
}
