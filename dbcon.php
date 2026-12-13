
<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

define('HOSTNAME', 'localhost');
define('USERNAME', 'root');
define('PASSWORD', '');
define('DATABASE', 'user_auth_system');

try {

    $connection = mysqli_connect( HOSTNAME, USERNAME, PASSWORD, DATABASE
    );

    mysqli_set_charset($connection, 'utf8mb4');

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    exit('Database connection failed.');

}
