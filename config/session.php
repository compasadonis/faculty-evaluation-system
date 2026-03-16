<?php
// config/session.php
session_start();

class SessionManager {
    public static function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function setUser($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_type'] = $user['user_type'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
    }

    public static function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    public static function getUserType() {
        return $_SESSION['user_type'] ?? null;
    }

    public static function logout() {
        session_destroy();
    }

    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            header("Location: /login.php");
            exit();
        }
    }

    public static function requireUserType($type) {
        self::requireLogin();
        if ($_SESSION['user_type'] !== $type) {
            header("Location: /dashboard.php");
            exit();
        }
    }
}

SessionManager::startSession();
?>