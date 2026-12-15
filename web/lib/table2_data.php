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
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    http_response_code(403);
    echo json_encode(["error"=>"Not logged in"]);
    exit;
}

error_reporting(0);
ini_set('display_errors', 0);

require_once "../api/routeros_api.class.php";
require_once "../config/config.php";

$API = new RouterosAPI();
$API->debug = false;

try {
    $connected = $API->connect(MT_SERVER, MT_USERNAME, MT_PASSWORD, MT_PORT);
    if (!$connected) {
        throw new Exception("Connection failed");
    }
} catch (Exception $e) {
    echo json_encode(["error"=>$e->getMessage()]);
    exit;
}

// Profiles
$profiles = ['PROFILE1','PROFILE2','PROFILE3','PROFILE4'];

// Prepare BarChart data
$chartData = [
    "labels" => [],
    "values" => []
];

foreach($profiles as $profile){
    $scripts = $API->comm("/system/script/print", ["?name"=>"Sales_$profile"]);
    if(!empty($scripts)){
        $parts = explode(",", $scripts[0]['comment'] ?? '');
        $income = isset($parts[1]) ? (float)$parts[1] : 0;
    } else {
        $income = 0;
    }
    $chartData["labels"][] = $profile;
    $chartData["values"][] = $income;
}

// Return JSON
header('Content-Type: application/json');
echo json_encode($chartData);
