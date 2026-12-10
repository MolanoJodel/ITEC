# Campus Animal Care

A PHP/MySQL application for reporting and tracking injured campus animals. The project
includes a local REST API at `/cvsu-animal-api/api/v1`. The browser pages also have
their own PHP handlers and authentication.

## Run the API test suite locally

Use PHP 8.0 or newer with mysqli (mysqlnd), mbstring and fileinfo, MariaDB or
MySQL, and Python 3. From the repository root, create a **fresh, empty test
database** called `cvsu_animal_api_test` and import
`cvsu-animal-api/tests/schema.sql`. The schema contains no reports or accounts.
Use phpMyAdmin or the MySQL client to import it.

The API defaults to TCP host `127.0.0.1`, port `3306`, and the local XAMPP
database user `root` with an empty password. Set these environment variables
where appropriate before starting the server and seeding the database.

| Environment variable | Purpose |
| --- | --- |
| `CAMPUS_API_DB_HOST`, `CAMPUS_API_DB_PORT` | Database host and port |
| `CAMPUS_API_DB_USER`, `CAMPUS_API_DB_PASSWORD` | Database credentials |
| `CAMPUS_API_DB_NAME` | Dedicated database name |
| `CAMPUS_TEST_ADMIN_PASSWORD`, `CAMPUS_TEST_RESPONDER_PASSWORD` | Your chosen local test account passwords |
| `CAMPUS_API_SESSION_TIMEOUT` | Set to `5` for testing session expiry. The API default is 1,800 seconds. |
| `CAMPUS_TEST_RESULTS` | Optional destination for the JSON report. Defaults to `campus-api-results.json` in the OS temporary directory. |

On Windows PowerShell, set an environment variable with
`$env:CAMPUS_API_SESSION_TIMEOUT = '5'`. In Bash, use
`export CAMPUS_API_SESSION_TIMEOUT=5`.

1. Set both test password variables and the session timeout. Run
   `php cvsu-animal-api/tests/seed.php` to create the **Admin** and
   **vet_responder** accounts and one synthetic report for the deletion cases.
2. Ensure `cvsu-animal-api/uploads` is writable. Start the API with
   `php -d upload_max_filesize=12M -d post_max_size=16M -S 127.0.0.1:8765 cvsu-animal-api/tests/router.php`.
   Use a separate terminal with the same session timeout and test passwords
   for the next command.
3. Run `python cvsu-animal-api/tests/run_api_tests.py`. It sends real HTTP
   requests, checks response codes and key response fields, and records the
   observed requests and responses in JSON. Recreate the isolated test
   database before each full run because the cases change records and consume
   the API's rate-limit window.

## Postman with XAMPP Apache

Use the same host and port as the website. Append `api/v1/index.php/auth/login`
to the project's browser URL and send a POST request with a JSON username and
password. For example, if the website is at
`http://localhost/New%20folder/ITEC/cvsu-animal-api/`, the login URL is
`http://localhost/New%20folder/ITEC/cvsu-animal-api/api/v1/index.php/auth/login`.

Use the same host and API base for all requests so Postman can reuse the login
cookie. Set `X-CSRF-Token` to the token from the login response for protected
write operations. If Apache has mod_rewrite enabled and permits the included
`.htaccess` rules, the shorter path without `index.php` also works.

The automated test runner defaults to the separate PHP server on port 8765.

The test database and accounts are intended for localhost use.
