# 🧰 Contributing to Zonke Native

We welcome bug fixes, tests, accessibility improvements, translations and documentation. Start with the [project specification](README.md) and follow the [Code of Conduct](CODE_OF_CONDUCT.md).

## 1. Choose the right channel

Use [support@zonke.me](mailto:support@zonke.me) for help with [Zonke](https://zonke.me). Send suspected vulnerabilities privately through [SECURITY.md](SECURITY.md). For a public technical change, check existing issues and discuss changes to permissions, payments, migrations or public interfaces before implementation.

If you do not have the repository address, request it from [admin@zonke.me](mailto:admin@zonke.me). Use the clone URL supplied by the project or your own fork.

## 2. Prepare a working copy

Fork the repository if your contribution workflow requires it. Clone the fork and start a focused branch from the current default branch. The following example assumes you have set the shell variable `FORK_URL` to your fork's clone URL.

```bash
git clone "$FORK_URL" zonke
cd zonke
git switch -c fix/job-status-filter
```

Use a complete Zonke Native installation for local testing. The application targets 64-bit PHP 8.3, PDO MySQL and InnoDB. Consult the [installation guide](README.md#installation) for extensions and patch order. An incremental patch needs its matching base installation.

Use disposable accounts, synthetic records and a separate database. Route outgoing email to a controlled test mailbox. Keep payment testing in an isolated sandbox. Never commit local configuration, uploaded media, identity files, database dumps or logs.

## 3. Implement the change

Keep each pull request focused on one outcome. Follow the conventions in adjacent PHP, JavaScript and CSS files. Use bound SQL parameters, validate input on the server and escape output for its destination.

When adding a route, define its permission policy and check ownership of the individual record. Apply the same restrictions to lists, direct links, exports and background requests. Protect state changes with POST and the application's CSRF check.

For database changes, explain how to apply the migration, how existing rows are preserved and how to recover from a partial upgrade. For interface changes, check mobile layouts, keyboard operation, readable labels and the available themes. Update relevant English and French text.

## 4. Test and document

Run the checks that apply to your change. For example, from the extracted v0.7.6.3 patch directory, set `APP_DIR` to the absolute path of the complete private application directory and run the following commands.

```bash
php -l "$APP_DIR/identity.php"
php tests/access.php "$APP_DIR"
php tests/signin.php "$APP_DIR"
php tests/challenge.php "$APP_DIR"
```

The sign-in and challenge tests use PDO SQLite. The challenge test deliberately simulates a verification service failure. Check its final result. Use an isolated MySQL installation to verify MySQL-specific migrations and locking behaviour.

For a job status change, demonstrate that an authorized administrator can suspend a listing, that public search excludes it and that an unrelated member cannot resume it. Include comparable positive and negative cases for the feature you changed.

## 5. Submit for review

Review your working tree and stage only the intended files. The example below assumes a change to the jobs documentation.

```bash
git status --short
git add README.md
git diff --cached --check
git diff --cached
git commit -m "Explain how suspended jobs appear in search"
git push --set-upstream origin HEAD
```

Open a pull request against the project's default branch. Include the problem, expected behaviour, affected roles, test results, known gaps and rollback steps. Add sanitized screenshots when they help a reviewer. Update the [changelog](CHANGELOG.md) for user-visible changes.

Submit only work you have permission to contribute. Identify third-party sources and their licence terms. Original project contributions follow the [MIT licence](LICENSE) unless a separate agreement applies. See [Governance](GOVERNANCE.md) for how decisions are made.

---

[Zonke Native](README.md) · [Coxygen Global Pty Ltd](https://zonke.me) · [MIT licence](LICENSE)
