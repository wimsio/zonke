# v0.3.1 clean deployment test results

- PHP source syntax: all packaged PHP files passed.
- Existing application and security tests: 216 assertions passed.
- In-memory migration simulations: 20 assertions passed, including clean schema creation and interrupted baseline restart.
- HTTP fixture: 17 assertions passed, including missing config, activation, expiration, mode 600, simulated HTTPS, CSRF, unauthorized configuration write rejection, correct session rotation, private paths, no PDO fail-closed handling, CSS and disabling installer.
- Total: 253 assertions. No production database or server contacted.
- Pending: real MariaDB/MySQL installation; successful browser configuration persistence on a real database; owner provisioning; authenticated HTTP workflows; actual TLS, GD, SMTP/PHP mail, ClamAV; performance and penetration tests. No PDO MySQL or GD driver in the test environment.
