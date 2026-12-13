
<?php

require_once 'admin_check.php';

function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    exit('Invalid User ID');
}

// Get User
$query = "SELECT id, name, email, profile_image
          FROM users
          WHERE id = ? AND is_admin = 0";

$stmt = mysqli_prepare($connection, $query);

mysqli_stmt_bind_param($stmt, "i", $id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$user) {
    exit('User not found.');
}

$error = '';

if (isset($_POST['update_user'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['admin_csrf'], $_POST['csrf_token'])
    ) {

        $error = 'Invalid request.';

    } else {

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        $image_name = $user['profile_image'];
        $new_uploaded_path = null;

        if ($name === '' || strlen($name) > 100) {

            $error = 'Enter a valid name.';

        } elseif (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 150
        ) {

            $error = 'Enter a valid email.';

        } else {

            // Check Duplicate Email

            $query = "SELECT id FROM users
                      WHERE email = ? AND id != ?";

            $stmt = mysqli_prepare($connection, $query);

            mysqli_stmt_bind_param($stmt, "si", $email, $id);

            mysqli_stmt_execute($stmt);

            $check = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($check) > 0) {
                $error = 'Email already exists.';
            }

            mysqli_stmt_close($stmt);

        }

        // Profile Image Update (Optional)

        if (
            $error === '' &&
            isset($_FILES['profile_image']) &&
            $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            $file = $_FILES['profile_image'];

            if ($file['error'] !== UPLOAD_ERR_OK) {

                $error = 'Image upload failed.';

            } elseif (!is_uploaded_file($file['tmp_name'])) {

                $error = 'Invalid uploaded file.';

            } elseif ($file['size'] > 2 * 1024 * 1024) {

                $error = 'Image must be less than 2MB.';

            } else {

                $finfo = finfo_open(FILEINFO_MIME_TYPE);

                if ($finfo === false) {

                    $error = 'Could not validate image.';

                } else {

                    $mime = finfo_file($finfo, $file['tmp_name']);

                    finfo_close($finfo);

                    $allowed = [
                        'image/jpeg' => 'jpg',
                        'image/png'  => 'png',
                        'image/webp' => 'webp'
                    ];

                    if ($mime === false || !isset($allowed[$mime])) {

                        $error = 'Only JPG, PNG and WEBP allowed.';

                    } else {

                        $upload_dir = __DIR__ . '/../uploads/';

                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }

                        if (!is_writable($upload_dir)) {

                            $error = 'Upload folder is not writable.';

                        } else {

                            $image_name = bin2hex(random_bytes(16))
                                . '.' . $allowed[$mime];

                            $new_uploaded_path = $upload_dir . $image_name;

                            if (!move_uploaded_file(
                                $file['tmp_name'],
                                $new_uploaded_path
                            )) {

                                $error = 'Could not save image.';

                            }

                        }

                    }

                }

            }

        }

        // Update Database

        if ($error === '') {

            try {

                $query = "UPDATE users
                          SET name = ?, email = ?, profile_image = ?
                          WHERE id = ? AND is_admin = 0";

                $stmt = mysqli_prepare($connection, $query);

                mysqli_stmt_bind_param(
                    $stmt,
                    "sssi",
                    $name,
                    $email,
                    $image_name,
                    $id
                );

                mysqli_stmt_execute($stmt);

                mysqli_stmt_close($stmt);

                // Delete Old Image After Successful Update

                if (
                    $new_uploaded_path !== null &&
                    !empty($user['profile_image'])
                ) {

                    $old_image = __DIR__ . '/../uploads/'
                        . basename($user['profile_image']);

                    if (is_file($old_image)) {
                        unlink($old_image);
                    }

                }

                header('Location: index.php?msg=updated');
                exit();

            } catch (mysqli_sql_exception $e) {

                if (
                    $new_uploaded_path !== null &&
                    file_exists($new_uploaded_path)
                ) {
                    unlink($new_uploaded_path);
                }

                error_log($e->getMessage());

                $error = 'User update failed.';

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

    <title>Edit User</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

</head>

<body class="bg-light">

<div class="container py-5">

    <div class="card shadow mx-auto" style="max-width:600px;">

        <div class="card-body p-4">

            <h3 class="mb-4">Edit User</h3>

            <?php if ($error !== ''): ?>

                <div class="alert alert-danger">
                    <?= e($error); ?>
                </div>

            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e($_SESSION['admin_csrf']); ?>">

                <div class="mb-3">

                    <label class="form-label">Full Name</label>

                    <input type="text"
                           name="name"
                           class="form-control"
                           value="<?= e($_POST['name'] ?? $user['name']); ?>"
                           required>

                </div>

                <div class="mb-3">

                    <label class="form-label">Email</label>

                    <input type="email"
                           name="email"
                           class="form-control"
                           value="<?= e($_POST['email'] ?? $user['email']); ?>"
                           required>

                </div>

                <div class="mb-3">

                    <label class="form-label">Current Profile Photo</label>

                    <?php if (!empty($user['profile_image'])): ?>

                        <div class="mb-2">

                            <img
                                src="../uploads/<?= rawurlencode(basename($user['profile_image'])); ?>"
                                width="100"
                                height="100"
                                class="rounded-circle"
                                style="object-fit:cover"
                                alt="Profile">

                        </div>

                    <?php else: ?>

                        <p>No Profile Photo</p>

                    <?php endif; ?>

                    <input type="file"
                           name="profile_image"
                           class="form-control"
                           accept=".jpg,.jpeg,.png,.webp">

                    <small class="text-muted">
                        Optional. Maximum size 2MB.
                    </small>

                </div>

                <button type="submit"
                        name="update_user"
                        class="btn btn-primary">
                    Update User
                </button>

                <a href="index.php"
                   class="btn btn-secondary">
                    Back
                </a>

            </form>

        </div>

    </div>

</div>

</body>
</html>
