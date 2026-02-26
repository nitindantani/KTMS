<?php
/**
 * TollTrack Pro — Index Entry Point
 */

require_once 'config/bootstrap.php';
require_once 'config/auth.php';

// If logged in, redirect to dashboard
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

// Otherwise redirect to login
header('Location: login.php');
exit;
?>