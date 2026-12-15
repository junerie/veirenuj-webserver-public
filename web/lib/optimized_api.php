<?php
/*****************************
 *
 * Author: Junerie N. Vicoy
 * 
 * WARNING: This system is protected.
 * Unauthorized modifications may break the entire system.
 * DO NOT EDIT unless you know what you're doing.
 *
 ******************************/
/**
 * Optimized MikroTik Connection Helper
 * Provides shared connection and common operations to reduce code duplication
 */

class OptimizedMikroTikAPI {
    private $api;
    private $connected = false;
    
    public function __construct($timeout = 3) {
        require_once __DIR__ . '/../api/routeros_api.class.php';
        require_once __DIR__ . '/../config/config.php';
        
        $this->api = new RouterosAPI();
        $this->api->debug = false;
        $this->api->timeout = $timeout;
    }
    
    public function connect() {
        if (!$this->connected) {
            $this->connected = $this->api->connect(MT_SERVER, MT_USERNAME, MT_PASSWORD, MT_PORT);
        }
        return $this->connected;
    }
    
    public function disconnect() {
        if ($this->connected) {
            $this->api->disconnect();
            $this->connected = false;
        }
    }
    
    public function isConnected() {
        return $this->connected;
    }
    
    // Optimized method for getting system stats
    public function getSystemStats() {
        if (!$this->connect()) return false;
        
        return $this->api->comm("/system/resource/print", [
            ".proplist" => "cpu-load,free-memory,total-memory,board-name,version"
        ]);
    }
    
    // Optimized method for getting hotspot counts
    public function getHotspotCounts() {
        if (!$this->connect()) return false;
        
        return [
            'active' => $this->api->comm("/ip/hotspot/active/print", ["count-only" => ""]),
            'total' => $this->api->comm("/ip/hotspot/user/print", ["count-only" => ""])
        ];
    }
    
    // Optimized method for getting active users
    public function getActiveUsers($proplist = null) {
        if (!$this->connect()) return false;
        
        $params = [];
        if ($proplist) {
            $params[".proplist"] = $proplist;
        }
        
        return $this->api->comm("/ip/hotspot/active/print", $params);
    }
    
    // Optimized method for getting scripts
    public function getScripts($filter = null, $proplist = null) {
        if (!$this->connect()) return false;
        
        $params = [];
        if ($proplist) {
            $params[".proplist"] = $proplist;
        }
        if ($filter) {
            $params = array_merge($params, $filter);
        }
        
        return $this->api->comm("/system/script/print", $params);
    }
    
    // Optimized method for getting logs
    public function getLogs($count = 15, $excludeDebug = true) {
        if (!$this->connect()) return false;
        
        // Get logs without debug filter first, then filter in PHP if needed
        $params = [
            ".proplist" => "time,topics,message"
        ];
        
        $allLogs = $this->api->comm("/log/print", $params);
        
        if (!$allLogs) return [];
        
        // Filter out debug logs if requested
        if ($excludeDebug) {
            $allLogs = array_filter($allLogs, function($log) {
                return !isset($log['topics']) || stripos($log['topics'], 'debug') === false;
            });
        }
        
        // Return last N logs
        return array_slice($allLogs, -$count);
    }
    
    // Pass-through for direct API access when needed
    public function comm($command, $params = []) {
        if (!$this->connect()) return false;
        return $this->api->comm($command, $params);
    }
    
    public function __destruct() {
        $this->disconnect();
    }
}

// Optimized API connection with connection pooling
class OptimizedRouterAPI {
    private static $instance = null;
    private $API;
    private $connected = false;
    
    private function __construct() {
        require_once __DIR__ . '/../api/routeros_api.class.php';
        $this->API = new RouterosAPI();
        $this->API->debug = false;
        $this->API->timeout = 5;
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new OptimizedRouterAPI();
        }
        return self::$instance;
    }
    
    public function connect() {
        if (!$this->connected) {
            $this->connected = $this->API->connect(MT_SERVER, MT_USERNAME, MT_PASSWORD, MT_PORT);
        }
        return $this->connected;
    }
    
    public function disconnect() {
        // Only disconnect when explicitly needed
        if ($this->connected) {
            $this->API->disconnect();
            $this->connected = false;
        }
    }
    
    public function comm($command, $parameters = array()) {
        if (!$this->connected && !$this->connect()) {
            throw new Exception('Failed to connect to MikroTik');
        }
        return $this->API->comm($command, $parameters);
    }
}

// Usage example:
// $api = OptimizedRouterAPI::getInstance();
// $result = $api->comm("/ppp/secret/print");
