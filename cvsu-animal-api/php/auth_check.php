
<?php

require_once __DIR__ . "/session_config.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

// ==========================
// VERIFY ADMIN SESSION
// ==========================

if (!isAdminAuthenticated()) {

    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Unauthorized access or session expired. Please log in again."
    ]);

    exit;

}
