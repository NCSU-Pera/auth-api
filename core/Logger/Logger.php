<?php

namespace ParkingApp\Core\Logger;

use ParkingApp\Config\LoggerDatabaseConfig;

class Logger {
  private $db_host;
  private $db_user;
  private $db_pass;
  private $db_name;

  private $conn;
  private $table;
  private $logFile;
  private $maxFileSize;
  private $environment;

  private static $instance = null;

  public function __construct() {
    $table = 'parking_services_pdn_ac_lk';
    $logFile = 'logs/parking_services_pdn_ac_lk.log';
    $maxFileSize = 5 * 1024 * 1024;

    $this->initEnvs();

    // Database Connection
    $this->conn = new \mysqli($this->db_host, $this->db_user, $this->db_pass, $this->db_name);
    if ($this->conn->connect_error) {
      die("Database connection failed: " . $this->conn->connect_error);
    }

    $this->table = $table;
    $this->logFile = $logFile;
    $this->maxFileSize = $maxFileSize;
  }

  public static function getInstance() {
    if (self::$instance === null) {
      self::$instance = new Logger();
    }
    return self::$instance;
  }

  private function initEnvs() {
    $envs = LoggerDatabaseConfig::all();

    $this->db_host = $envs['db_host'];
    $this->db_user = $envs['db_user'];
    $this->db_pass = $envs['db_pass'];
    $this->db_name = $envs['db_name'];
    $this->environment = $envs['ENV_NAME'];

  }

  private function getIpAddress() {
    return $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
  }

  private function getEndpoint() {
    return $_SERVER['REQUEST_URI'] ?? 'UNKNOWN';
  }

  private function getFunctionName() {
    $debugBacktrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
    return isset($debugBacktrace[3]['function']) ? $debugBacktrace[3]['function'] : 'UNKNOWN_FUNCTION';
  }

  private function getStackTrace() {
    $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
    array_shift($trace); // Remove the current function from trace
    array_shift($trace); // Remove the builder function from trace
    return json_encode($trace, JSON_PRETTY_PRINT);
  }

  private function logToFile($level, $logCode, $message, $functionName, $stackTrace) {
    // Perform log rotation if file exceeds the max size
    if (file_exists($this->logFile) && filesize($this->logFile) >= $this->maxFileSize) {
      $backupFile = $this->logFile . '.' . date('Y-m-d_H-i-s') . '.bak';
      rename($this->logFile, $backupFile);
    }

    // Append log entry to the file
    $timestamp = date('Y-m-d H:i:s');
    $ip = $this->getIpAddress();
    $endpoint = $this->getEndpoint();
    $logEntry = "[$timestamp] [$level] [IP: $ip] [Endpoint: $endpoint] [Code: $logCode] [Function: $functionName] [Environment: {$this->environment}] $message" . PHP_EOL;
    if ($stackTrace) {
      $logEntry .= "Stack Trace: " . PHP_EOL . $stackTrace . PHP_EOL;
    }
    file_put_contents($this->logFile, $logEntry, FILE_APPEND | LOCK_EX);
  }

  private function logToDatabase($level, $logCode, $message, $functionName, $stackTrace) {
    $ip = $this->getIpAddress();
    $endpoint = $this->getEndpoint();

    $sql = "INSERT INTO {$this->table} (level, log_code, message, ip_address, endpoint, function_name, stack_trace, environment) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $this->conn->prepare($sql);

    if ($stmt) {
      $stmt->bind_param("ssssssss", $level, $logCode, $message, $ip, $endpoint, $functionName, $stackTrace, $this->environment);
      $stmt->execute();
      $stmt->close();
    } else {
      error_log("Failed to prepare database statement: " . $this->conn->error);
    }
  }

  private function log($level, $logCode, $message, $includeStackTrace = false) {
    $functionName = $this->getFunctionName();
    $stackTrace = $includeStackTrace ? $this->getStackTrace() : null;

    // $this->logToFile($level, $logCode, $message, $functionName, $stackTrace);
    $this->logToDatabase($level, $logCode, $message, $functionName, $stackTrace);
  }

  public function info($logCode, $message) {
    $this->log('INFO', $logCode, $message);
  }

  public function warning($logCode, $message) {
    $this->log('WARNING', $logCode, $message);
  }

  public function error($logCode, $message) {
    $this->log('ERROR', $logCode, $message, true);
  }

  public function __destruct() {
    $this->conn->close();
  }
}
