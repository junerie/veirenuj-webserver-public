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
    $_SESSION  = array();
    session_destroy();
    
    // Check if this is an automatic logout
    if (isset($_GET['auto']) && $_GET['auto'] == '1') {
        // Redirect to login with auto logout message
        header('location: login.php?auto=1');
    } else {
        header('location: login.php');
    }
    exit;
?>