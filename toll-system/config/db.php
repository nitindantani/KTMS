<?php
/**
 * Quick PDO accessor
 * Usage: require 'config/db.php'; // $pdo is now available
 */

require_once __DIR__ . '/Database.php';

$pdo = Database::getInstance()->getConnection();
?>