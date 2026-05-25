<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

return [
    'js' => 'script.js',
    'rel' => [
        'main.core',
        'documentgenerator.selector',
        'documentpreview',
    ],
    'skip_core' => false,
];
