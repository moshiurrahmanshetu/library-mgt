<?php
/**
 * Root Application Router
 * Library Management System - Phase 1
 */

require_once __DIR__ . '/includes/auth_check.php';

if (is_logged_in()) {
    header("Location: " . BASE_URL . "dashboard/index.php");
} else {
    header("Location: " . BASE_URL . "auth/login.php");
}
exit;
