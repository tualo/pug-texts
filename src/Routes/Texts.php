<?php

namespace Tualo\Office\PugTexts\Routes;

use InvalidArgumentException;
use JsonException;
use RuntimeException;
use Tualo\Office\Basic\Route;
use Tualo\Office\Basic\RouteWrapper;
use Tualo\Office\Basic\TualoApplication as App;
use Tualo\Office\DS\DSTable;
use Tualo\Office\DSX\Read\AccessControl;
use Tualo\Office\PugTexts\Scopes\ReadScope;
use Tualo\Office\PugTexts\Scopes\WriteScope;
use Tualo\Office\PugTexts\TextPath;

class Texts extends RouteWrapper
{
    private const TABLE = 'pug_texts';

    public static function scope(): string
    {
        return ReadScope::identifier();
    }

    public static function register()
    {
        Route::add('/jspugtexts/Editor\.js', function () {
            App::contenttype('application/javascript');
            App::etagFile(dirname(__DIR__) . '/js/lazy/Editor.js', true);
            Route::$finished = true;
        }, ['get'], true, [], self::scope());

        Route::add('/pugtexts/texts', function () {
            self::respond(function () {
                $db = App::get('session')->getDB();
                $access = new AccessControl($db);
                if (!$access->canRead(self::TABLE)) {
                    return self::forbidden();
                }
                $table = new DSTable($db, self::TABLE);
                if (isset($_GET['path'])) {
                    $path = TextPath::validate($_GET['path']);
                    $rows = $table->filter('path', 'eq', $path)->limit(1)->get();
                    self::assertRead($table);
                    if ($rows === []) {
                        http_response_code(404);
                        return ['success' => false, 'msg' => 'Textschlüssel nicht gefunden.'];
                    }
                    return ['content' => $rows[0]['content']];
                }

                $paths = [];
                $size = 250;
                $table->limit($size)->sort('path', 'ASC');
                do {
                    $rows = $table->start(count($paths))->get();
                    self::assertRead($table);
                    array_push($paths, ...array_column($rows, 'path'));
                } while (count($rows) === $size);
                $writeScope = Route::canAccessByScope(WriteScope::identifier());
                return [
                    'paths' => $paths,
                    'canWrite' => $writeScope && $access->can(self::TABLE, 'write'),
                    'canAppend' => $writeScope && $access->can(self::TABLE, 'append'),
                ];
            });
        }, ['get'], true, [], self::scope());

        Route::add('/pugtexts/save', function () {
            self::respond(function () {
                if (!Route::canAccessByScope(ReadScope::identifier())) {
                    return self::forbidden();
                }
                if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
                    throw new InvalidArgumentException('JSON-Anfrage erwartet.');
                }
                $body = file_get_contents('php://input', false, null, 0, 2097153);
                if ($body === false || strlen($body) > 2097152) {
                    throw new InvalidArgumentException('Die Anfrage ist zu groß.');
                }
                $input = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
                $path = TextPath::validate($input['path'] ?? null);
                $content = $input['content'] ?? null;
                $create = $input['create'] ?? null;
                if (!is_string($content) || !is_bool($create)) {
                    throw new InvalidArgumentException('Text und Bearbeitungsmodus fehlen.');
                }

                $db = App::get('session')->getDB();
                $access = new AccessControl($db);
                if (!$access->canRead(self::TABLE) || !$access->can(self::TABLE, $create ? 'append' : 'write')) {
                    return self::forbidden();
                }
                $table = new DSTable($db, self::TABLE);
                $record = ['path' => $path, 'content' => $content];
                if ($create) {
                    $result = $table->insert($record, ['update' => false]);
                } else {
                    $rows = $table->filter('path', 'eq', $path)->limit(1)->get();
                    self::assertRead($table);
                    if ($rows === []) {
                        http_response_code(404);
                        return ['success' => false, 'msg' => 'Textschlüssel nicht gefunden.'];
                    }
                    $result = $table->update(['__id' => $rows[0]['__id'], 'content' => $content]);
                }
                if ($result === false || $table->error()) {
                    throw new RuntimeException($table->errorMessage() ?: 'Der Text konnte nicht gespeichert werden.');
                }
                return [];
            });
        }, ['post'], true, [], WriteScope::identifier());
    }

    private static function forbidden(): array
    {
        http_response_code(403);
        return ['success' => false, 'msg' => 'Keine Berechtigung für Pug-Texte.'];
    }

    private static function assertRead(DSTable $table): void
    {
        if ($table->error()) {
            throw new RuntimeException($table->errorMessage());
        }
    }

    private static function respond(callable $action): void
    {
        App::contenttype('application/json');
        header('Cache-Control: no-store');
        try {
            $data = $action() + ['success' => true];
        } catch (InvalidArgumentException | JsonException $e) {
            http_response_code(400);
            $data = ['success' => false, 'msg' => $e->getMessage()];
        } catch (RuntimeException $e) {
            http_response_code(500);
            App::logger('PugTexts')->error('Bearbeitung fehlgeschlagen: ' . $e->getMessage());
            $data = ['success' => false, 'msg' => 'Der Textzugriff ist fehlgeschlagen. Prüfen Sie die DS-Rechte und das Serverprotokoll.'];
        }
        foreach ($data as $key => $value) {
            App::result($key, $value);
        }
    }
}
