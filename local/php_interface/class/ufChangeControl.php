<?php
    //  Контроль доступа и изменений пользовательских полей

    
class UfChangeControl{
    protected static function ChangeLogWrite($change = 'Change', $arFields = ['Data array is not available'], $fieldID, $tryChange = false)
    {
        $fieldID = isset($fieldID) ? $fieldID : 'Unknown';
        $logsMainUrl = '/home/bitrix/www/local/log/features/ufchangecontrol/';
        $logsBaseUrl = '/home/bitrix/www/local/';
        
        $logDir = $logsMainUrl;
        $try = fopen($logDir.'test.log', 'a');
        if (!$try) $logDir = $logsBaseUrl;
        fclose($try);

        global $USER;
        $usr = "[".$USER->GetID()."] (".$USER->GetLogin().") ".$USER->GetFullName();
        
        $logFile = 'ufChanged_'.Date('Y-m-d').'_'.$change.'.log';
        if ($tryChange) {
            $logFile = 'ufDenied_'.Date('Y-m-d').'_'.$change.'.log';
            $message = 'Несанкционированная попытка доступа к Пользовательскому полю!'.PHP_EOL;
        }
        $log = $logDir.$logFile;
        
        $f = fopen($log,'ab');
        if ($f) {
            $message .= Date('d-m-Y H:i:s').'  |  '.'User field ID='.$fieldID.', '.$change.' ...'.PHP_EOL;
            $message .= Date('d-m-Y H:i:s').'  |  '.$usr.PHP_EOL;
            $message .= PHP_EOL;
            
            fwrite($f, $message);
            fwrite($f, print_r(array($arFields),1));
            fwrite($f, "--------------------------------------------------\n\n");
            fclose($f);
        }
    }


    public static function OnUserFieldAdd($arEvent)
    {
        $ID = $arEvent['ID'];
        self::ChangeLogWrite('Add', $arEvent, $ID);
    }

    public static function OnUserFieldUpdate($arEvent)
    {
        $ID = $arEvent['ID'];
        self::ChangeLogWrite('Update', $arEvent, $ID);
    }

    public static function OnUserFieldDelete($arEvent)
    {
        $ID = $arEvent['ID'];
        self::ChangeLogWrite('Delete', $arEvent, $ID);
    }

    public static function OnTryUserFieldAdd($arEvent)
    {
        global $USER;
        global $APPLICATION;
        $isAccessOk = ($USER->IsAdmin()) && (true);     // $USER->GetID() == ID, GROUP ...

        if (!$isAccessOk) {
            $ID = $arEvent['ID'];
            self::ChangeLogWrite('Add', $arEvent, $ID, $tryChange = true);

            $APPLICATION->ThrowException('Доступ к работе с Пользовательскими полями - только Администратор!');
            return false;
        }
        return true;
    }

    public static function OnTryUserFieldUpdate($arEvent)
    {
        global $USER;
        global $APPLICATION;
        $isAccessOk = ($USER->IsAdmin()) && (true);     // $USER->GetID() == ID, GROUP ...

        if (!$isAccessOk) {
            $ID = $arEvent['ID'];
            self::ChangeLogWrite('Update', $arEvent, $ID, $tryChange = true);
    
            $APPLICATION->ThrowException('Доступ к работе с Пользовательскими полями - только Администратор!');
            return false;
        }
        return true;
    }

    public static function OnTryUserFieldDelete($arEvent)
    {
        global $USER;
        global $APPLICATION;
        $isAccessOk = $USER->IsAdmin() && $USER->GetID() == 3518 || $USER->IsAdmin() && $USER->GetID() == 4585;     // $USER->GetID() == ID, GROUP ...
                                                                        // 3486 - Korablev DN
                                                                        // 3518 - Udilova AN
        if (!$isAccessOk) {
            $ID = $arEvent['ID'];
            self::ChangeLogWrite('Delete', $arEvent, $ID, $tryChange = true);
        
            $APPLICATION->ThrowException('Доступ к работе с Пользовательскими полями - только Администратор!');
            return false;
        }
        return true;
    }
}
