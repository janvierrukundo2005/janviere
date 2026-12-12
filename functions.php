<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function loggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!loggedIn()) {
        header("Location: login.php");
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if ($_SESSION['role'] != 'admin') {
        die("Access denied. Administrator only.");
    }
}

function logAction($conn, $action, $description) {
    $user_id = $_SESSION['user_id'] ?? null;
    $stmt = mysqli_prepare($conn, "INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "iss", $user_id, $action, $description);
    mysqli_stmt_execute($stmt);
}

function canUseFamily($conn, $family_id) {
    if ($_SESSION['role'] == 'admin') {
        return true;
    }

    if ($_SESSION['role'] == 'family') {
        return intval($_SESSION['family_id']) == intval($family_id);
    }

    if ($_SESSION['role'] == 'intore') {
        $stmt = mysqli_prepare($conn, "SELECT f.family_id
            FROM families f
            JOIN villages v ON f.village_id = v.village_id
            JOIN cells c ON v.cell_id = c.cell_id
            JOIN sectors s ON c.sector_id = s.sector_id
            WHERE f.family_id = ? AND s.sector_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $family_id, $_SESSION['sector_id']);
        mysqli_stmt_execute($stmt);
        return mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
    }

    return false;
}

function getFamilyIdForPage($conn) {
    if ($_SESSION['role'] == 'family') {
        return intval($_SESSION['family_id']);
    }
    $family_id = intval($_GET['family_id'] ?? $_POST['family_id'] ?? 0);
    if ($family_id > 0 && canUseFamily($conn, $family_id)) {
        return $family_id;
    }
    return 0;
}
?>