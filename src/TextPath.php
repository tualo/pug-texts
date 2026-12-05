<?php

namespace Tualo\Office\PugTexts;

use InvalidArgumentException;

final class TextPath
{
    public static function validate(mixed $path): string
    {
        if (!is_string($path) || strlen($path) > 255 || !preg_match('~\A[A-Za-z0-9_%-][A-Za-z0-9_.%-]*(?:/[A-Za-z0-9_%-][A-Za-z0-9_.%-]*)*\z~', $path)) {
            throw new InvalidArgumentException('Ungültiger Textschlüssel. Verwenden Sie einen Pfad wie onlinevote/ballotpaper/submitbutton.');
        }
        return $path;
    }
}
