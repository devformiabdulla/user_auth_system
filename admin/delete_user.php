
<?php

require_once 'admin_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

// CSRF Check
if (
    !isset($_POST['csrf_token']) ||
    !hash_equals($_SESSION['admin_csrf'], $_POST['csrf_token'])
) {
    exit('Invalid request.');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    exit('Invalid User ID.');
}

// Prevent deleting own account
if ($id == $_SESSION['admin_id']) {
    exit('You cannot delete your own admin account.');
}

// Get User Image
$query = "SELECT profile_image FROM users WHERE id = ? AND is_admin = 0";

$stmt = mysqli_prepare($connection, $query);

mysqli_stmt_bind_param($stmt, "i", $id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$user) {
    exit('User not found or unauthorized.');
}

// Delete User
$query = "DELETE FROM users WHERE id = ? AND is_admin = 0";

$stmt = mysqli_prepare($connection, $query);

mysqli_stmt_bind_param($stmt, "i", $id);

mysqli_stmt_execute($stmt);

$deleted = mysqli_stmt_affected_rows($stmt);

mysqli_stmt_close($stmt);

// Delete Profile Image
if ($deleted > 0 && !empty($user['profile_image'])) {

    $image_path = __DIR__ . '/../uploads/'
        . basename($user['profile_image']);

    if (is_file($image_path)) {
        unlink($image_path);
    }

}

header('Location: index.php?msg=deleted');
exit();

?>
