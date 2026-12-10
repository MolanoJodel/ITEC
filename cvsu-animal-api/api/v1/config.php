<?php

const API_DB_HOST_DEFAULT = '127.0.0.1';
define('API_DB_HOST', getenv('CAMPUS_API_DB_HOST') ?: API_DB_HOST_DEFAULT);
define('API_DB_PORT', (int) (getenv('CAMPUS_API_DB_PORT') ?: 3306));
define('API_DB_USER', getenv('CAMPUS_API_DB_USER') ?: 'root');
define('API_DB_PASSWORD', getenv('CAMPUS_API_DB_PASSWORD') ?: '');
define('API_DB_NAME', getenv('CAMPUS_API_DB_NAME') ?: 'cvsu_animal_api_test');
define('API_SESSION_TIMEOUT', max(1, (int) (getenv('CAMPUS_API_SESSION_TIMEOUT') ?: 1800)));
