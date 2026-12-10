<?php

// Local testing: keep diagnostics in logs rather than API response bodies.
ini_set("display_errors", "0");
ini_set("log_errors", "1");

require_once __DIR__ . "/db_config.php";

// Set PHP timezone to Philippine Standard Time
date_default_timezone_set("Asia/Manila");

// Enable MySQLi exception handling
mysqli_report(
    MYSQLI_REPORT_ERROR |
    MYSQLI_REPORT_STRICT
);

try {

    // Connect using the dedicated database account
    $conn = new mysqli(
        DB_HOST,
        DB_USER,
        DB_PASSWORD,
        DB_NAME
    );

    // Set secure and consistent character encoding
    $conn->set_charset("utf8mb4");

    // Set MySQL connection timezone to Philippine time
    $conn->query("SET time_zone = '+08:00'");

} catch (Throwable $e) {

    // Record the actual error privately
    error_log(
        "Database connection error: " .
        $e->getMessage()
    );

    // Return a generic error to the user
    http_response_code(503);

    header(
        "Content-Type: application/json; charset=utf-8"
    );

    header("Cache-Control: no-store");

    echo json_encode([
        "success" => false,
        "message" =>
            "Service temporarily unavailable. Please try again later."
    ]);

    exit;

}