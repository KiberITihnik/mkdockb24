<?
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
	die();
}

return [
	'css' => 'dist/extended-mail-form.bundle.css',
	'js' => 'dist/extended-mail-form.bundle.js',
	'rel' => [
		'main.polyfill.core',
	],
	'skip_core' => true,
];