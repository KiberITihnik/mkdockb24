<?
namespace ChelBit\CabinetIntegration\Agents;

use ChelBit\CabinetIntegration\Helper;

class ClearAgent
{
    public static function run()
    {
        $logDir = Helper::getLogDir();
        $files = glob($logDir.'*.*.*.log');
        foreach($files as $file) {
            $fileName = pathinfo($file)['filename'];
            $matches = [];
            if(preg_match('/(\d{2}).(\d{2}).(\d{4})/', $fileName, $matches)) {

                if(!$matches[1] || !$matches[2] || !$matches[3] || !$dateTime = new \Bitrix\Main\Type\DateTime($matches[1].'.'.$matches[2].'.'.$matches[3], 'd.m.Y'))
                    continue;

                $currentDateTime = new \Bitrix\Main\Type\DateTime();

                $diff = $dateTime->getDiff($currentDateTime);
                if($diff->d >= 30 || $diff->m >= 1) {
                    unlink($file);
                }
            }
        }

        return '\\ChelBit\\CabinetIntegration\\Agents\\ClearAgent::run();';
    }
}