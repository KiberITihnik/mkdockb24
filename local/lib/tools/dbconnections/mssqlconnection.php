<?php
namespace Local\Tools\DB;

use PDO;

final class MSSQL
{
    private ?PDO $pdo = null;
    private array $cfg;
    private string $driver = '';

    public function __construct(
        string $host,
        string $database,
        string $username,
        string $password,
        int $port = 1433,
        bool $encrypt = true,
        bool $trustServerCertificate = true,
        ?string $appName = 'Bitrix24'
    ) {
        $this->cfg = compact(
            'host',
            'database',
            'username',
            'password',
            'port',
            'encrypt',
            'trustServerCertificate',
            'appName'
        );
    }

    public function connect(): void
    {
        if ($this->pdo) {
            return;
        }

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        if (extension_loaded('pdo_sqlsrv')) {
            $this->driver = 'pdo_sqlsrv';
            $dsn = sprintf(
                'sqlsrv:Server=%s,%d;Database=%s;Encrypt=%s;TrustServerCertificate=%s;APP=%s',
                $this->cfg['host'],
                $this->cfg['port'],
                $this->cfg['database'],
                $this->cfg['encrypt'] ? 'yes' : 'no',
                $this->cfg['trustServerCertificate'] ? 'yes' : 'no',
                $this->cfg['appName'] ?? 'Bitrix24'
            );
            $this->pdo = new PDO($dsn, $this->cfg['username'], $this->cfg['password'], $options);

            if (defined('PDO::SQLSRV_ATTR_ENCODING') && defined('PDO::SQLSRV_ENCODING_UTF8')) {
                $this->pdo->setAttribute(PDO::SQLSRV_ATTR_ENCODING, PDO::SQLSRV_ENCODING_UTF8);
            }
            return;
        }

        if (extension_loaded('pdo_odbc')) {
            $this->driver = 'pdo_odbc';
            $dsn = sprintf(
                'odbc:Driver={ODBC Driver 18 for SQL Server};Server=tcp:%s,%d;Database=%s;Encrypt=%s;TrustServerCertificate=%s;ApplicationIntent=ReadWrite;MultiSubnetFailover=Yes',
                $this->cfg['host'],
                $this->cfg['port'],
                $this->cfg['database'],
                $this->cfg['encrypt'] ? 'Yes' : 'No',
                $this->cfg['trustServerCertificate'] ? 'Yes' : 'No'
            );
            $this->pdo = new PDO($dsn, $this->cfg['username'], $this->cfg['password'], $options);
            return;
        }

        throw new RuntimeException(
            'Нет доступного драйвера PDO для SQL Server. Установите pdo_sqlsrv (предпочтительно) или pdo_odbc.'
        );
    }

    public function pdo(): PDO
    {
        if (!$this->pdo) {
            $this->connect();
        }
        return $this->pdo;
    }

    public function begin(): void
    {
        $this->pdo()->beginTransaction();
    }

    public function commit(): void
    {
        $this->pdo()?->commit();
    }

    public function rollBack(): void
    {
        if ($this->pdo()?->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    public function execute(string $sql, array $params = []): int
    {
        $stmt = $this->prepareAndExecute($sql, $params);
        return $stmt->rowCount();
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->prepareAndExecute($sql, $params);
        return $stmt->fetchAll();
    }

    public function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->prepareAndExecute($sql, $params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function lastInsertId(?string $name = null): string
    {
        return $this->pdo()->lastInsertId($name);
    }

    private function prepareAndExecute(string $sql, array $params): \PDOStatement
    {
        $pdo = $this->pdo();
        if ($params) {
            [$sql, $params] = $this->expandArrayParams($sql, $params);
        }
        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $type = match (true) {
                is_int($value)  => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                is_null($value) => PDO::PARAM_NULL,
                default         => PDO::PARAM_STR,
            };
            $paramKey = is_int($key)
                ? $key + 1
                : ((is_string($key) && str_starts_with($key, ':')) ? $key : ':' . $key);
            $stmt->bindValue($paramKey, $value, $type);
        }
        $stmt->execute();
        return $stmt;
    }

    // Поддержка массивов для IN (:ids)
    private function expandArrayParams(string $sql, array $params): array
    {
        $newParams = [];
        foreach ($params as $key => $value) {
            if (is_array($value)) {
                if (empty($value)) {
                    $sql = preg_replace('/:' . preg_quote((string)$key, '/') . '\b/', '(NULL)', $sql);
                    continue;
                }
                $placeholders = [];
                $i = 0;
                foreach ($value as $v) {
                    $ph = sprintf(':%s_%d', $key, $i++);
                    $placeholders[] = $ph;
                    $newParams[$ph] = $v;
                }
                $sql = preg_replace('/:' . preg_quote((string)$key, '/') . '\b/', implode(',', $placeholders), $sql);
            } else {
                $newParams[is_string($key) && $key[0] !== ':' ? ':' . $key : $key] = $value;
            }
        }
        return [$sql, $newParams];
    }
}