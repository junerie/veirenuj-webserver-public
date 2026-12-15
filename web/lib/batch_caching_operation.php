<?php
/**
 * Batch operations for PPP management
 * Author: Junerie N. Vicoy
 */

// Include required files
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../api/routeros_api.class.php';
require_once __DIR__ . '/optimized_api.php';

/**
 * Batch create PPP secrets
 * @param array $users Array of user data
 * @return array Results of batch operation
 */
function batchCreatePPPSecrets($users) {
    $api = OptimizedRouterAPI::getInstance();
    $results = array();
    
    if (!$api->connect()) {
        throw new Exception('Failed to connect to MikroTik');
    }
    
    foreach ($users as $user) {
        try {
            $command = array(
                "name" => $user['username'],
                "password" => $user['password'],
                "profile" => $user['profile'],
                "service" => $user['service'] ?? 'ppp'
            );
            
            // Add optional parameters
            if (!empty($user['local_address'])) {
                $command["local-address"] = $user['local_address'];
            }
            if (!empty($user['remote_address'])) {
                $command["remote-address"] = $user['remote_address'];
            }
            if (!empty($user['comment'])) {
                $command["comment"] = $user['comment'];
            }
            
            $result = $api->comm("/ppp/secret/add", $command);
            
            $results[] = array(
                'username' => $user['username'],
                'success' => $result !== false,
                'result' => $result
            );
        } catch (Exception $e) {
            $results[] = array(
                'username' => $user['username'],
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    return $results;
}

/**
 * Batch disable PPP secrets
 * @param array $usernames Array of usernames to disable
 * @return array Results of batch operation
 */
function batchDisablePPPSecrets($usernames) {
    $api = OptimizedRouterAPI::getInstance();
    $results = array();
    
    if (!$api->connect()) {
        throw new Exception('Failed to connect to MikroTik');
    }
    
    foreach ($usernames as $username) {
        try {
            $result = $api->comm("/ppp/secret/disable", array(".id" => $username));
            
            $results[] = array(
                'username' => $username,
                'success' => $result !== false,
                'result' => $result
            );
        } catch (Exception $e) {
            $results[] = array(
                'username' => $username,
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    return $results;
}

/**
 * Batch remove PPP secrets
 * @param array $usernames Array of usernames to remove
 * @return array Results of batch operation
 */
function batchRemovePPPSecrets($usernames) {
    $api = OptimizedRouterAPI::getInstance();
    $results = array();
    
    if (!$api->connect()) {
        throw new Exception('Failed to connect to MikroTik');
    }
    
    foreach ($usernames as $username) {
        try {
            $result = $api->comm("/ppp/secret/remove", array(".id" => $username));
            
            $results[] = array(
                'username' => $username,
                'success' => $result !== false,
                'result' => $result
            );
        } catch (Exception $e) {
            $results[] = array(
                'username' => $username,
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    return $results;
}

/**
 * Get PPP secrets with pagination
 * @param int $limit Number of records to retrieve
 * @param int $offset Offset for pagination
 * @return array PPP secrets
 */
function getPPPSecretsPaginated($limit = 50, $offset = 0) {
    $api = OptimizedRouterAPI::getInstance();
    
    if (!$api->connect()) {
        throw new Exception('Failed to connect to MikroTik');
    }
    
    // Use proplist to limit data transfer
    $command = array(
        "limit" => $limit,
        "offset" => $offset
    );
    
    return $api->comm("/ppp/secret/print", $command);
}
?>