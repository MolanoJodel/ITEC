<?php

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (is_string($path) && preg_match('#^/(?:[^/]+/)*cvsu-animal-api/api/v1(?:/|$)#', $path)) {
    require __DIR__ . '/../api/v1/index.php';
    return;
}
http_response_code(404);
