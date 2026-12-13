
<?php

require_once 'admin_check.php';

$search = trim($_GET['search'] ?? '');

$query = "SELECT id, name, email, profile_image FROM users WHERE is_admin = 0 AND (name LIKE ? OR email LIKE ?) ORDER BY id DESC";

$stmt = mysqli_prepare($connection, $query);

$search_value = "%{$search}%";

mysqli_stmt_bind_param($stmt, "ss", $search_value, $search_value);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$total_result = mysqli_query(
    $connection,
    "SELECT COUNT(*) AS total FROM users WHERE is_admin = 0"
);

$total_users = mysqli_fetch_assoc($total_result)['total'];

function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">

    <link rel="stylesheet" href="style.css">

</head>

<body>

<div class="container-fluid">

    <div class="row">

        <!-- Sidebar -->

        <div class="col-lg-2 col-md-3 sidebar p-3">

            <h4 class="text-center py-3">
                <i class="bi bi-shield-lock"></i>
                Admin Panel
            </h4>

            <hr>

            <a href="index.php" class="active">
                <i class="bi bi-speedometer2 me-2"></i>
                Dashboard
            </a>

            <a href="index.php">
                <i class="bi bi-people me-2"></i>
                All Users
            </a>

            <a href="index.php">
                <i class="bi bi-house me-2"></i>
                User Website
            </a>

            <hr>

            <a href="logout.php" class="text-danger">
                <i class="bi bi-box-arrow-right me-2"></i>
                Logout
            </a>

        </div>


        <!-- Main Content -->

        <div class="col-lg-10 col-md-9 main-content">

            <!-- Header -->

            <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">

                <div>
                    <h3 class="fw-bold">Dashboard</h3>

                    <p class="text-muted mb-0">
                        Welcome back, <?= e($current_admin['name']); ?>
                    </p>
                </div>

                <div class="mt-2">
                    <span class="badge bg-primary p-2">
                        <i class="bi bi-person-check"></i>
                        Administrator
                    </span>
                </div>

            </div>


            <!-- Statistics Card -->

            <div class="row mb-4">

                <div class="col-md-6 col-xl-4 mb-3">

                    <div class="card dashboard-card">

                        <div class="card-body">

                            <div class="d-flex justify-content-between align-items-center">

                                <div>
                                    <p class="text-muted mb-1">
                                        Total Registered Users
                                    </p>

                                    <h2 class="fw-bold mb-0">
                                        <?= (int)$total_users; ?>
                                    </h2>
                                </div>

                                <div class="bg-primary bg-opacity-10 text-primary rounded p-3">
                                    <i class="bi bi-people-fill fs-2"></i>
                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- Users Table Card -->

            <div class="card dashboard-card">

                <div class="card-header bg-white border-0 p-3">

                    <div class="d-flex justify-content-between align-items-center flex-wrap">

                        <h5 class="fw-bold mb-2">
                            <i class="bi bi-people me-2"></i>
                            Registered Users
                        </h5>

                        <span class="badge bg-success">
                            <?= (int)$total_users; ?> Users
                        </span>

                    </div>

                </div>


                <!-- Search Form -->

                <div class="card-body">

                    <form method="GET" class="row g-2 mb-4">

                        <div class="col-md-6">

                            <div class="input-group">

                                <span class="input-group-text bg-light">
                                    <i class="bi bi-search"></i>
                                </span>

                                <input type="search" name="search" class="form-control" placeholder="Search by name or email..." value="<?= e($search); ?>">

                            </div>

                        </div>

                        <div class="col-auto">

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search me-1"></i>
                                Search
                            </button>

                            <a href="index.php" class="btn btn-secondary">
                                Reset
                            </a>

                        </div>

                    </form>


                    <!-- Responsive Table -->

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead class="table-dark">

                                <tr>
                                    <th>ID</th>
                                    <th>Photo</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th class="text-center">Action</th>
                                </tr>

                            </thead>

                            <tbody>

                            <?php if (mysqli_num_rows($result) > 0): ?>

                                <?php while ($row = mysqli_fetch_assoc($result)): ?>

                                    <tr>

                                        <td class="fw-bold">
                                            #<?= (int)$row['id']; ?>
                                        </td>

                                        <td>

                                            <?php if (!empty($row['profile_image'])): ?>

                                                <img
                                                    src="../uploads/<?= rawurlencode(basename($row['profile_image'])); ?>"
                                                    class="rounded-circle user-image"
                                                    alt="Profile">

                                            <?php else: ?>

                                                <div class="rounded-circle bg-secondary text-white d-flex justify-content-center align-items-center user-image">
                                                    <i class="bi bi-person-fill fs-4"></i>
                                                </div>

                                            <?php endif; ?>

                                        </td>

                                        <td class="fw-semibold">
                                            <?= e($row['name']); ?>
                                        </td>

                                        <td>
                                            <?= e($row['email']); ?>
                                        </td>

                                        <td class="text-center">

                                            <a
                                                href="edit_user.php?id=<?= (int)$row['id']; ?>"
                                                class="btn btn-warning btn-sm">

                                                <i class="bi bi-pencil-square"></i>
                                                Edit

                                            </a>


                                            <form
                                                action="delete_user.php"
                                                method="POST"
                                                class="d-inline"
                                                onsubmit="return confirm('Are you sure you want to delete this user?');">

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= (int)$row['id']; ?>">

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= e($_SESSION['admin_csrf']); ?>">

                                                <button
                                                    type="submit"
                                                    class="btn btn-danger btn-sm">

                                                    <i class="bi bi-trash"></i>
                                                    Delete

                                                </button>

                                            </form>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="5" class="text-center py-5">

                                        <i class="bi bi-person-x fs-1 text-muted"></i>

                                        <p class="text-muted mt-2 mb-0">
                                            No users found!
                                        </p>

                                    </td>
                                </tr>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

            <!-- Footer -->

            <div class="text-center text-muted mt-4">

                <small>
                    Copyright &copy; <?= date('Y'); ?> Admin Panel.
                    All Rights Reserved.
                </small>

            </div>

        </div>

    </div>

</div>

<!-- Bootstrap JS -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

<?php

mysqli_stmt_close($stmt);

?>
