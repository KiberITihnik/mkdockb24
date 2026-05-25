<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
	die();
}

return [
	'css' => 'dist/dealredactrestriction.bundle.css',
	'js' => 'dist/dealredactrestriction.bundle.js',
	'rel' => [
		'main.polyfill.core',
	],
	'skip_core' => true,
];
