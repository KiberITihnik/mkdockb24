<?php

namespace ChelBit\TaskDocTemplates\DocumentGenerator;

use DOMDocument;
use DOMXPath;
use PhpOffice\PhpWord\Style\Table;

class CustomHtml extends \PhpOffice\PhpWord\Shared\Html
{
    public static function addHtml($element, $html, $fullHTML = false, $preserveWhiteSpace = true, $options = null): void
    {
        self::$options = $options;

        $html = str_replace(["\n", "\r"], '', $html);
        $html = str_replace(['&lt;', '&gt;', '&amp;', '&quot;'], ['_lt_', '_gt_', '_amp_', '_quot_'], $html);
        $html = html_entity_decode($html, ENT_QUOTES, 'UTF-8');
        $html = str_replace('&', '&amp;', $html);
        $html = str_replace(['_lt_', '_gt_', '_amp_', '_quot_'], ['&lt;', '&gt;', '&amp;', '&quot;'], $html);

        if (false === $fullHTML) {
            $html = '<body>' . $html . '</body>';
        }

        if (\PHP_VERSION_ID < 80000) {
            $orignalLibEntityLoader = libxml_disable_entity_loader(true);
        }
        $dom = new DOMDocument();
        $dom->preserveWhiteSpace = $preserveWhiteSpace;
        $dom->loadXML($html, LIBXML_NSCLEAN);
        self::$xpath = new DOMXPath($dom);
        $node = $dom->getElementsByTagName('body');

        $styles = [
            "table" => [
                "borderSize" => 1,
                "layout" => Table::LAYOUT_AUTO,
            ],
            "paragraph" => [
                "spaceAfter" => 0,
                "spaceBefore" => 0,
                "lineHeight" => 1.0,
                "spacing" => 0,
            ],
            "cell" => [
                "valign" => "center",
            ],
        ];


        parent::parseNode($node->item(0), $element, $styles);

        if (\PHP_VERSION_ID < 80000) {
            libxml_disable_entity_loader($orignalLibEntityLoader);
        }
    }
}