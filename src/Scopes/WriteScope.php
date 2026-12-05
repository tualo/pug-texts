<?php

namespace Tualo\Office\PugTexts\Scopes;

use Tualo\Office\Basic\Scope;

class WriteScope extends Scope
{
    protected static string $identifier = 'pugtexts.write';
    protected static array $name = ['EN' => 'Edit Pug texts', 'DE' => 'Pug-Texte bearbeiten'];
    protected static array $description = [
        'EN' => 'Create and edit Pug texts.',
        'DE' => 'Pug-Texte anlegen und bearbeiten.',
    ];
}
