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
require('../api/routeros_api.class.php');
require('../config/config.php');

$API = new RouterosAPI();
$API->debug = false;

if (!$API->connect(MT_SERVER, MT_USERNAME, MT_PASSWORD, MT_PORT)) {
    die('<div class="alert alert-danger">Failed to connect to MikroTik</div>');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vendo     = $_POST['vendo'] ?? '';
    $qty       = max(1, (int)($_POST['qty'] ?? 1));
    $price     = (float)($_POST['price'] ?? 0);
    $server    = $_POST['server'] ?? 'all';
    $TagColor  = $_POST['TagColor'] ?? '#ffea8f';
    $user      = $_POST['user'] ?? 'vc';
    $prefix    = $_POST['prefix'] ?? '';
    $userl     = max(6, (int)(($_POST['userl'] ?? 6) - strlen($prefix)));
    $char      = $_POST['char'] ?? 1;
    $profile   = $_POST['profile'] ?? 'default';

    // Voucher Duration
    $durM = (int)($_POST['durM'] ?? 0);
    $durH = (int)($_POST['durH'] ?? 0);
    $durD = (int)($_POST['durD'] ?? 0);
    $duration = $durM + ($durH * 60) + ($durD * 1440);

    // Validity Duration
    $valD = (int)($_POST['valD'] ?? 0);
    $valH = (int)($_POST['valH'] ?? 0);
    $valM = (int)($_POST['valM'] ?? 0);
    $validity = $valM + ($valH * 60) + ($valD * 1440);

    $datalimit = ((int)($_POST['datalimit'] ?? 0)) * ($_POST['mbgb'] ?? 1048576);

    function generateUser($length = 6, $charType = 1) {
        $charsList = [
            1=>'0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ',
            2=>'abcdefghijklmnopqrstuvwxyz',
            3=>'0123456789',
            4=>'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
            5=>'aBcDef0123456789',
            6=>'aBc234',
            7=>'@B$CDE%',
            8=>'@B1C%E3'
        ];
        $chars = $charsList[$charType] ?? $charsList[1];
        return substr(str_shuffle($chars), -$length);
    }

   // ✅ Prepare TXT file path with profile name (stable path)
$dirPath = realpath("/var/www/veiren/web/data/generate_code/");

if ($dirPath === false) {
    // fallback in case folder not found
    $dirPath = "/var/www/veiren/web/data/generate_code/";
}

if (!is_dir($dirPath)) {
    mkdir($dirPath, 0777, true);
}

$txtPath = $dirPath . "/" . strtolower($profile) . "_" . date("Y-m-d_H-i-s") . ".txt";

$voucherFile = fopen($txtPath, "w");
if (!$voucherFile) {
    die('<div class="alert alert-danger">Failed to create voucher file: ' . htmlspecialchars(error_get_last()['message'] ?? 'Unknown error') . '</div>');
}


    echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Vouchers</title>
    <style>
    .voucher-container {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 6px;
    }
    .voucher {
        width:100%;
        border:1px solid #000;
        border-radius:6px;
        background:#fff;
        font-family:Arial, sans-serif;
        box-sizing: border-box;
    }
    .voucher td { font-size:12px; padding:2px; vertical-align: middle; }
    .price-cell {
        font-weight:700;
        border-right:1px solid #000;
        background-color: var(--tag-color, #ffea8f);
        text-align:center;
        font-size:14px;
        writing-mode: vertical-rl;
        text-orientation: upright;
        white-space: nowrap;
        width: 30px;
        padding: 2px;
        box-sizing: border-box;
    }
    </style>
    </head><body>";

    echo '<div class="voucher-container">';

    for ($i = 1; $i <= $qty; $i++) {
        $username = $prefix . generateUser($userl, $char);
        $password = ($user == "vc") ? $username : '';

        // Format duration for comment (lowercase)
        $durText = "unlimited";
        if ($duration > 0) {
            if ($duration >= 1440) $durText = floor($duration / 1440)."d";
            elseif ($duration >= 60) $durText = floor($duration / 60)."h";
            else $durText = $duration."m";
        }

        // Format validity for comment (lowercase)
        $valText = "unlimited";
        if ($validity > 0) {
            if ($validity >= 1440) $valText = floor($validity / 1440)."d";
            elseif ($validity >= 60) $valText = floor($validity / 60)."h";
            else $valText = $validity."m";
        }

        $params = [
            "name"     => $username,
            "password" => $password,
            "profile"  => $profile,
            "comment"  => strtolower($profile) . "|" . $price . "|" . $durText . "|" . $valText,
            "limit-bytes-total" => $datalimit
        ];

        if ($server !== "all") $params["server"] = $server;
        if ($duration > 0) $params["limit-uptime"] = $duration . "m";

        $response = $API->comm("/ip/hotspot/user/add", $params);
        if (!$response) echo "Failed to add user: $username<br>";

        // ✅ Write voucher info to TXT file
        fwrite($voucherFile, "Code: $username | Duration: $durText | Validity: $valText | Price: ₱" . number_format($price, 2) . PHP_EOL);

        echo '
        <table class="voucher">
            <tr>
                <td class="price-cell" style="--tag-color:' . $TagColor . '" rowspan="' . ($validity > 0 ? 4 : 3) . '">₱' . number_format($price,2) . '</td>
                <td style="font-weight:700; text-align:center;" colspan="2">' . htmlspecialchars($vendo) . '</td>
            </tr>
            <tr>
                <td colspan="2" style="text-align:center; font-weight:700;font-size:15px;">Code: ' . $username . '</td>
            </tr>
            <tr>
                <td colspan="2">Duration: ' . $durText . '</td>
            </tr>';

        if ($validity > 0) {
            echo '
            <tr>
                <td colspan="2">Validity: ' . $valText . '</td>
            </tr>';
        }

        echo '</table>';
    }

    fclose($voucherFile); // ✅ Close file after writing all vouchers

    echo '</div><p>Voucher file saved to: ' . htmlspecialchars($txtPath) . '</p></body></html>';
}
?>
