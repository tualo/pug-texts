<?php

namespace Tualo\Office\PugTexts\Scopes;

use Tualo\Office\Basic\Scope;

class ReadScope extends Scope
{
    protected static string $identifier = 'pugtexts.read';
    protected static array $name = ['EN' => 'View Pug texts', 'DE' => 'Pug-Texte ansehen'];
    protected static array $description = [
        'EN' => 'Browse and read Pug texts in the editor.',
        'DE' => 'Pug-Texte im Editor suchen und lesen.',
    ];
}
