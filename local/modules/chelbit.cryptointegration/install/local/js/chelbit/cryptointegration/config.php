<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

return [
    'css' => [
        'style.css'
    ],
    'js' => [
        'script.js',
        'cadesplugin_api.js',
        'FileSaver.min.js',
    ],
    'rel' => [
        'main.core',
        'documentgenerator.selector',
        'documentpreview',
    ],
    'skip_core' => false,
];
