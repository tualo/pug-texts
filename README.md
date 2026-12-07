# Pug-Texte

Ein Text pro Schlüssel und Mandant. Die Segmente eines Schlüssels,
zum Beispiel `onlinevote/ballotpaper/submitbutton`, bilden die Ordner im
TreeGrid. Ein Schlüssel kann auch Elternknoten eines anderen Schlüssels sein.

```sh
composer require tualo/pug-texts
./tm install-sql-pug-texts --client <mandant>
./tm install-sql-bsc-scopes --client <mandant>
```

Danach mit `./tm compile --client <mandant>` die Anwendungsoberfläche
kompilieren und `#pugtexts` öffnen. Der DS-Standardlink `#ds/pug_texts`
öffnet dagegen die normale Tabellenansicht. Falls diese nach einer älteren
Installation beim Öffnen fehlschlägt, `install-sql-pug-texts` erneut ausführen
und danach neu kompilieren. Der Installer ergänzt die fehlenden DS-Labels,
ohne vorhandene Texte oder Labels zu überschreiben.

In der Baumansicht kann nach dem Schlüssel gesucht werden. Ein
Doppelklick öffnet den Text; `Neu` legt einen weiteren Schlüssel an.

Für den Editor wird der Scope `pugtexts.read` benötigt; zum Speichern
zusätzlich `pugtexts.write`. DS prüft außerdem die Tabellenrechte für
`pug_texts` (`read`, `append`, `write`). Das Setup hinterlegt sie für
`administration`, nicht für `_default_`. Wer auf die generische
DS-Oberfläche zugreift, unterliegt deren eigenen Scopes und DS-Rechten.

```pug
button(type="submit")= text('onlinevote/ballotpaper/submitbutton')
div !{textMarkdown('onlinevote/login/form-hint')}
```

`text(pfad)` liefert Klartext; in Pug mit `=` oder `#{...}` maskieren.
`text(pfad, 'markdown')` bzw. `textMarkdown(pfad)` rendert Markdown ohne
eingebettetes HTML und ohne unsichere Links. Die Funktion heißt
`textMarkdown`, weil `markdown()` in Pug bereits beliebigen Markdown-Inhalt
rendert. Für Links aus der Datenbank verhindert `text(pfad, 'url')`
unsichere URL-Schemata. Fehlende Schlüssel werden protokolliert.
# pug-texts
