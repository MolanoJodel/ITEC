# Campus Animal Care

A PHP/MySQL application for reporting and tracking injured campus animals. The project
includes a local REST API at `/cvsu-animal-api/api/v1`. The browser pages also have
their own PHP handlers and authentication.

## Run the API test suite locally

Use PHP 8.0 or newer with mysqli (mysqlnd), mbstring and fileinfo, MariaDB or
MySQL, and Python 3. From the repository root, create a **fresh disposable test
database**, set `CAMPUS_API_DB_NAME` to its name, and import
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

Start Apache and MySQL in the XAMPP Control Panel. Use the same host and port
as the website. For the checkout in `C:/xampp/htdocs/New folder/ITEC`, send
`POST` to:

```text
http://localhost/New%20folder/ITEC/cvsu-animal-api/api/v1/index.php/auth/login
```

The `index.php` form uses Apache's PHP PATH_INFO routing. If Apache returns
its own 404 for this URL, check that the site URL works and that the PHP
handler for the API directory accepts path info (`AcceptPathInfo On`).
The shorter route requires `mod_rewrite` and permission for the included
`.htaccess` rules. Keep the percent-encoded space in the URL.

Verified on Windows with Apache 2.4.58 port 80, PHP 8.0.30 through Apache
(with mysqli/mysqlnd, mbstring, fileinfo, and sessions), and MariaDB 10.4.32.

### Prepare the isolated fixture

1. For the full suite, create an empty disposable database, such as
   `cvsu_animal_api_postman`, and import `cvsu-animal-api/tests/schema.sql`
   into it. Set `CAMPUS_API_DB_NAME` to that database for both Apache and the
   seeder. Leave the website database and its accounts in place.
2. Set `CAMPUS_API_SESSION_TIMEOUT=5` for Apache's API directory while running
   the expiry case. For XAMPP's Apache PHP module, use Apache's local
   configuration with `mod_env` enabled, for example:

   ```apache
   <Directory "C:/xampp/htdocs/New folder/ITEC/cvsu-animal-api/api/v1">
       SetEnv CAMPUS_API_DB_NAME cvsu_animal_api_postman
       SetEnv CAMPUS_API_SESSION_TIMEOUT 5
   </Directory>
   ```

   Set the other database variables there if your local MySQL setup requires
   them. Restart Apache. Set the database and test password variables in the
   PowerShell session that runs `tests/seed.php` with XAMPP's `php.exe`.
   The seeder hashes both passwords and creates the report used for deletion.
3. Confirm the PHP version and `mysqli` with mysqlnd, `mbstring`, and
   `fileinfo` in Apache's PHP runtime. The CLI and Apache can load different
   PHP configurations. For the oversize photo case, set Apache's PHP
   `upload_max_filesize=12M` and `post_max_size=16M`, then restart Apache.
   Make sure the project's `uploads` directory is writable.

### Import and run locally

1. Import
   [Campus-Animal-Care.postman_collection.json](cvsu-animal-api/tests/Campus-Animal-Care.postman_collection.json)
   into Postman Desktop. For the web app, launch the Desktop Agent on the
   same Windows machine, then select **Desktop Agent** in the footer. If the
   browser blocks the connection, open the Postman site's browser permissions
   and allow **Local network access** or **Loopback network** when present.
   Reload the web app and confirm the agent is connected in the Windows
   notification area. The Cloud Agent cannot reach localhost.
   [Postman Desktop Agent troubleshooting](https://support.postman.com/hc/en-us/articles/4411117300375-I-m-having-trouble-with-the-Desktop-Agent)
   · [Chrome site permission guidance](https://developer.chrome.com/docs/modern-web-guidance/guides/security/local-network-access)
2. Select a local Postman environment and enter `adminPassword` and
   `responderPassword` as local values. Set `useDisposableFixture` to
   `yes` after confirming Apache is using the disposable schema. The
   collection's `baseUrl` already points to this checkout. Adjust it for a
   different localhost port or path if needed.
3. Create the upload files in Postman's configured working directory. From
   the repository root in PowerShell, point `$fixtureDir` at that directory
   and run:

   ```powershell
   $fixtureDir = Read-Host 'Postman working directory'
   $photo = [Convert]::FromBase64String(
       (Get-Content -Raw -LiteralPath 'cvsu-animal-api/tests/fixture.jpg.base64')
   )
   [IO.File]::WriteAllBytes((Join-Path $fixtureDir 'test.jpg'), $photo)
   [IO.File]::WriteAllBytes((Join-Path $fixtureDir 'test.pdf'), [Text.Encoding]::ASCII.GetBytes('%PDF-1.4'))
   $largePhoto = [byte[]]::new(10MB + 1)
   [Array]::Copy($photo, $largePhoto, $photo.Length)
   [IO.File]::WriteAllBytes((Join-Path $fixtureDir 'large.jpg'), $largePhoto)
   ```

   If Postman shows a missing file, select it locally in the relevant request's
   **Body → form-data** row. Use `test.jpg` for TC-006 and TC-009,
   `test.pdf` for TC-007, and `large.jpg` for TC-008.
4. Run the entire collection once using the local Collection Runner. Keep its
   saved order and use zero request delay. Login scripts save separate
   `PHPSESSID` and CSRF values for admin and responder in the local
   environment. Session requests send the appropriate cookie explicitly and
   protected writes add `X-CSRF-Token`. TC-001 saves both report IDs.
   TC-022 runs before TC-021 and TC-028 runs before TC-027 to preserve their
   starting conditions. TC-031 waits for the five-second timeout.
5. Start with a fresh disposable fixture for each full run. Clear saved
   session values if the run stops early. For evidence, use the results of
   TC-001, TC-006, TC-010, TC-012, TC-017, TC-019, TC-021, TC-023, TC-025,
   TC-027, and TC-032. Redact credentials, cookies, CSRF tokens, and personal
   information before sharing captures or exports.

The Python runner also supports Apache. Set `CAMPUS_API_BASE_URL` to
the login URL through `index.php`, omit `/auth/login`, and use a fresh
fixture separate from the Postman run. The runner defaults to the standalone
PHP server on port 8765.

Postman CLI can also run the collection locally. From the repository root,
set the three variables above in a local environment JSON file outside Git, then run:

```powershell
postman collection run cvsu-animal-api/tests/Campus-Animal-Care.postman_collection.json -e $localEnvironmentFile --working-dir $fixtureDir --no-report-events
```

The CLI and Python runs each passed all 32 cases against separate disposable
databases. See [API test results](cvsu-animal-api/tests/RESULTS.md).
