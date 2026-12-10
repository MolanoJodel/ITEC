# API test results

All 32 documented test cases passed through the Python HTTP runner on XAMPP Apache 2.4.58 (port 80), PHP 8.0.30, and MariaDB 10.4.32. Postman CLI 1.97.3 independently passed the same 32 cases (36 requests including setup and verification, 72 assertions, zero failures). Each run used a fresh disposable database with synthetic data and a five-second test session timeout.

| Case | Method | Expected HTTP | Observed HTTP | Result |
| --- | --- | ---: | ---: | --- |
| TC-001 | POST | 201 | 201 | Pass |
| TC-002 | POST | 422 | 422 | Pass |
| TC-003 | POST | 422 | 422 | Pass |
| TC-004 | POST | 422 | 422 | Pass |
| TC-005 | POST | 400 | 400 | Pass |
| TC-006 | POST | 201 | 201 | Pass |
| TC-007 | POST | 422 | 422 | Pass |
| TC-008 | POST | 422 | 422 | Pass |
| TC-009 | POST | 404 | 404 | Pass |
| TC-010 | GET | 200 | 200 | Pass |
| TC-011 | GET | 404 | 404 | Pass |
| TC-012 | POST | 200 | 200 | Pass |
| TC-013 | POST | 401 | 401 | Pass |
| TC-014 | POST | 422 | 422 | Pass |
| TC-015 | GET | 200 | 200 | Pass |
| TC-016 | GET | 401 | 401 | Pass |
| TC-017 | GET | 200 | 200 | Pass |
| TC-018 | GET | 422 | 422 | Pass |
| TC-019 | GET | 200 | 200 | Pass |
| TC-020 | GET | 404 | 404 | Pass |
| TC-021 | PATCH | 200 | 200 | Pass |
| TC-022 | PATCH | 422 | 422 | Pass |
| TC-023 | POST | 201 | 201 | Pass |
| TC-024 | POST | 422 | 422 | Pass |
| TC-025 | PUT | 200 | 200 | Pass |
| TC-026 | PUT | 422 | 422 | Pass |
| TC-027 | DELETE | 204 | 204 | Pass |
| TC-028 | DELETE | 403 | 403 | Pass |
| TC-029 | DELETE | 404 | 404 | Pass |
| TC-030 | PUT | 405 | 405 | Pass |
| TC-031 | GET | 401 | 401 | Pass |
| TC-032 | POST | 200 | 200 | Pass |
