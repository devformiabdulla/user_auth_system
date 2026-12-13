<?php

session_start();

unset(
    $_SESSION['admin_id'],
    $_SESSION['admin_name'],
    $_SESSION['admin_csrf']
);

session_regenerate_id(true);

header('Location: login.php');
exit();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <a href="logout.php" class="btn btn-danger">
    Logout
</a>
</body>
</html>