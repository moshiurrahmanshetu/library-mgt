<?php
/**
 * Authentication & Session Guard Helpers
 * Library Management System - Phase 1
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    // Configure secure session cookie settings
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// Require database config for constants and DB access
require_once dirname(__DIR__) . '/config/database.php';

/**
 * Check if a user is currently logged in.
 *
 * @return bool
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Enforce that the user must be logged in to view the page.
 * If not authenticated, redirects to login page.
 *
 * @return void
 */
function require_login() {
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to access this page.');
        header("Location: " . BASE_URL . "auth/login.php");
        exit;
    }
}

/**
 * Enforce role-based access control.
 *
 * @param array|string $allowed_roles Role name or array of role names (e.g. 'admin' or ['admin', 'librarian'])
 * @return void
 */
function require_role($allowed_roles) {
    require_login();

    if (!is_array($allowed_roles)) {
        $allowed_roles = [$allowed_roles];
    }

    $current_role = isset($_SESSION['role']) ? strtolower($_SESSION['role']) : '';

    if (!in_array($current_role, array_map('strtolower', $allowed_roles), true)) {
        set_flash('error', 'Unauthorized access: You do not have permission to view that page.');
        header("Location: " . BASE_URL . "dashboard/index.php");
        exit;
    }
}

/**
 * Check if the currently authenticated user has a specific permission key.
 * Uses cached session permissions with a fallback to live database lookup.
 *
 * @param string $permission_key
 * @return bool
 */
function has_permission($permission_key) {
    if (!is_logged_in()) {
        return false;
    }

    $permission_key = trim((string)$permission_key);
    if (empty($permission_key)) {
        return false;
    }

    // 1. If permissions array is cached in session, check directly
    if (isset($_SESSION['permissions']) && is_array($_SESSION['permissions'])) {
        return in_array($permission_key, $_SESSION['permissions'], true);
    }

    // 2. Fallback to live database query
    try {
        $db = getDBConnection();
        $role_id = isset($_SESSION['role_id']) ? (int)$_SESSION['role_id'] : 0;

        if ($role_id <= 0 && isset($_SESSION['user_id'])) {
            $u_stmt = $db->prepare("SELECT role_id FROM users WHERE id = :id LIMIT 1");
            $u_stmt->execute([':id' => (int)$_SESSION['user_id']]);
            $u_row = $u_stmt->fetch();
            $role_id = $u_row ? (int)$u_row['role_id'] : 0;
            if ($role_id > 0) {
                $_SESSION['role_id'] = $role_id;
            }
        }

        if ($role_id <= 0) {
            return false;
        }

        $stmt = $db->prepare("
            SELECT COUNT(*) AS allowed
            FROM role_permissions rp
            INNER JOIN permissions p ON rp.permission_id = p.id
            WHERE rp.role_id = :role_id AND p.permission_key = :perm_key
        ");
        $stmt->execute([':role_id' => $role_id, ':perm_key' => $permission_key]);
        $row = $stmt->fetch();

        return ($row && (int)$row['allowed'] > 0);
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Sanitize output string to prevent Cross-Site Scripting (XSS).
 *
 * @param string|null $data
 * @return string
 */
function sanitize($data) {
    if ($data === null) {
        return '';
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * Set a session flash message.
 *
 * @param string $type ('success', 'error', 'warning', 'info')
 * @param string $message
 * @return void
 */
function set_flash($type, $message) {
    $_SESSION['flash'][$type] = $message;
}

/**
 * Retrieve and clear a flash message.
 *
 * @param string|null $type Specific flash type, or null to get all
 * @return mixed
 */
function get_flash($type = null) {
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    if ($type !== null) {
        if (isset($_SESSION['flash'][$type])) {
            $msg = $_SESSION['flash'][$type];
            unset($_SESSION['flash'][$type]);
            return $msg;
        }
        return null;
    }

    $flashes = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flashes;
}

/**
 * Render flash messages as Bootstrap alerts.
 *
 * @return string HTML alert string
 */
function display_flash_messages() {
    $flashes = get_flash();
    if (!$flashes || !is_array($flashes)) {
        return '';
    }

    $html = '';
    $bootstrap_types = [
        'error'   => 'danger',
        'success' => 'success',
        'warning' => 'warning',
        'info'    => 'info'
    ];

    foreach ($flashes as $type => $message) {
        $alert_class = isset($bootstrap_types[$type]) ? $bootstrap_types[$type] : 'secondary';
        $icon = match($type) {
            'error'   => 'bi-exclamation-octagon-fill',
            'success' => 'bi-check-circle-fill',
            'warning' => 'bi-exclamation-triangle-fill',
            default   => 'bi-info-circle-fill'
        };

        $html .= '<div class="alert alert-' . $alert_class . ' alert-dismissible fade show d-flex align-items-center mb-4 shadow-sm" role="alert">';
        $html .= '<i class="bi ' . $icon . ' me-2 flex-shrink-0 fs-5"></i>';
        $html .= '<div>' . sanitize($message) . '</div>';
        $html .= '<button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>';
        $html .= '</div>';
    }

    return $html;
}

/**
 * Get full URL to user avatar with fallback to default placeholder.
 *
 * @param string|null $avatar_path
 * @return string
 */
function get_avatar_url($avatar_path = null) {
    if (empty($avatar_path)) {
        $avatar_path = isset($_SESSION['avatar']) ? $_SESSION['avatar'] : 'assets/images/default-avatar.svg';
    }

    // Normalize slashes
    $avatar_path = str_replace('\\', '/', $avatar_path);

    // If it's already an absolute or external URL, return it
    if (preg_match('#^(http|https)://#i', $avatar_path)) {
        return $avatar_path;
    }

    // Check if the physical file exists
    $physical_path = ROOT_PATH . ltrim($avatar_path, '/');
    if (file_exists($physical_path)) {
        return BASE_URL . ltrim($avatar_path, '/');
    }

    return BASE_URL . 'assets/images/default-avatar.svg';
}
