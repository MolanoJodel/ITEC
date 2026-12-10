<?php

// auth_check.php must be loaded before this file.

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Method not allowed."
    ]);
    exit;
}

$submittedToken = $_POST["csrf_token"] ?? "";

if (
    !is_string($submittedToken) ||
    empty($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $submittedToken)
) {
    http_response_code(403);

    echo json_encode([
        "success" => false,
        "message" => "Invalid CSRF token."
    ]);
    exit;
}