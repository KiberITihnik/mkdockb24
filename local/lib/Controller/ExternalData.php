<?php
namespace Local\Controller;

use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Engine\ActionFilter;
use Local\ActionFilter\TokenAuth;
use Local\Tools\DB\MSSQL;

class ExternalData extends Controller
{
    public function configureActions()
    {
        return [
            'getEoStat' => [
                'prefilters' => [
                    new ActionFilter\Csrf(false), // Отключаем проверку CSRF (т.к. запрос внешний)
                    new TokenAuth(),             // ВКЛЮЧАЕМ нашу проверку токена
                ],
            ],
        ];
    }

    public function getEoStatAction($type = 'eos_current')
    {
        $request = \Bitrix\Main\Context::getCurrent()->getRequest();
        $dataType = $request->get('type') ?: $type;

        // 1. Определяем логику в зависимости от типа
        switch ($dataType) {

            case 'eos_history':
                // --- ИСТОРИЧЕСКИЕ ДАННЫЕ (eostat1) ---
                $eoid = (int)$request->get('EOID');
                if ($eoid <= 0) {
                    $this->addError(new \Bitrix\Main\Error("Параметр EOID обязателен для истории."));
                    return null;
                }
                $tableName = 'eo_stat1';
                $sql = "SELECT * FROM {$tableName} WHERE EOID = {$eoid}";
                $cacheId = "mssql_hist_{$eoid}";
                $cacheTime = 86400; // История меняется редко, кешируем на сутки
                break;

            case 'eos_current':
            default:
                // --- ТЕКУЩИЕ ДАННЫЕ (eostat3) ---
                $officeId = (int)$request->get('office');
                $dow = (int)$request->get('dow');

            $timeFilter = " dt = CAST(GETDATE() AS DATE) 
        AND CAST(tm AS TIME) >= CAST(DATEADD(hour, -1, GETDATE()) AS TIME) 
        AND CAST(tm AS TIME) <= CAST(GETDATE() AS TIME)";

                $tableName = 'eo_stat3';
                $sql = "SELECT * FROM {$tableName} WHERE {$timeFilter}";
                if ($officeId > 0) $sql .= " AND id_office = {$officeId}";
                if ($dow > 0) $sql .= " AND dow = {$dow}";

                $cacheId = "mssql_curr_{$officeId}_{$dow}";
                $cacheTime = 300; // Свежие данные кешируем на 5 минут
                break;
        }

        // 2. Универсальный блок кеширования и запроса
        $cache = \Bitrix\Main\Data\Cache::createInstance();
        $cacheDir = "/local/mssql_api_cache/";

        if ($cache->initCache($cacheTime, $cacheId, $cacheDir)) {
            return $cache->getVars();
        }

        $cache->startDataCache();
        try {
            $db = new MSSQL(
                host: '10.88.103.27',
                database: 'SM_CLEXP',
                username: 'USER_bitrix',
                password: 'Wd6fa&6J*637hkMD',
                port: 1433,
                encrypt: true,
                trustServerCertificate: true, // для прод лучше false и валидный CA

            );
            $db->connect();
            $result = $db->fetchAll($sql);

            // Логируем запрос
            $this->logRequest($dataType, $sql, count($result));

            $cache->endDataCache($result);
            return $result;

        } catch (\Exception $e) {
            $cache->abortDataCache();
            $this->addError(new \Bitrix\Main\Error("MSSQL Error: " . $e->getMessage()));
            return null;
        }
    }

    /**
     * Вспомогательный метод для логирования
     */
    private function logRequest($type, $sql, $count)
    {
        $logPath = $_SERVER["DOCUMENT_ROOT"] . "/local/log/controller/eos/api_mssql.log";
        $data = [
            'time' => date('Y-m-d H:i:s'),
            'type' => $type,
            'results' => $count,
            'ip' => $_SERVER['REMOTE_ADDR']
        ];
        file_put_contents($logPath, json_encode($data) . PHP_EOL, FILE_APPEND);
    }
}
