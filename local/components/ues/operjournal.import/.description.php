<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED!==true) die();

$arComponentDescription = array(
	'NAME' => GetMessage('UES_ELECTRICSERVICE_IMPORT_NAME'),
	'DESCRIPTION' => GetMessage('UES_ELECTRICSERVICE_IMPORT_DESCRIPTION'),
	'ICON' => '/images/icon.gif',
	'SORT' => 80,
	'PATH' => array(
		'ID' => 'ues',
		'NAME' => GetMessage('UES_NAME'),
		'CHILD' => array(
			'ID' => 'electricservice',
			'NAME' => GetMessage('UES_ELECTRICSERVICE_NAME')
		)
	),
	'CACHE_PATH' => 'Y'
);

?>