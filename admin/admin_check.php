
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../dbcon.php';

if (!isset($_SESSION['admin_id'])) {

    header('Location: login.php');
    exit();

}

$admin_id = $_SESSION['admin_id'];

$query = "SELECT id, name, is_admin FROM users WHERE id = ? AND is_admin = 1 LIMIT 1";

$stmt = mysqli_prepare($connection, $query);

mysqli_stmt_bind_param($stmt, "i", $admin_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$current_admin = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$current_admin) {

    session_unset();
    session_destroy();

    header('Location: login.php');
    exit();

}

if (empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
}

?>