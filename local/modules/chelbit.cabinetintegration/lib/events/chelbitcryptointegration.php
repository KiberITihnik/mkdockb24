<?php

namespace ChelBit\CabinetIntegration\Events;

use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Engine\Response\AjaxJson;
use Bitrix\Main\EventResult;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Page\Asset;
use ChelBit\Base\Installer\Core\ModuleEventHandler;
use ChelBit\Base\Helper;
use ChelBit\CabinetIntegration\Integration\ShowableException;
use ChelBit\CryptoIntegration\Intranet;

class ChelBitCryptoIntegration extends ModuleEventHandler
{
    protected string $targetModuleId = 'chelbit.cryptointegration';

    public static function OnECPDocumentSigned(\Bitrix\Main\Event $event): EventResult
    {
        $taskId = intval($event->getParameters()['taskId']?:0);
        $fileId = intval($event->getParameters()['docFileId']?:0);

        if($taskId <= 0 || $fileId <= 0){
            return new EventResult(EventResult::ERROR, ['error' => 'Не найдена задача или файл документа']);
        }

        try {
            $statusLk = \ChelBit\CabinetIntegration\Integration\Lk::sendECPSignedRequest($taskId, $fileId);
            (new \ChelBit\CryptoIntegration\Controller\Tasks)->addCommentToTask($taskId, $statusLk);
        } catch (\Exception $e) {
            $message = $e instanceof ShowableException ? $e->getMessage() : "Неизвестная ошибка";
            return new EventResult(EventResult::ERROR, ['error' => $message, 'exception' => $e]);
        }

        return new EventResult(EventResult::SUCCESS);
    }
}
