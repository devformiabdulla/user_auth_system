<?php

session_start();
require_once 'dbcon.php';

// Check Authentication

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

$error = '';
$success = '';

// CSRF Token

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get Current User

$query = "SELECT id, name, email, password, profile_image FROM users WHERE id = ?";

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


// Update Profile

if (isset($_POST['update_profile'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {

        $error = 'Invalid request. Please try again.';

    } else {

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        // Password Fields

        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        $change_password = false;
        $hashed_password = null;


        // Validate Name and Email

        if ($name === '' || strlen($name) > 100) {

            $error = 'Please enter a valid name.';

        } elseif (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 150
        ) {

            $error = 'Please enter a valid email.';

        }


        // Password Validation

        if ($error === '') {

            $password_fields = [ $current_password, $new_password, $confirm_password];

            $filled_password_fields = 0;

            foreach ($password_fields as $password_field) {

                if ($password_field !== '') {
                    $filled_password_fields++;
                }

            }

            // All Password Fields Must Be Filled

            if (
                $filled_password_fields > 0 &&
                $filled_password_fields < 3
            ) {

                $error = 'Please fill in all password fields.';

            } elseif ($filled_password_fields === 3) {

                // Verify Current Password

                if (!password_verify($current_password, $user['password'])) {

                    $error = 'Current password is incorrect.';

                } elseif (strlen($new_password) < 8) {

                    $error = 'New password must be at least 8 characters.';

                } elseif ($new_password !== $confirm_password) {

                    $error = 'New password and confirm password do not match.';

                } elseif (password_verify($new_password, $user['password'])) {

                    $error = 'New password must be different from current password.';

                } else {

                    $hashed_password = password_hash(
                        $new_password,
                        PASSWORD_DEFAULT
                    );

                    $change_password = true;

                }

            }

        }


        // Check Duplicate Email

        if ($error === '') {

            $query = "SELECT id FROM users
                      WHERE email = ? AND id != ?";

            $stmt = mysqli_prepare($connection, $query);

            mysqli_stmt_bind_param($stmt, "si", $email, $user_id);

            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) > 0) {

                $error = 'This email is already used by another account.';

            }

            mysqli_stmt_close($stmt);

        }


        // Profile Image Upload

        $new_image = null;
        $new_image_path = null;

        if (
            $error === '' &&
            isset($_FILES['profile_image']) &&
            $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            $file = $_FILES['profile_image'];

            if ($file['error'] !== UPLOAD_ERR_OK) {

                $error = 'Image upload failed.';

            } elseif ($file['size'] > 2 * 1024 * 1024) {

                $error = 'Image size must be less than 2MB.';

            } else {

                $finfo = finfo_open(FILEINFO_MIME_TYPE);

                $mime_type = finfo_file($finfo, $file['tmp_name']);

                finfo_close($finfo);

                $allowed_types = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($allowed_types[$mime_type])) {

                    $error = 'Only JPG, PNG and WEBP images are allowed.';

                } else {

                    $new_image = bin2hex(random_bytes(16))
                        . '.' . $allowed_types[$mime_type];

                    $upload_dir = __DIR__ . '/uploads/';

                    if (!is_dir($upload_dir)) {

                        mkdir($upload_dir, 0755, true);

                    }

                    $new_image_path = $upload_dir . $new_image;

                    if (!move_uploaded_file(
                        $file['tmp_name'],
                        $new_image_path
                    )) {

                        $error = 'Could not upload profile image.';

                    }

                }

            }

        }


        // Save Profile and Password

        if ($error === '') {

            try {

                // Image + Password Update

                if ($new_image !== null && $change_password) {

                    $query = "UPDATE users SET name = ?, email = ?, profile_image = ?, password = ? WHERE id = ?";

                    $stmt = mysqli_prepare($connection, $query);

                    mysqli_stmt_bind_param($stmt, "ssssi", $name, $email, $new_image,$hashed_password, $user_id);

                }

                // Only Image Update

                elseif ($new_image !== null) {

                    $query = "UPDATE users SET name = ?, email = ?, profile_image = ? WHERE id = ?";

                    $stmt = mysqli_prepare($connection, $query);

                    mysqli_stmt_bind_param($stmt, "sssi", $name, $email, $new_image, $user_id);

                }

                // Only Password Update

                elseif ($change_password) {

                    $query = "UPDATE users SET name = ?, email = ?, password = ? WHERE id = ?";

                    $stmt = mysqli_prepare($connection, $query);

                    mysqli_stmt_bind_param($stmt, "sssi", $name, $email, $hashed_password, $user_id);

                }

                // Only Name and Email Update

                else {

                    $query = "UPDATE users SET name = ?, email = ? WHERE id = ?";

                    $stmt = mysqli_prepare($connection, $query);

                    mysqli_stmt_bind_param($stmt, "ssi", $name, $email, $user_id);

                }


                mysqli_stmt_execute($stmt);

                mysqli_stmt_close($stmt);


                // Delete Old Profile Photo

                if ($new_image !== null) {

                    $old_image = $user['profile_image'];

                    if (
                        !empty($old_image) &&
                        preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $old_image)
                    ) {

                        $old_image_path = __DIR__ . '/uploads/' . $old_image;

                        if (is_file($old_image_path)) {

                            unlink($old_image_path);

                        }

                    }

                }


                // Update Session

                $_SESSION['name'] = $name;
                $_SESSION['email'] = $email;

                // Regenerate CSRF Token

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: dashboard.php?msg=updated');
                exit();


            } catch (mysqli_sql_exception $e) {

                if (
                    $new_image_path &&
                    file_exists($new_image_path)
                ) {

                    unlink($new_image_path);

                }

                error_log($e->getMessage());

                $error = 'Profile update failed. Please try again.';

            }

        }

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Edit Profile</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <style>
        body {
            background: #f4f6f9;
        }

        .profile-card {
            max-width: 550px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.06);
        }

        .profile-img,
        .profile-placeholder {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
        }

        .profile-placeholder {
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0d6efd;
            color: white;
            font-size: 35px;
        }

        .section-title {
            font-weight: 600;
            border-bottom: 1px solid #dee2e6;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
    </style>

</head>

<body>

<div class="container py-5">

    <div class="profile-card">

        <h3 class="text-center mb-4">
            <i class="bi bi-person-circle text-primary"></i>
            Edit Profile
        </h3>


        <!-- Error Message -->

        <?php if ($error !== ''): ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>

        <?php endif; ?>


        <form method="POST" enctype="multipart/form-data">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">


            <!-- Profile Information -->

            <h5 class="section-title">
                <i class="bi bi-person me-2"></i>
                Personal Information
            </h5>


            <div class="mb-3">

                <label class="form-label">Full Name</label>

                <input type="text" name="name" class="form-control" maxlength="100" value="<?= htmlspecialchars($_POST['name'] ?? $user['name'], ENT_QUOTES, 'UTF-8'); ?>" required>

            </div>


            <div class="mb-3">

                <label class="form-label">Email Address</label>

                <input type="email" name="email" class="form-control" maxlength="150" value="<?= htmlspecialchars($_POST['email'] ?? $user['email'], ENT_QUOTES, 'UTF-8'); ?>" required>

            </div>


            <!-- Profile Photo -->

            <div class="mb-4">

                <label class="form-label">Current Profile Photo</label>

                <div class="mb-3">

                    <?php if (
                        !empty($user['profile_image']) && preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $user['profile_image']) && is_file(__DIR__ . '/uploads/' . $user['profile_image'])
                    ): ?>

                        <img
                            src="<?= 'uploads/' . rawurlencode($user['profile_image']); ?>"
                            class="profile-img" alt="Current Photo">

                    <?php else: ?>

                        <div class="profile-placeholder">
                            <?= htmlspecialchars(strtoupper(substr($user['name'], 0, 1)), ENT_QUOTES, 'UTF-8'); ?>
                        </div>

                    <?php endif; ?>

                </div>


                <label class="form-label">Choose New Photo</label>

                <input type="file" name="profile_image" class="form-control" accept=".jpg,.jpeg,.png,.webp">

                <small class="text-muted">
                    JPG, PNG, WEBP - Maximum 2MB
                </small>

            </div>


            <!-- Change Password -->

            <h5 class="section-title mt-4">

                <i class="bi bi-shield-lock me-2"></i>
                Change Password

            </h5>

            <div class="alert alert-info">

                <i class="bi bi-info-circle me-1"></i>

                Leave password fields empty if you don't want to change your password.

            </div>


            <div class="mb-3">

                <label class="form-label">
                    Current Password
                </label>

                <input type="password" name="current_password" class="form-control" placeholder="Enter current password" autocomplete="current-password">

            </div>


            <div class="mb-3">

                <label class="form-label">
                    New Password
                </label>

                <input type="password" name="new_password" class="form-control" placeholder="Enter new password" minlength="8" autocomplete="new-password">

            </div>


            <div class="mb-4">

                <label class="form-label">
                    Confirm New Password
                </label>

                <input type="password" name="confirm_password" class="form-control" placeholder="Confirm new password" minlength="8" autocomplete="new-password">

            </div>


            <!-- Buttons -->

            <div class="d-grid gap-2 mt-4">

                <button type="submit" name="update_profile" class="btn btn-primary">

                    <i class="bi bi-save me-2"></i>
                    Save Changes

                </button>


                <a href="dashboard.php"
                   class="btn btn-outline-secondary">

                    <i class="bi bi-arrow-left me-2"></i>
                    Back to Dashboard

                </a>

            </div>

        </form>

    </div>

</div>

</body>
</html>