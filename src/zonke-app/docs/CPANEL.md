# Zonke Native v0.3.1 - clean DirectAdmin installation

This is a fresh-install package for https://zonke.me/ using the v0.3.0 marketplace code. Do not extract it over an existing installation. The private application is outside the web root, and the new installer lets the hosting operator enter database connection details in the browser. No interactive terminal, SQL import, Composer or local Linux changes are required. The initial database must be a NEW EMPTY dedicated database. No previous database records, configuration, passwords, activation file or encryption key are included.

## 1. Preserve the old installation

In DirectAdmin, back up the existing domain files and database privately. Keep the old `application.key` with the matching database backup. Do not replace or delete that key; existing encrypted authentication and mail records may depend on it. Restrict access to the domain while replacing the application. Move the old Zonke files (including application folders and relevant hidden files) from `public_html/` into a separate private backup folder outside all web document roots. Keep the hosting-managed `public_html` directory itself and preserve hosting-managed files such as `.well-known` where needed. Do not move files belonging to other projects. If a `zonke-app` directory already exists beside `public_html`, preserve it separately; never merge private configurations or keys.

## 2. Create a new empty database

In DirectAdmin MySQL Management/Databases, create a new database and dedicated database account. Grant the account permissions to create and manage tables in that database. Use the complete database and account names provided by the hosting panel, including prefixes. Keep all details private on your server. Do not import the old SQL dump. Do not delete or modify your existing databases.

## 3. Extract at the domain directory

Upload the ZIP to `domains/zonke.me/`, **not** to `public_html/`. Extract into the domain directory so that the following two folders are siblings:

```
domains/zonke.me/
  public_html/
    index.php
    .htaccess
    assets/
    setup/index.php
  zonke-app/
    app/
    bin/
    config/
    database/
      schema.sql
      schema-manifest.json
      marketplace-manifest.json
      migrations/002_security.sql
      migrations/003_marketplace.sql
    storage/
      security/
      private/
      logs/
    setup.php
    docs/
    tests/
```

Use the ordinary document root `public_html`. The code refuses a private application placed within the document root. Do not move `zonke-app` into `public_html`. Delete the uploaded ZIP from the server or move it to a private backup location. The installer assumes the web PHP process runs under your hosting account and can access the sibling directory; ask the provider to correct any `open_basedir` or ownership restriction rather than weakening private file protection. Set the private config, security, logs and attachment directories to permission 700, readable/writable by that account. Ensure HTTPS is enabled. For additional protection, enable DirectAdmin password-protected directories for setup if available.

## 4. Activate the installer

In `domains/zonke.me/zonke-app/storage/security/`, create `browser-setup.enable` as a plain text file. Use your password manager or hosting password generator to create a new random 48-character printable ASCII code without spaces. Put that code in the file as its only line. Set the file permissions to 600. Do not share this code. Do NOT create or edit `application.key`; installation generates a new binary key automatically. The activation expires in one hour and the authorized session in 15 minutes. If needed, generate a new code and save the activation file again. The old public_html activation file is not used.

Visit https://zonke.me/setup/index.php (without `/public/`). Enter your temporary activation code. If the page says setup is disabled, check the activation file's location, permissions, age and HTTPS. If it says the private application is missing, verify the two sibling directories. The new root page shows an installation link until configuration is saved.

## 5. Three browser steps

1. **Connect a new empty database:** use the connection form. Enter the actual hosting values privately, choose the database host provided by your provider (localhost is the default suggestion), and optionally provide a valid mail sender. Confirm this is a new empty dedicated database. Click Test connection and save. The installer checks connectivity, emptiness and collation support before creating the mode-600 private `config/local.php`. It will not overwrite an existing configuration. It never prints connection details or raw exceptions. If the connection fails, correct the values in the form. If a saved fresh configuration later needs correction, use File Manager to edit it privately; do not copy an old config.
2. **Initialize the database:** review diagnostic rows, confirm the database and backup, and run installation/migrations. The existing migration engine generates a new encryption key locally and applies the immutable 001, 002 and 003 migrations. Expect 42 tables, all three migrations applied, schema gate PASS and private key PASS. If interrupted, reopen setup and inspect the state; the migration engine can resume a recognized partial migration. Do not drop tables or manually mark migrations applied. A checksum or structure mismatch must be investigated before proceeding.
3. **Create the first owner:** create the administrator using the private browser form. The installer refuses additional owner provisioning when an owner exists and disables its activation after success. Sign in through the regular site and enroll mandatory authenticator MFA. Save recovery codes privately. Delete the public_html/setup/ directory when finished. Preserve the private application.key; never manually edit it.

The normal website is https://zonke.me/ and sign-in is https://zonke.me/index.php?r=login. The older /public/index.php URL is not part of this fresh layout. Registration is closed initially; enable only for protected staging tests by changing the non-sensitive `allow_registration` setting in your private configuration.

## 6. Email and further acceptance

PHP mail is the initial transport; configuring a sender alone does not prove actual delivery. Configure your hosting Cron Jobs facility with the provider's correct PHP 8.3 binary and the absolute path to `zonke-app/bin/send-email.php` every minute, and `zonke-app/bin/maintenance.php` daily. No interactive shell is needed. If your provider does not support scheduled PHP execution, mail delivery is a remaining blocker. Configure SMTP privately later if needed. Optional GD is required for profile photos. Default basic attachment validation is not malware scanning; keep staging restricted until the upload policy and scanning are reviewed.

Run the browser acceptance checklist in `zonke-app/docs/ACCEPTANCE.md`: owner/MFA, email, buyer/freelancer accounts, search, proposals, invitations, milestones, trial tasks, attachments and permissions. Actual settlement, Coxy Wallet and live escrow are not enabled. The app is a development preview, not a production security certification.

## Validation and limitations

The release preserves the three prior migration SQL files byte-for-byte. PHP syntax, 216 application/security assertions, 20 migration simulations (including fresh and interrupted installs), and 17 HTTP fixture assertions pass. No real PDO MySQL or GD driver is available in the generation environment. Live MariaDB creation, actual owner creation, MFA, mail delivery and authenticated browser workflows remain to be tested on DirectAdmin. The browser tests use a synthetic HTTPS indicator, not a real TLS connection. The package is deliberately a clean deployment, not an upgrade patch or an automatic migration of earlier user data. Keep the old site and database backups intact until you have verified the replacement.
