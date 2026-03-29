<?php
/**
 * Logout Page
 * Library Management System
 */

session_start();

// Destroy session
session_destroy();

// Redirect to login
header('Location: index.php');
exit();
?>
