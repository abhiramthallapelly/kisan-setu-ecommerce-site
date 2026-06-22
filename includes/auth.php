<?php
// includes/auth.php

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Require the user to be logged in to view the page.
 */
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header("Location: login.php?msg=login_required");
        exit;
    }
}

/**
 * Require the user to have specific role(s).
 * @param array|string $allowed_roles
 */
function require_role($allowed_roles) {
    require_login();
    
    if (is_string($allowed_roles)) {
        $allowed_roles = [$allowed_roles];
    }
    
    if (!isset($_SESSION['user_role']) || !in_array($_SESSION['user_role'], $allowed_roles)) {
        // Forbidden access
        echo "<div style='text-align: center; margin-top: 100px; font-family: sans-serif;'>";
        echo "<h1 style='color: #d32f2f;'><i class='fas fa-exclamation-triangle'></i> Access Denied</h1>";
        echo "<p>You do not have permission to access this page.</p>";
        echo "<a href='index.php' style='color: #2e7d32; text-decoration: underline; font-weight: bold;'>Return to Home</a>";
        echo "</div>";
        exit;
    }
}

/**
 * Check if a user is logged in.
 * @return bool
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}
?>
