<?php

// Run from the command line after importing schema.sql into a fresh database.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../api/v1/config.php';

$adminPassword = getenv('CAMPUS_TEST_ADMIN_PASSWORD');
$responderPassword = getenv('CAMPUS_TEST_RESPONDER_PASSWORD');
if (!$adminPassword || !$responderPassword) {
    fwrite(STDERR, "Set CAMPUS_TEST_ADMIN_PASSWORD and CAMPUS_TEST_RESPONDER_PASSWORD.\n");
    exit(1);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli(API_DB_HOST, API_DB_USER, API_DB_PASSWORD, API_DB_NAME, API_DB_PORT);
$db->set_charset('utf8mb4');
$db->begin_transaction();
try {
    $insertUser = $db->prepare(
        'INSERT INTO api_users (username, full_name, password_hash, role) VALUES (?, ?, ?, ?)'
    );
    $insertUser->bind_param('ssss', $username, $fullName, $hash, $role);
    $username = 'Admin';
    $fullName = 'Test Administrator';
    $hash = password_hash($adminPassword, PASSWORD_DEFAULT);
    $role = 'admin';
    $insertUser->execute();

    $username = 'vet_responder';
    $fullName = 'Test Responder';
    $hash = password_hash($responderPassword, PASSWORD_DEFAULT);
    $role = 'responder';
    $insertUser->execute();

    $db->query("INSERT INTO reports
        (report_id, animal_type, animal_condition, description, building_area, specific_location,
         coordinates, reporter_name, reporter_email, reporter_phone)
        VALUES ('RPT-0000000000000001', 'Cat', 'Injured', 'Synthetic report for deletion tests.',
                'Main Gate', 'Guard post', 'Lat: 14.196, Lng: 120.877',
                'Test Reporter', 'reporter@example.com', '09123456789')");
    $db->commit();
} catch (Throwable $error) {
    $db->rollback();
    throw $error;
}
