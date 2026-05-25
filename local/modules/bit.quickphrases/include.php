<?php

namespace BIT\QuickPhrases;

define('BIT_QUICKPHRASES', 'bit.quickphrases');

\CJSCore::registerExt('quickphrases', [
	'js' => '/local/js/' . BIT_QUICKPHRASES . '/script.js',
	'css' => '/local/js/' . BIT_QUICKPHRASES . '/style.css'
]);
