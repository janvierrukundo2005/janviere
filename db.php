<?php
$db_host = "localhost";
$db_user = "root";
$db_password = "";
$db_name = "25RP00187_Imihigo_Exam";

try {
    $conn = mysqli_connect($db_host, $db_user, $db_password, $db_name);
    if ($conn !== false) {
        mysqli_set_charset($conn, "utf8mb4");
    }
} catch (mysqli_sql_exception $e) {
    error_log("Database connection failed: " . $e->getMessage());
    http_response_code(500);
    exit("Database connection failed. Check the settings in db.php.");
}

if ($conn === false) {
    error_log("Database connection failed: " . mysqli_connect_error());
    http_response_code(500);
    exit("Database connection failed. Check the settings in db.php.");
}
?>