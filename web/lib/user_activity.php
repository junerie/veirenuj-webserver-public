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

header('Content-Type: application/json');

// Simple cache system - cache data for 60 seconds (increased from 30 seconds to reduce API calls)
$cacheFile = __DIR__ . '/user_activity_data.json';
$cacheTime = 60; // seconds (increased from 30 seconds)

// Check if cache file exists and is recent
if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTime) {
    // Return cached data
    $cachedData = file_get_contents($cacheFile);
    if ($cachedData) {
        // Parse JSON and check if it has the new structure
        $data = json_decode($cachedData, true);
        if ($data) {
            // If it's the new structure with application_activity, return it as is
            if (isset($data['application_activity'])) {
                echo $cachedData;
                exit;
            }
            // If it's the old structure with website_activity, convert it
            else if (isset($data['website_activity'])) {
                $data['application_activity'] = $data['website_activity'];
                unset($data['website_activity']);
                echo json_encode($data);
                exit;
            }
        }
    }
}

// If no cache or cache expired, return empty data with longer cache time message
echo json_encode([
    'timestamp' => date('Y-m-d H:i:s'),
    'active_users' => [],
    'application_activity' => [],
    'message' => 'No recent activity data available. Click "Refresh Activity" to generate data.'
]);
?>