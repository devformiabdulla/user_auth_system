
<?php

session_start();

require_once 'dbcon.php';

// Check Login

if (!isset($_SESSION['user_id'])) {

    header('Location: login.php');
    exit();

}

$user_id = $_SESSION['user_id'];

// Get User Information

$query = "SELECT id, name, email, profile_image, created_at FROM users
          WHERE id = ?";

$stmt = mysqli_prepare($connection, $query);

mysqli_stmt_bind_param($stmt, "i", $user_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$user) {

    $_SESSION = [];

    session_destroy();

    header('Location: login.php');
    exit();

}

$profile_image = $user['profile_image'];

?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Dashboard</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
    rel="stylesheet">

    <link rel="stylesheet" href="style.css">

</head>

<body>

<nav class="navbar navbar-dark bg-primary">

    <div class="container">

        <a class="navbar-brand fw-bold" href="dashboard.php">
            User Dashboard
        </a>

        <a href="logout.php" class="btn btn-light btn-sm">
            Logout
        </a>

    </div>

</nav>

<div class="container py-5">

    <div class="profile-card mx-auto">

        <h3 class="text-center mb-2">

            Welcome,
            <?= htmlspecialchars($user['name']) ?>

            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'updated'): ?>

                <div class="alert alert-success">
                    Profile updated successfully!
                </div>

            <?php endif; ?>

        </h3>

        <p class="text-center text-muted mb-4">
            Your Account Information
        </p>

        <div class="text-center mb-4">

            <?php if (
                !empty($profile_image) &&
                preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $profile_image) &&
                is_file(__DIR__ . '/uploads/' . $profile_image)
            ): ?>

                <img
                    src="<?= 'uploads/' . rawurlencode($profile_image) ?>"
                    class="profile-img"
                    alt="Profile Photo"
                >

            <?php else: ?>

                <div class="profile-placeholder">
                    <?= htmlspecialchars(strtoupper(substr($user['name'], 0, 1))) ?>
                </div>

            <?php endif; ?>

        </div>

        <div class="profile-info">

            <p>
                <strong>Full Name:</strong>
                <?= htmlspecialchars($user['name']) ?>
            </p>

            <p>
                <strong>Email:</strong>
                <?= htmlspecialchars($user['email']) ?>
            </p>

            <p>
                <strong>Account Created:</strong>
                <?= htmlspecialchars($user['created_at']) ?>
            </p>

        </div>

        <div class="d-grid gap-2 mt-4">

            <a href="edit_profile.php"
            class="btn btn-primary">
                Edit Profile & Change Photo
            </a>

            <a href="logout.php"
            class="btn btn-outline-danger">
                Logout
            </a>

        </div>

    </div>

</div>

</body>
</html>