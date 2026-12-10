
<?php

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Location: ../login.php");
    exit;

}

require_once __DIR__ . "/session_config.php";
require_once __DIR__ . "/admin_config.php";
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/rate_limit.php";

// ==========================
// GET LOGIN INPUT
// ==========================

$username = $_POST["username"] ?? "";
$password = $_POST["password"] ?? "";

// Validate input types
if (!is_string($username) || !is_string($password)) {

    header("Location: ../login.php?error=1");
    exit;

}

$username = trim($username);

// ==========================
// LOGIN RATE LIMITING
// ==========================

try {

    $rateLimit = checkRateLimit(
        $conn,
        "admin_login",
        5,
        900
    );

    // Block excessive login attempts
    if (!$rateLimit["allowed"]) {

        header(
            "Location: ../login.php?error=2&retry=" .
            $rateLimit["retry_after"]
        );

        exit;

    }

} catch (Throwable $e) {

    error_log(
        "Login rate limiting error: " .
        $e->getMessage()
    );

    header("Location: ../login.php?error=3");
    exit;

}

// ==========================
// VERIFY ADMIN CREDENTIALS
// ==========================

if (
    hash_equals(ADMIN_USERNAME, $username) &&
    password_verify($password, ADMIN_PASSWORD_HASH)
) {

    // Reset login attempts
    try {

        resetRateLimit($conn, "admin_login");

    } catch (Throwable $e) {

        error_log(
            "Login counter reset error: " .
            $e->getMessage()
        );

    }

    // Prevent session fixation
    session_regenerate_id(true);

    // Set authenticated session
    $_SESSION["adminLoggedIn"] = true;
    $_SESSION["adminUsername"] = $username;

    // Record login activity
    $_SESSION["last_activity"] = time();

    // Generate a new CSRF token
    $_SESSION["csrf_token"] =
        bin2hex(random_bytes(32));

    $conn->close();

    // Redirect to dashboard
    header("Location: ../admin.php");
    exit;

} else {

    $conn->close();

    // Invalid credentials
    header("Location: ../login.php?error=1");
    exit;

}
