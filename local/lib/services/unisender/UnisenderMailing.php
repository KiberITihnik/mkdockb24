<?php

namespace Local\Services\Unisender;

use Local\Oracle\OCIdb;
use RuntimeException;

require_once($_SERVER['DOCUMENT_ROOT'] . '/local/oracle/OCIdb.php');

/**
 * Class UnisenderMailing
 */
class UnisenderMailing
{
    const LOG_FILE = '/home/bitrix/www/local/log/Unisender.log';

    private OCIdb $db;
    private $model;
    private array $dbConfig;

    /**
     * UnisenderMailing constructor.
     * Establishes the database connection and loads the necessary model.
     *
     * @param string $user The database username.
     * @param string $password The database password.
     * @param string $ident The database identifier (e.g., TNS alias or connection string).
     * @throws RuntimeException If the database connection or model loading fails.
     */
    public function __construct(string $user, string $password, string $ident)
    {
        $this->dbConfig = [
            'user' => $user,
            'password' => $password,
            'ident' => $ident,
        ];

        $this->db = new OCIdb($user, $password, $ident);

        if (!$this->db->sql_connect($user, $password, $ident)) {
            $errorMessage = "No database connection! Reason: " . ($this->db->_error_message ?? 'Unknown error');
            throw new RuntimeException('Database connection failed: ' . ($this->db->_error_message ?? 'Unknown error'));
        }

        $this->model = $this->db->loadModel('sm_sdz.EMAIL_UNISENDER_FEEDBACK_HISTORY', 'dd.mm.yyyy', $user, $password, $ident);

        if (!$this->model) {
            $errorMessage = "Failed to load model 'sm_sdz.EMAIL_UNISENDER_FEEDBACK_HISTORY'.";
            throw new RuntimeException($errorMessage);
        }
    }

    public function getFeedbackHistory(
        ?string $day = null,
        ?string $month = null,
        ?string $year = null,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): array
    {
        if (!$this->model) {
            throw new RuntimeException("Database model is not loaded. Cannot retrieve feedback history.");
        }

        $conditions = [];
        $conditions[] = "JOB_ID IS NOT NULL";

        // 1) Определённый день
        if ($day !== null && $month !== null && $year !== null) {
            $day = str_pad($day, 2, '0', STR_PAD_LEFT);
            $month = str_pad($month, 2, '0', STR_PAD_LEFT);
            $targetDate = $year . "-" . $month . "-" . $day;
            $conditions[] = "TRUNC(SENT_DATE) = TO_DATE('{$targetDate}', 'YYYY-MM-DD')";
        } // 2) Определённый месяц текущего или заданного года
        elseif ($month !== null) {
            $year = $year ?? date('Y');
            $month = str_pad($month, 2, '0', STR_PAD_LEFT);

            $conditions[] = "TO_CHAR(SENT_DATE, 'YYYY-MM') = '{$year}-{$month}'";
        } // 3) Определённый период
        elseif ($dateFrom !== null && $dateTo !== null) {
            $conditions[] = "TRUNC(SENT_DATE) BETWEEN TO_DATE('{$dateFrom}', 'YYYY-MM-DD') 
                                              AND TO_DATE('{$dateTo}', 'YYYY-MM-DD')";
        } // Если ничего не передано — по умолчанию текущий день
        else {
            $today = date('Y-m-d');
            $conditions[] = "TRUNC(SENT_DATE) = TO_DATE('{$today}', 'YYYY-MM-DD')";
        }

        $param = [
            "where" => implode(' AND ', $conditions),
            "order" => ' ORDER BY SENT_DATE DESC',
        ];

        $resultData = $this->model->findColumn($param);

        $resultDataArray = [];
        if (is_array($resultData)) {
            $resultDataArray = $resultData;
        } elseif (is_object($resultData)) {
            $resultDataArray = [$resultData];
        }

        $keysToKeep = ['EMAIL', 'FEEDBACK_ROW', 'SENT_DATE', 'ELS_NKR'];

        $filteredArray = array_map(function ($item) use ($keysToKeep) {
            $filteredItem = [];
            $item = (array)$item;
            foreach ($keysToKeep as $key) {
                if (isset($item[$key])) {
                    $filteredItem[$key] = $item[$key];
                }
            }
            return $filteredItem;
        }, $resultDataArray);

        return $filteredArray;
    }

    private function log(string $message): void
    {
        file_put_contents(self::LOG_FILE, $message . PHP_EOL . PHP_EOL, FILE_APPEND);
    }
}

