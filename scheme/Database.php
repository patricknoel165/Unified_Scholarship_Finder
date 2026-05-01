<?php
defined('APP_ROOT') OR exit('No direct script access allowed');

require_once __DIR__ . '/QueryBuilder.php';

class Database {
    use QueryBuilder;

    private static $instance = NULL;

    private $db = NULL;

    private $driver;

    private $dbprefix = NULL;

    private $table;

    private $columns;

    private $sql;

    private $bindValues;

    private $getSQL;

    private $join = NULL;

    private $where;

    private $grouped = false;

    private $rowCount = 0;

    private $limit;

    private $orderBy;

    private $groupBy = NULL;

    private $having = NULL;

    private $lastIDInserted = 0;

    private $transactionCount = 0;

    private $offset = null;

    private $operators = array('=', '!=', '<', '>', '<=', '>=', '<>');

    public function __construct()
    {
        $this->dbprefix = DB_PREFIX;
        $driver = strtolower(DB_DRIVER);
        $charset = DB_CHARSET;
        $host = DB_HOST;
        $port = DB_PORT;
        $dbname_value = DB_NAME;
        $username = DB_USERNAME;
        $password = DB_PASSWORD;
        $path = DB_PATH;

        switch ($driver) {
            case 'mysql':
                $dsn = "mysql:host=$host;dbname=$dbname_value;charset=$charset;port=$port";
                break;
            case 'pgsql':
                $dsn = "pgsql:host=$host;port=$port;dbname=$dbname_value;user=$username;password=$password";
                break;
            case 'sqlite':
                if (empty($path)) {
                    throw new PDOException('SQLite requires a valid file path.');
                }
                $dsn = "sqlite:$path";
                break;
            case 'sqlsrv':
                $dsn = "sqlsrv:Server=$host,$port;Database=$dbname_value";
                break;
            default:
                throw new PDOException("Unsupported database driver: $driver");
        }

        $options = array(
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        );

        try {
            $this->db = new PDO($dsn, $username, $password, $options);
             $this->driver = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME);
        } catch (Exception $e) {
            throw new PDOException($e->getMessage());
        }
    }

    public static function instance($dbname)
    {
        self::$instance = new Database($dbname);
        return self::$instance;
    }

    private function validate_identifier($name)
    {
        $name = trim($name);

        if (preg_match('/\w+\s*\(.*\)/', $name)) {
            return true;
        }

        if (preg_match('/^(?:\*|[a-zA-Z0-9_\.]+(?:\.\*)?)(\s+(as\s+)?[a-zA-Z0-9_]+)?$/i', $name)) {
            return true;
        }

        throw new Exception("Invalid SQL identifier: {$name}");
    }

    public function raw($query, $args = array())
    {
        $this->resetQuery();
        $query = trim($query);
        $this->getSQL = $query;
        $this->bindValues = $args;

        $stmt = $this->db->prepare($query);
        $stmt->execute($this->bindValues);
        return $stmt;
    }

    public function exec()
    {
        $this->sql .= $this->where;
        $this->getSQL = $this->sql;

        try {
            $stmt = $this->db->prepare($this->sql);
            $stmt->execute($this->bindValues);

            if (stripos($this->sql, 'INSERT') === 0) {
                $driver = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME);

                if ($driver === 'pgsql') {
                     
                    if (strpos($this->sql, 'RETURNING') === false) {
                         
                        $this->sql .= ' RETURNING id';
                        $stmt = $this->db->prepare($this->sql);
                        $stmt->execute($this->bindValues);
                    }

                    $result = (int) $stmt->fetchColumn();
                    $this->resetQuery();
                    $this->lastIDInserted = $result;
                    return $result;
                }

$result = (int) $this->db->lastInsertId();
                $this->resetQuery();
                $this->lastIDInserted = $result;
                return $result;
            }

            $result = $stmt->rowCount();
            $this->resetQuery();
            return $result;
        } catch (Exception $e) {
            http_response_code(500);
            $error = $e->getMessage() . "<br>Query:  $this->getSQL";
            include dirname(__DIR__) . '/app/views/errors/500.php';
            exit;
            
        }
    }

    public function transaction()
    {
        if (! $this->transactionCount++) {
            return $this->db->beginTransaction();
        }

        $this->db->exec('SAVEPOINT trans' . $this->transactionCount);
        return $this->transactionCount >= 0;
    }

    public function commit()
    {
        if (! --$this->transactionCount) {
            return $this->db->commit();
        }

        return $this->transactionCount >= 0;
    }

    public function roll_back()
    {
        if (--$this->transactionCount) {
            $this->db->exec('ROLLBACK TO trans' . ($this->transactionCount + 1));
            return true;
        }

        return $this->db->rollBack();
    }

    public function __destruct()
    {
        $this->db = null;
    }
}

