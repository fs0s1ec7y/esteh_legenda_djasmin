<?php
// config/logging.php

class Logger {
    private $log_dir;
    private $error_log;
    private $access_log;
    
    public function __construct() {
        // Tentukan direktori log - sesuaikan dengan environment
        $this->log_dir = __DIR__ . '/../logs/';
        
        // Buat direktori logs jika belum ada
        if (!is_dir($this->log_dir)) {
            mkdir($this->log_dir, 0755, true);
        }
        
        $this->error_log = $this->log_dir . 'error.log';
        $this->access_log = $this->log_dir . 'access.log';
    }
    
    // Log error
    public function error($message, $context = []) {
        $log_entry = $this->formatLogEntry('ERROR', $message, $context);
        file_put_contents($this->error_log, $log_entry, FILE_APPEND | LOCK_EX);
    }
    
    // Log warning
    public function warning($message, $context = []) {
        $log_entry = $this->formatLogEntry('WARNING', $message, $context);
        file_put_contents($this->error_log, $log_entry, FILE_APPEND | LOCK_EX);
    }
    
    // Log info
    public function info($message, $context = []) {
        $log_entry = $this->formatLogEntry('INFO', $message, $context);
        file_put_contents($this->access_log, $log_entry, FILE_APPEND | LOCK_EX);
    }
    
    // Log access
    public function access($ip, $method, $url, $user_agent, $user_id = null) {
        $context = [
            'ip' => $ip,
            'method' => $method,
            'url' => $url,
            'user_agent' => $user_agent,
            'user_id' => $user_id
        ];
        
        $log_entry = $this->formatLogEntry('ACCESS', "{$method} {$url}", $context);
        file_put_contents($this->access_log, $log_entry, FILE_APPEND | LOCK_EX);
    }
    
    // Format log entry
    private function formatLogEntry($level, $message, $context = []) {
        $timestamp = date('Y-m-d H:i:s');
        $context_str = !empty($context) ? json_encode($context) : '';
        
        return "[{$timestamp}] [{$level}] {$message}" . 
               ($context_str ? " | {$context_str}" : "") . PHP_EOL;
    }
    
    // Baca log file
    public function readLog($type = 'error', $max_lines = 100) {
        $log_file = $type === 'error' ? $this->error_log : $this->access_log;
        
        $logs = [];
        if (file_exists($log_file)) {
            $file = fopen($log_file, 'r');
            if ($file) {
                $lines = [];
                while (($line = fgets($file)) !== false) {
                    $lines[] = $line;
                    if (count($lines) > $max_lines) {
                        array_shift($lines);
                    }
                }
                fclose($file);
                $logs = array_reverse($lines); // Tampilkan yang terbaru di atas
            }
        }
        return $logs;
    }
    
    // Clear log file
    public function clearLog($type = 'error') {
        $log_file = $type === 'error' ? $this->error_log : $this->access_log;
        
        if (file_exists($log_file)) {
            return file_put_contents($log_file, '') !== false;
        }
        return false;
    }
    
    // Get log stats
    public function getLogStats() {
        $error_count = 0;
        $access_count = 0;
        
        if (file_exists($this->error_log)) {
            $error_count = count(file($this->error_log));
        }
        
        if (file_exists($this->access_log)) {
            $access_count = count(file($this->access_log));
        }
        
        return [
            'error_count' => $error_count,
            'access_count' => $access_count
        ];
    }
}

// Global logger instance
function getLogger() {
    static $logger = null;
    if ($logger === null) {
        $logger = new Logger();
    }
    return $logger;
}
?>