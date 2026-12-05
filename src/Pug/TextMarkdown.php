<?php

namespace Tualo\Office\PugTexts\Pug;

use League\CommonMark\CommonMarkConverter;
use Tualo\Office\PUG\IPUGFunction;

class TextMarkdown implements IPUGFunction
{
    public static function register(): array
    {
        return ['pug_name' => 'textMarkdown', 'function' => self::get(...)];
    }

    public static function get(string $path, array $replacements = []): string
    {
        return self::render(strtr(Text::get($path), $replacements));
    }

    public static function render(string $value): string
    {
        static $converter;
        $converter ??= new CommonMarkConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);
        return $converter->convert($value)->getContent();
    }
}
