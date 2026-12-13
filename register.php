
<?php

session_start();

require_once 'dbcon.php';

// Already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$error = '';

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Registration
if (isset($_POST['register'])) {

    // CSRF Validation
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {

        $error = 'Invalid request. Please try again.';

    } else {

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Basic Validation
        if ($name === '' || strlen($name) > 100) {

            $error = 'Please enter a valid name.';

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {

            $error = 'Please enter a valid email address.';

        } elseif (strlen($password) < 8) {

            $error = 'Password must be at least 8 characters.';

        } elseif ($password !== $confirm_password) {

            $error = 'Passwords do not match.';

        } else {

            // Check Duplicate Email

            $query = "SELECT id FROM users WHERE email = ?";

            $stmt = mysqli_prepare($connection, $query);

            mysqli_stmt_bind_param($stmt, "s", $email);

            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) > 0) {

                $error = 'Email already exists.';

            }

            mysqli_stmt_close($stmt);

            // Continue Registration

            if ($error === '') {

                $image_name = null;
                $uploaded_path = null;

                // Profile Image Upload (Optional)

                if (
                    isset($_FILES['profile_image']) &&
                    $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE
                ) {

                    $file = $_FILES['profile_image'];

                    // Check Upload Error

                    if ($file['error'] !== UPLOAD_ERR_OK) {

                        $error = 'Image upload failed.';

                    // Check Temporary File

                    } elseif (!is_uploaded_file($file['tmp_name'])) {

                        $error = 'Temporary uploaded file not found.';

                    // Check File Size

                    } elseif ($file['size'] > 2 * 1024 * 1024) {

                        $error = 'Image must be less than 2MB.';

                    } else {

                        // MIME Type Validation

                        $finfo = finfo_open(FILEINFO_MIME_TYPE);

                        if ($finfo === false) {

                            $error = 'Could not validate image type.';

                        } else {

                            $mime_type = finfo_file(
                                $finfo,
                                $file['tmp_name']
                            );

                            finfo_close($finfo);

                            $allowed_types = [
                                'image/jpeg' => 'jpg',
                                'image/png'  => 'png',
                                'image/webp' => 'webp'
                            ];

                            if (
                                $mime_type === false ||
                                !isset($allowed_types[$mime_type])
                            ) {

                                $error = 'Only JPG, PNG and WEBP images are allowed.';

                            } else {

                                // Generate Random Image Name

                                $image_name = bin2hex(random_bytes(16))
                                    . '.' . $allowed_types[$mime_type];

                                // Upload Directory

                                $upload_dir = __DIR__ . '/uploads/';

                                if (!is_dir($upload_dir)) {

                                    mkdir($upload_dir, 0755, true);

                                }

                                // Check Directory Permission

                                if (!is_writable($upload_dir)) {

                                    $error = 'Upload folder is not writable.';

                                } else {

                                    $uploaded_path = $upload_dir . $image_name;

                                    // Move Uploaded Image

                                    if (!move_uploaded_file(
                                        $file['tmp_name'],
                                        $uploaded_path
                                    )) {

                                        $error = 'Could not save profile image.';

                                    }

                                }

                            }

                        }

                    }

                }

                // Insert User into Database

                if ($error === '') {

                    $hashed_password = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $query = "INSERT INTO users
                    (name, email, password, profile_image)
                    VALUES (?, ?, ?, ?)";

                    $stmt = mysqli_prepare($connection, $query);

                    mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $hashed_password, $image_name
                    );

                    try {

                        mysqli_stmt_execute($stmt);

                        mysqli_stmt_close($stmt);

                        // Regenerate CSRF Token
                        unset($_SESSION['csrf_token']);

                        header('Location: login.php?msg=registered');
                        exit();

                    } catch (mysqli_sql_exception $e) {

                        // Delete Uploaded Image if Database Insert Fails

                        if (
                            $uploaded_path !== null &&
                            file_exists($uploaded_path)
                        ) {

                            unlink($uploaded_path);

                        }

                        error_log($e->getMessage());

                        $error = 'Registration failed. Please try again.';

                        mysqli_stmt_close($stmt);

                    }

                }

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

    <title>Register - User Auth System</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
    rel="stylesheet">

    <link rel="stylesheet" href="style.css">

</head>

<body>

<div class="auth-wrapper">

    <div class="auth-card">

        <h2 class="text-center mb-2">Create Account</h2>

        <p class="text-center text-muted mb-4">
            Register to get started
        </p>

        <?php if ($error !== ''): ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <form action="" method="POST" enctype="multipart/form-data">

            <input type="hidden" name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <div class="mb-3">

                <label class="form-label">Full Name</label>

                <input type="text" name="name"
                class="form-control" maxlength="100"
                value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                required>

            </div>

            <div class="mb-3">

                <label class="form-label">Email Address</label>

                <input type="email" name="email"
                class="form-control" maxlength="150"
                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                required>

            </div>

            <div class="mb-3">

                <label class="form-label">Password</label>

                <input type="password" name="password"
                class="form-control" minlength="8" required>

            </div>

            <div class="mb-3">

                <label class="form-label">Confirm Password</label>

                <input type="password" name="confirm_password"
                class="form-control" minlength="8" required>

            </div>

            <div class="mb-4">

                <label class="form-label">Profile Photo (Optional)</label>

                <input type="file" name="profile_image"
                class="form-control"
                accept=".jpg,.jpeg,.png,.webp">

                <small class="text-muted">Maximum size: 2MB</small>

            </div>

            <button type="submit" name="register"
            class="btn btn-primary w-100">

                Register

            </button>

        </form>

        <p class="text-center mt-4 mb-0">

            Already have an account?

            <a href="login.php">Login</a>

        </p>

    </div>

</div>

</body>
</html>