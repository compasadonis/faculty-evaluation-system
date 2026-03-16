<?php
// dashboard.php
require_once 'config/session.php';

if (!SessionManager::isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$userType = $_SESSION['user_type'];

switch ($userType) {
    case 'student':
        header("Location: student/dashboard.php");
        break;
    case 'faculty':
        header("Location: faculty/dashboard.php");
        break;
    case 'admin':
        header("Location: admin/dashboard.php");
        break;
    default:
        SessionManager::logout();
        header("Location: login.php");
}
exit();
?>