
<?php

require_once __DIR__ . "/session_config.php";

// ==========================
// VALIDATE LOGOUT REQUEST
// ==========================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    http_response_code(405);
    exit("Method not allowed.");

}

require_once __DIR__ . "/csrf_check.php";

// ==========================
// DESTROY ADMIN SESSION
// ==========================

destroyAdminSession();

// Redirect to login page
header("Location: ../login.php");
exit;
