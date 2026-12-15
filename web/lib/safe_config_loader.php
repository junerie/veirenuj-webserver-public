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
 * Safe config loader that only loads MikroTik settings
 * Avoids database connection issues
 */

function loadMikroTikConfig($config_path = null) {
    if (!$config_path) {
        // Try local config first
        $config_path = __DIR__ . '/../config/config.php';
        if (!file_exists($config_path)) {
            $config_path = 'C:\xampp\htdocs\config\config.php';
        }
    }
    
    if (!file_exists($config_path)) {
        return false;
    }
    
    // Read file content and extract only what we need
    $content = file_get_contents($config_path);
    
    // Extract MikroTik constants
    $config = [];
    
    if (preg_match("/define\('MT_SERVER',\s*'([^']+)'\)/", $content, $matches)) {
        $config['MT_SERVER'] = $matches[1];
    }
    if (preg_match("/define\('MT_USERNAME',\s*'([^']+)'\)/", $content, $matches)) {
        $config['MT_USERNAME'] = $matches[1];
    }
    if (preg_match("/define\('MT_PASSWORD',\s*'([^']+)'\)/", $content, $matches)) {
        $config['MT_PASSWORD'] = $matches[1];
    }
    if (preg_match("/define\('MT_PORT',\s*'([^']+)'\)/", $content, $matches)) {
        $config['MT_PORT'] = $matches[1];
    }
    
    return $config;
}

function defineMikroTikConstants($config) {
    if (isset($config['MT_SERVER']) && !defined('MT_SERVER')) {
        define('MT_SERVER', $config['MT_SERVER']);
    }
    if (isset($config['MT_USERNAME']) && !defined('MT_USERNAME')) {
        define('MT_USERNAME', $config['MT_USERNAME']);
    }
    if (isset($config['MT_PASSWORD']) && !defined('MT_PASSWORD')) {
        define('MT_PASSWORD', $config['MT_PASSWORD']);
    }
    if (isset($config['MT_PORT']) && !defined('MT_PORT')) {
        define('MT_PORT', $config['MT_PORT']);
    }
}
?>