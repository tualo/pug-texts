<?php

namespace Tualo\Office\PugTexts\Commands;

use RuntimeException;
use Tualo\Office\Basic\CommandLineInstallSQL;
use Tualo\Office\Basic\ICommandline;
use Tualo\Office\Basic\MYSQL\Database;

class Install extends CommandLineInstallSQL implements ICommandline
{
    public static $shortName = 'pug-texts';
    public static $files = ['pug_texts' => 'install Pug texts and DS metadata'];

    public static function getDir(): string
    {
        return dirname(__DIR__);
    }

    public static function exitOnError(): bool
    {
        return true;
    }

    public static function install(Database $db): void
    {
        $sql = file_get_contents(self::getDir() . '/sql/pug_texts.sql');
        if ($sql === false) {
            throw new RuntimeException('Die SQL-Installation für Pug-Texte fehlt.');
        }
        foreach ($db->explode_by_delimiter($sql) as $statement) {
            if (trim($statement) === '') {
                continue;
            }
            if ($db->execute($statement) !== true) {
                throw new RuntimeException('Die Pug-Texte konnten nicht eingerichtet werden.');
            }
            $db->moreResults();
        }
    }
}
