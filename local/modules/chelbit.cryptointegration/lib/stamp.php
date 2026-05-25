<?
namespace ChelBit\CryptoIntegration;

if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

class Stamp extends \Bitrix\Main\Engine\Controller {

    public static function getStamp() {
        return file_get_contents(Helper::getModuleDir().'/src/stamp.xml') ?: null;
    }

    public static function addStumpToDocxEnd(string $filePath, array $replacements = []): bool
    {
        $docx = new \ZipArchive();
        if($docx->open($filePath) !== true)
            return false;

        $xml = $docx->getFromName('word/document.xml');

        $bodyEnd = strpos($xml, '</w:body>');
        $stamp = str_replace(array_keys($replacements), $replacements,static::getStamp());
        $xml = substr_replace($xml, $stamp, $bodyEnd, 0);
        $docx->addFromString('word/document.xml', $xml);

        $docx->close();

        return true;
    }
}