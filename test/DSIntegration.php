<?php

// Run only on an empty test schema with the DS installer routines and
// Onlinevote's wm_texts table installed.
require $argv[1];

use Tualo\Office\Basic\MYSQL\Database;
use Tualo\Office\DS\DSTable;
use Tualo\Office\OnlineVoteBasicPug\LegacyTexts;
use Tualo\Office\PugTexts\Commands\Install;

$name = getenv('PUG_TEXTS_TEST_DB');
if (!is_string($name) || !str_starts_with($name, 'pugtexts_check_')) {
    throw new RuntimeException('An isolated pugtexts_check_* test schema is required.');
}
$db = new Database($name, (string) getenv('PUG_TEXTS_TEST_PASSWORD'), $name, '127.0.0.1');

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

Install::install($db);
$db->direct("insert into wm_texts (id,value_plain,value_html) values
    ('ballotpaper_submit_button','Absenden',NULL),('custom_key',NULL,'**Custom**'),
    ('validvote_singular','%max, %checkcount',NULL)");
LegacyTexts::migrate($db);
expect(count($db->direct('select path from pug_texts')) === 3, 'Unexpected number of imported texts.');
expect($db->singleValue("select content from pug_texts where path='onlinevote/legacy/custom_key'", [], 'content') === '**Custom**', 'Unmapped legacy text was lost.');

$path = 'onlinevote/ballotpaper/submitbutton';
$table = new DSTable($db, 'pug_texts');
$rows = $table->filter('path', 'eq', $path)->limit(1)->get();
expect(!$table->error(), $table->errorMessage());
expect(($rows[0]['content'] ?? null) === 'Absenden', 'Wrong DS read result.');
expect($table->update(['__id' => $rows[0]['__id'], 'content' => 'Neu']) !== false, $table->errorMessage());
expect($table->insert(['path' => 'editor/new', 'content' => 'Beispiel'], ['update' => false]) !== false, $table->errorMessage());

Install::install($db);
LegacyTexts::migrate($db);
expect($db->singleValue('select content from pug_texts where path={path}', ['path' => $path], 'content') === 'Neu', 'The second import overwrote a text edit.');
expect(count($db->direct('select path from pug_texts')) === 4, 'Unexpected row count after import and creation.');
echo "PASS: DS read, write and create; non-destructive Onlinevote text migration.\n";
