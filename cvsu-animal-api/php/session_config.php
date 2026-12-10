
<?php

// ==========================
// SESSION SECURITY SETTINGS
// ==========================

if (session_status() === PHP_SESSION_NONE) {

    // Prevent PHP from accepting uninitialized session IDs
    ini_set("session.use_strict_mode", "1");

    // Only allow session IDs through cookies
    ini_set("session.use_only_cookies", "1");
    // Prevent session IDs from appearing in URLs
    ini_set("session.use_trans_sid", "0");

// PRODUCTION HTTPS SETTINGS
// ==========================

// Secure cookies over HTTPS; allow local HTTP in this test copy.
$isHttps = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";

    // Configure session cookie
    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "secure" => $isHttps,
        "httponly" => true,
        "samesite" => "Strict"
    ]);

    session_name("CAC_LOCAL_TEST");
    session_start();

}

// ==========================
// SESSION TIMEOUT
// ==========================

// 30 minutes of inactivity
define("SESSION_TIMEOUT", 1800);

// Check whether admin session is valid
function isAdminAuthenticated() {

    if (
        !isset($_SESSION["adminLoggedIn"]) ||
        $_SESSION["adminLoggedIn"] !== true
    ) {
        return false;
    }

    // Check inactivity timeout
    if (
        !isset($_SESSION["last_activity"]) ||
        time() - $_SESSION["last_activity"] >= SESSION_TIMEOUT
    ) {

        destroyAdminSession();

        return false;

    }

    // Update last activity
    $_SESSION["last_activity"] = time();

    return true;

}

// ==========================
// SECURE SESSION DESTRUCTION
// ==========================

function destroyAdminSession() {

    // Remove session variables
    $_SESSION = [];

    // Remove session cookie
    if (ini_get("session.use_cookies")) {

        $params = session_get_cookie_params();

        setcookie(session_name(), "", [
            "expires" => time() - 3600,
            "path" => $params["path"],
            "domain" => $params["domain"],
            "secure" => $params["secure"],
            "httponly" => $params["httponly"],
            "samesite" => $params["samesite"]
        ]);

    }

    // Destroy server-side session
    session_destroy();

}
