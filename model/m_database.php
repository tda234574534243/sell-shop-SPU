<?php
    class M_database {
        public $CONFIG_serverName = "127.0.0.1";
        public $CONFIG_userName = "root";
        public $CONFIG_password = "";
        public $CONFIG_dbName = "salespage";
        public $conn, $query = null;
        public function __construct() {
            $host = getenv('DB_HOST');
            $username = getenv('DB_USER');
            $password = getenv('DB_PASSWORD');
            $database = getenv('DB_NAME');
            $port = getenv('DB_PORT');

            $this->conn = new mysqli(
                is_string($host) && $host !== '' ? $host : $this->CONFIG_serverName,
                is_string($username) && $username !== '' ? $username : $this->CONFIG_userName,
                is_string($password) ? $password : $this->CONFIG_password,
                is_string($database) && $database !== '' ? $database : $this->CONFIG_dbName,
                is_string($port) && ctype_digit($port) && (int)$port > 0 ? (int)$port : 3306
            );
            
            // Check connection
            if ($this->conn->connect_error) {
                $logDir = __DIR__ . '/../logs';
                if (!is_dir($logDir)) {
                    @mkdir($logDir, 0755, true);
                }
                $message = date('Y-m-d H:i:s') . " | DATABASE CONNECTION FAILED: " . $this->conn->connect_error . PHP_EOL;
                @error_log($message, 3, $logDir . '/db_errors.log');
            } else {
                // Ensure MySQL session timezone is UTC so TIMESTAMP/DATETIME values
                // are consistent with PHP's UTC-based timestamps used elsewhere.
                // This prevents mismatches when storing/reading automatic TIMESTAMP columns.
                try {
                    $this->conn->query("SET time_zone = '+00:00'");
                } catch (Exception $e) {
                    // ignore failure to set timezone; database still usable
                }
            }
        }
        public function setQuery($sql_query) {
            $this->query = $sql_query;
        }
        public function excuteQuery() {
                $result = $this->conn->query($this->query);
                if ($result === false) {
                    $logDir = __DIR__ . '/../logs';
                    if (!is_dir($logDir)) {
                        @mkdir($logDir, 0755, true);
                    }
                    $message = date('Y-m-d H:i:s') . " | MySQL Error: " . $this->conn->error . " | Query: " . $this->query . PHP_EOL;
                    @error_log($message, 3, $logDir . '/db_errors.log');
                }
                return $result;
        }
        public function close() {
            $this->conn->close();
        }

        public function getConnection() {
            return $this->conn;
        }

        public function real_escape_string($string) {
            return $this->conn->real_escape_string($string);
        }
    }
?>