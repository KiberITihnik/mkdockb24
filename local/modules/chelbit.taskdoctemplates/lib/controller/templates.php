<?
namespace ChelBit\TaskDocTemplates\Controller;

if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();


use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Engine\ActionFilter;
use ChelBit\TaskDocTemplates\Helper;

class Templates extends \Bitrix\Main\Engine\Controller {
    function getAction() {
        $class = Helper::getTemplatesIblockClass() ?: throw new \Exception('Templates iblock class not exists');;

        $templates = $class::getList([
            'select' => [
                'ID',
                'NAME',
            ],
            'order' => ['NAME' => 'ASC'],
            'filter' => [
                'ACTIVE' => 'Y',
            ],
        ])->fetchAll();

        return $templates;
    }
}