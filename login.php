
<?php

session_start();

require_once 'dbcon.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$error = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (isset($_POST['login'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {

        $error = 'Invalid request. Please try again.';

    } else {

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            $password === ''
        ) {

            $error = 'Please enter valid email and password.';

        } else {

            $query = "SELECT id, name, email, password
                      FROM users
                      WHERE email = ?";

            $stmt = mysqli_prepare($connection, $query);

            mysqli_stmt_bind_param($stmt, "s", $email);

            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);

            $user = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);

            if (
                $user &&
                password_verify($password, $user['password'])
            ) {

                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['email'] = $user['email'];

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: dashboard.php');
                exit();

            } else {

                $error = 'Invalid Email or Password.';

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

    <title>Login - User Auth System</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
    rel="stylesheet">

    <link rel="stylesheet" href="style.css">

</head>

<body>

<div class="auth-wrapper">

    <div class="auth-card">

        <h2 class="text-center mb-2">Welcome Back</h2>

        <p class="text-center text-muted mb-4">
            Login to your account
        </p>

        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'registered'): ?>

            <div class="alert alert-success">
                Registration successful. Please login.
            </div>

        <?php endif; ?>

        <?php if ($error !== ''): ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <div class="mb-3">

                <label class="form-label">Email Address</label>

                <input type="email" name="email"
                class="form-control"
                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                required>

            </div>

            <div class="mb-3">

                <label class="form-label">Password</label>

                <input type="password" name="password"
                class="form-control" required>

            </div>

            <button type="submit" name="login"
            class="btn btn-primary w-100">

                Login

            </button>

        </form>

        <p class="text-center mt-4 mb-0">

            Don't have an account?

            <a href="register.php">Register</a>

        </p>

    </div>

</div>

</body>
</html>