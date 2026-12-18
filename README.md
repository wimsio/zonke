<p align="center">
  <img src="./images/home.png" alt="Coxy Plutus Studio" >
</p>

# Zonke Native

**Global talent and work.**

Zonke connects buyers who need work done with freelancers who offer professional services. Buyers can publish a brief, compare proposals and manage delivery. Freelancers can make their skills discoverable, receive job alerts and track projects. Advertisers can book space alongside the marketplace.

[Open Zonke](https://zonke.me/) · [Find work](https://zonke.me/?r=jobs) · [Find talent](https://zonke.me/?r=talents) · [Get support](https://zonke.me/?r=support)

| Project detail | Specification |
| --- | --- |
| Product | Zonke Native |
| Documented release | v0.7.6.3, dated 18 December 2026 |
| Company | Coxygen Global Pty Ltd |
| Author | Bernard Sibanda |
| Deployment target | PHP 8.3, MySQL with InnoDB and HTTPS on cPanel-compatible hosting |
| Licence | [MIT](#licence) |

> **Release scope.** This guide describes the application through v0.7.6.3. The latest ZIP is an incremental patch. Its contents depend on the complete v0.7.6.2 application. The deployed version of zonke.me has not been verified. Hosted card checkout is for staging only.

## Project documents

[Support](SUPPORT.md) · [Security](SECURITY.md) · [Code of Conduct](CODE_OF_CONDUCT.md) · [Contributing](CONTRIBUTING.md) · [Governance](GOVERNANCE.md) · [Maintainers](MAINTAINERS.md) · [Changelog](CHANGELOG.md) · [MIT licence](LICENSE)

## Table of contents

1. [Product scope and release status](#scope)
2. [Marketplace search and public pages](#marketplace)
3. [Registration, sign-in and account recovery](#accounts)
4. [Roles and data access](#roles)
5. [Profiles and identity verification](#profiles)
6. [Jobs, proposals and projects](#jobs)
7. [Dashboards, reports and administration](#dashboards)
8. [Advertising packages and bookings](#advertising)
9. [Payments, wallets and escrow](#payments)
10. [Email delivery and notifications](#email)
11. [Architecture and data model](#architecture)
12. [Installation and upgrades](#installation)
13. [Security, privacy and operations](#security)
14. [Testing and acceptance criteria](#testing)
15. [Troubleshooting](#troubleshooting)
16. [Release history and contributions](#releases)
17. [Company and support](#company)
18. [Glossary](#glossary)
19. [MIT licence](#licence)

<a id="scope"></a>
## 1. 🧭 Product scope and release status

The marketplace supports four main activities. A visitor discovers work or talent, a member manages an engagement, an advertiser purchases visibility, and an authorized staff member operates the platform.

| Area | Release status |
| --- | --- |
| Marketplace | The application includes job discovery, freelancer profiles, proposals, invitations, trials, projects and reviews. |
| Administration | Staff permissions govern moderation, account management, content, support, reporting and system settings. |
| Advertising | The application supports eight positions, package management, media uploads, approval, reservations and performance reporting. |
| Card payments | Stripe and Paystack adapters support hosted test checkout. Live charging and payouts remain outside this release. |
| Blockchain payments | Wallet, invoice, x402 and escrow routes exist. Network availability and settlement depend on the installed wallet services and contract configuration. |
| Verification | The latest patch was checked locally with synthetic accounts. Production hosting, real payment settlement and the original live MFA error remain unverified. |

<a id="marketplace"></a>
## 2. 🔎 Marketplace search and public pages

The [home page](https://zonke.me/?r=home) opens with the latest jobs first. Select **Work** or **Talent** to change the result set immediately. Enter a phrase in **Search job or talent** to narrow the results as you type. The category panel expands or collapses, leaving more room for results on smaller screens.

The home page displays ten results by default. Work cards identify the job and budget. Talent cards identify the freelancer and country. Cards use a thumbnail or supported video, a short description and centered tags. Select an image for a larger view or **More** to read the remaining description.

A freelancer can appear under a selected category or subcategory before completing a job. When checking a missing profile, compare the numeric account ID on the public profile with the ID in the workspace. Different people can use the same display name.

Visitors can read [How it works](https://zonke.me/?r=page&slug=how-it-works), the [blog](https://zonke.me/?r=blog), [frequently asked questions](https://zonke.me/?r=faq) and [About Zonke](https://zonke.me/?r=page&slug=about). Public navigation includes English and French options. The public help centre and contact page are available without signing in. Private tickets require an authorized session.

<a id="accounts"></a>
## 3. 🔐 Registration, sign-in and account recovery

### 3.1 Create an account

1. Open [Join Zonke](https://zonke.me/?r=register) and choose an available marketplace account type.
2. Complete the form and submit it once. If the account already exists, use [Sign in](https://zonke.me/?r=login) or [Forgot password](https://zonke.me/?r=forgot).
3. Open the newest verification email and follow the link. The [verification page](https://zonke.me/?r=verify) also accepts the code from that email.
4. Complete the profile and any required verification steps. Public registration cannot create staff accounts.

### 3.2 Choose the right sign-in page

| Account | Entry point | Expected destination |
| --- | --- | --- |
| Buyer or freelancer | [Member sign-in](https://zonke.me/?r=login) | The member dashboard shows records for that account. |
| Administrator or specialist | [Staff sign-in](https://zonke.me/?r=admin-login) | The administration dashboard shows permitted modules. |
| Platform owner | [Owner sign-in](https://zonke.me/?r=owner-login) | The owner workspace includes permissions and system settings. |

The server determines permissions from the account and its staff assignment. Opening a different sign-in link does not change either value. Use **Switch account** in the profile menu to end the current session. Use separate browser profiles to test two roles simultaneously.

### 3.3 Complete multi-factor authentication

Staff must verify their email and enroll in multi-factor authentication (MFA). Open **Security and identity**, start setup, scan the QR code with an authenticator app and confirm enrollment. Keep the recovery codes offline. Each recovery code works once.

When signing in, use a fresh six-digit authenticator code. If you just enrolled, wait for the next code. Version 0.7.6.3 checks account access again before consuming a code. An unused recovery code can be checked independently if the authenticator data cannot be decrypted.

### 3.4 Understand sign-in limits

| Failed check | Account limit | Shared IP limit |
| --- | --- | --- |
| Password | Eight failures are allowed per 15-minute window. | The limit is 25 failures per 15-minute window. |
| MFA | Eight failures are allowed per five-minute window. | The limit is 25 failures per 15-minute window. |

A failed check increments each applicable counter once. A successful check clears the corresponding account history. Shared IP history remains in effect. A repeated submission of a consumed form requires a fresh form. Follow the displayed retry time if the server returns HTTP 429.

<a id="roles"></a>
## 4. 🛡️ Roles and data access

Zonke stores the account type in `users.role` and the staff assignment in `admin_access.access_role`. The records must refer to the same user ID. An active, verified account and the required MFA checks are prerequisites for privileged actions.

| Role or assignment | Authorized scope |
| --- | --- |
| Buyer | Buyers manage their listings, proposals received, invitations, projects and eligible deposits. |
| Freelancer | Freelancers manage their profiles, saved jobs, proposals, invitations, assigned work and delivery submissions. |
| `owner` | Owners administer the platform, including staff permissions, registration controls, mail, identity reviews, finance and wallet settings. |
| `admin` | Operations administrators manage marketplace accounts, listings, disputes, support, content and categories. They cannot grant staff permissions. |
| `moderator` | Moderators review listings, videos and marketplace users. Editing marketplace records and deleting jobs require additional privileges. |
| `support` | Support staff handle enquiries, tickets and disputes. |
| `content` | Content staff manage publishing, advertising and the category structure. |
| `auditor` | Auditors inspect audit information, health reports and read-only finance reports. |
| `none` | This assignment grants no staff privileges. |

The normal staff account type is `admin`. Zonke also accepts a legacy `owner` account type when the separate assignment is `owner`. A buyer or freelancer cannot inherit staff privileges from a stale assignment. A staff account with a missing or unrecognized assignment cannot enter the staff dashboard.

### 4.1 Assign an operations administrator

1. Sign in as an existing owner and open [Administrator permissions](https://zonke.me/?r=admin-access).
2. Search by numeric staff ID and confirm the intended person. Choose the least privileged assignment that covers the person's duties.
3. Select **Operations administrator** only when full marketplace administration is appropriate. Complete the owner's reauthentication and select **Update access**.
4. Ask the staff member to sign in again. Confirm that the expected modules appear and that the permissions editor remains inaccessible.

Changing staff access revokes the affected sessions. The permissions editor prevents self-edits and owner grants. If no owner is available, follow the verified recovery procedure in the v0.7.6.2 installation guide. Never infer ownership from an email address alone.

<a id="profiles"></a>
## 5. 👤 Profiles and identity verification

Members can edit their display name, headline, country, biography and profile image. The dashboard uses a small circular avatar. Freelancers should also complete their professional details, including skills, rate, education, portfolio and relevant categories.

| Level | Member action | Marketplace meaning |
| --- | --- | --- |
| Level 0 | The member completes basic contact and profile details, including email, phone and address where required. | An eligible public profile can appear in search while identity remains unverified. |
| Level 1 | The member submits identification, a selfie and proof of address for review. | An approved identity review supports the Verified badge. A pending submission does not establish approval. |

Email confirmation and identity verification are separate checks. A verification badge does not guarantee the quality of work. Buyers should review portfolios, agree on deliverables and use an appropriate payment arrangement.

Identity review can lock name and country changes. Administrators should resolve discrepancies through the review workflow. Public profile fields must never contain identity evidence or private contact records.

<a id="jobs"></a>
## 6. 💼 Jobs, proposals and projects

### 6.1 Publish and deliver work

1. A buyer opens **Post a job**, selects a category and describes the deliverables, budget, work arrangement, experience level and applicable deadlines.
2. An authorized reviewer checks the listing. Approval opens an eligible job for proposals and initiates matching job alerts.
3. Freelancers can save the listing or submit a proposal with a price and delivery estimate. Buyers can shortlist proposals, invite candidates or arrange an eligible trial.
4. The parties agree on scope and a delivery plan. Hiring and deposit actions depend on the enabled project and finance configuration.
5. The freelancer submits work. The buyer can request changes or accept eligible milestones. The project history supports subsequent reviews or disputes.

### 6.2 Manage a listing

Owners and operations administrators can open [Manage jobs](https://zonke.me/?r=admin-jobs). Search by title, description, buyer name or an exact ID such as `#125`. Select a status to narrow the list.

| Action | Result |
| --- | --- |
| Edit job | Staff can update the title and description. Published jobs preserve their budget and category. |
| Suspend job | The listing disappears from public search and stops accepting proposals. |
| Delete job | Staff confirm the action and move the listing to Trash. The application preserves its history. |
| Restore from trash | Most restored jobs return to Suspended so staff can review them before publication. A previously cancelled listing returns to Cancelled. |
| Resume job | The previous status returns if the relevant checks pass. A pending listing still requires approval. |

Hired and completed listings are read-only. Linked projects and unresolved trials restrict removal. Before reopening an offer, check the buyer's status, category availability and proposal deadline. Changes generate an audit entry and a buyer notification.

<a id="dashboards"></a>
## 7. 📊 Dashboards, reports and administration

The dashboard keeps the expandable sidebar, theme, search tools, notifications and account menu available while members move between workspace pages. The profile menu includes account settings, screen locking, account switching and sign-out.

Select a statistic to display its underlying records. Search within the results, choose a date range or status and select 10, 25 or 50 rows per page. The default is 10. The separate administrative Jobs and Users lists display up to 20 records per page.

- Buyers can inspect jobs posted, proposals received, projects and invitations sent.
- Freelancers can inspect proposals sent, projects, invitations received and saved jobs.
- Staff see reports determined by their permissions. The operations administrator's user count covers marketplace accounts.
- Monthly and seven-day charts summarize activity. The CSV report uses UTC periods and the current account's permitted data sources.

The [Users](https://zonke.me/?r=admin-users) editor supports basic public profile corrections. The [Categories](https://zonke.me/?r=admin-taxonomy) editor preserves category IDs and checks parent relationships. Content staff can maintain pages, articles, FAQs and advertising through authorized publishing tools.

<a id="advertising"></a>
## 8. 📣 Advertising packages and bookings

Zonke provides eight advertising positions, with four on each side of the marketplace on wide screens. An authorized publisher sets the package name, price in USD, duration from 1 to 365 days and availability. The [advertising page](https://zonke.me/?r=advertise) displays current offers. A campaign retains its quoted package details when a publisher later changes the package.

### 8.1 Submit a campaign

1. Choose an enabled package and a preferred position. Enter the sponsor, message and HTTPS destination.
2. Upload a JPEG, PNG or WebP image up to 3 MiB, or an MP4 video up to 12 MiB and 30 seconds.
3. Submit the campaign for review. A pending request does not reserve inventory.
4. After approval, open **My advertising** and follow the enabled payment procedure. Approval reserves the position for 48 hours. A booking can lapse if the payment is not confirmed in time.
5. Check the campaign state after verification. Review impressions, clicks and click-through rate during the campaign.

### 8.2 Resolve booking conflicts

If a position is occupied, inspect the current booking and expiry. Agree on a different available position with the advertiser before reassigning it. All eight positions use the same package pricing. If all positions are occupied, leave the request pending until space becomes available.

The [owner advert editor](https://zonke.me/?r=text-ads) supports a sponsor, message, destination, final day in UTC and an optional image. Saving without a replacement keeps the current image. Removing the image returns the advert to text. Clearing the sponsor releases the owner position.

### 8.3 Interpret performance reports

An impression records an advert display event. A click records an interaction with the advert link. The click-through rate equals clicks divided by impressions, multiplied by 100. When impressions are zero, a percentage is unavailable. Report confirmed receipts separately from pending orders, refunds and test transactions.

<a id="payments"></a>
## 9. 💳 Payments, wallets and escrow

### 9.1 Hosted credit and debit cards

Stripe Checkout and Paystack are disabled by default. Enable test checkout only on an isolated staging domain with a separate database. The documented configuration uses `ZONKE_CARD_MODE=test` and the chosen provider's private test configuration. PHP requires cURL, a trusted certificate store and outbound HTTPS connectivity. Paystack also requires an account eligible for USD card payments.

The advertiser starts checkout from an approved campaign with at least 30 minutes left on the reservation. A buyer can use an eligible pending sandbox milestone. The provider hosts card entry. Zonke checks the provider's result on the server against the expected reference, mode, amount, currency and status.

If the browser closes, return to the original item and use **Check last payment** before starting another checkout. A 15-minute guard reduces duplicate attempts. A mismatch, expired reservation or uncertain result requires review. A successful staging checkout can activate a test advert or fund a simulated milestone.

### 9.2 Coxy Wallet, x402 and Cardano

The intended blockchain workflow connects Coxy Wallet to an invoice for an advert or eligible project deposit. Cardano Preprod is the initial test environment. Confirm which assets the deployed gateway supports before offering ADA or USDCx. Verify the network, asset identifier, amount, recipient, invoice reference and transaction outcome before accepting a payment.

The wallet integration includes routes for connection proofs, invoices, payment checks and escrow. Additional chains require their own configured provider and end-to-end tests. A connected wallet alone does not establish payment. A browser redirect alone does not establish settlement.

### 9.3 Project escrow and reconciliation

A project deposit belongs to the agreed project or milestone. Keep the deposit reference, delivery decision and any release, return or dispute linked to the same record. Full-project Plutus escrow follows a separate workflow from hosted sandbox card funding.

Before enabling real funds, independently verify contract deployment, chain confirmation rules, duplicate handling, refunds, dispute outcomes and reconciliation. The reviewed patches do not establish production readiness for custody, live settlement or payouts.

<a id="email"></a>
## 10. ✉️ Email delivery and notifications

Zonke attempts to send a verification message after registration and a recovery message after an eligible reset request. Signing in with an unconfirmed account can initiate the verification workflow again. Failed deliveries can remain in an encrypted queue for retry during subsequent website activity.

The traffic-driven design allows processing while the administrator is offline. If the site receives no requests, traffic-driven retries can pause. A scheduled worker is optional where the host supports one.

### 10.1 Configure outgoing mail

1. The owner opens [Email delivery](https://zonke.me/?r=admin-mail) and enters the hosting provider's SMTP settings privately.
2. Select **Test Connection**, save the validated settings and send a test message to a controlled mailbox.
3. Check the queue result, the receiving mailbox and any returned delivery report. SMTP acceptance establishes that the relay accepted the message. Final delivery depends on the receiving provider.
4. If Gmail reports `550 5.7.26`, check SPF authorization and DKIM signing at the authoritative DNS provider. Ask the outbound mail provider to verify the relay configuration and reverse DNS. Retest with a fresh message.

### 10.2 Manage alerts

Freelancers can select categories and subcategories in their professional profile. When a buyer's matching job is approved, the alert workflow can send an email and create a dashboard notification. Members can adjust job alert preferences under [Notifications](https://zonke.me/?r=notifications). Confirm both the category selection and notification settings when investigating a missing alert.

<a id="architecture"></a>
## 11. 🧩 Architecture and data model

Zonke Native uses PHP request handlers, server-rendered HTML, JavaScript enhancements, CSS and MySQL. The public entry point selects a route through the `r` query parameter. For example, `?r=admin-jobs` opens the jobs manager after the applicable access checks.

| Component | Responsibility |
| --- | --- |
| `public_html/` | The web server exposes the public entry point and browser assets. |
| `zonke-app/app/routes.php` | The router maps request methods and route names to handlers. |
| `core.php` | Shared helpers manage sessions, transactions, request checks and error references. |
| `auth.php`, `identity.php` and `signin0762.php` | These modules handle sign-in, MFA, form reuse and failure counters. |
| `access075.php` and `permissions.php` | These modules assign route policies and check staff permissions. |
| `workspace070.php` and `records072.php` | The workspace builds menus, totals, charts, record lists and exports. |
| `manage076.php` and `jobs0761.php` | The marketplace editors validate changes and preserve job state. |
| `advertising.php`, `slots076.php` and `cards076.php` | These modules manage campaigns, owner media and test checkout. |
| `zonke-app/storage/` | Private application storage holds operational files, including `logs/application.log`. |

### 11.1 Data relationships

| Records | Relationship |
| --- | --- |
| `users`, `admin_access` and `user_mfa` | A user ID links the account to its staff assignment and MFA enrollment. |
| `jobs`, `bids` and `projects` | A buyer owns a job. Freelancers submit proposals. A project records the selected engagement. |
| `z761_job_holds` | A hold records the previous status and the suspension or deletion decision. Restore this table together with `jobs`. |
| `z62_ads` and `z76_slot_images` | A slot number associates an owner advert with its optional image. |
| `z63_packages` and `z63_campaigns` | A campaign retains the package terms quoted at submission. |
| `z76_card_orders` | Each test order links a provider reference to an account, amount and intended purchase. |
| `secure_mail_queue` and `notifications` | These records track outgoing messages and member-facing updates separately. |

<a id="installation"></a>
## 12. 🛠️ Installation and upgrades

### 12.1 Prepare the host

Use a 64-bit PHP installation with PDO MySQL, sessions, Sodium, Fileinfo and GD. Enable cURL for external checkout services. Configure HTTPS, a valid certificate chain and MySQL with transactional InnoDB tables. Set PHP upload and request limits high enough for the largest enabled media upload plus form overhead.

Keep the private application outside the public document root. Grant PHP write access only where the application requires it. Keep installation scripts, SQL, tests and backups out of public directories.

### 12.2 Start a new installation

Obtain the complete Zonke Native distribution and the matching database migrations. Use the distribution's Setup Studio instructions to initialize the private configuration, database and first trusted owner. Confirm that both public browsing and owner enrollment work before applying later patches. The incremental ZIP files below cannot build a fresh database or complete site on their own.

### 12.3 Upgrade an existing installation

Back up the database, private application, uploaded media and public assets together. Restore the backup on staging first. Reconcile any local changes, especially custom CSS. Pause live requests while replacing dependent PHP files.

| Starting point | Required action |
| --- | --- |
| Complete v0.7.5.2 or v0.7.6 | Apply v0.7.6.1. Import `upgrade-v0761.sql` in phpMyAdmin, copy the supplied assets and private modules, and replace `routes.php` last. |
| Complete v0.7.6.1 | Apply v0.7.6.2. Run the read-only `01-check-roles.sql`, upload `signin0762.php` first and then copy the remaining private PHP files. Existing sessions require a fresh sign-in. |
| Complete v0.7.6.2 | Apply v0.7.6.3. Copy `challenge763.css` into `public_html/assets/`. Copy `identity.php`, `permissions.php` and `access075.php` into `zonke-app/app/`. |

The v0.7.6.1 migration creates missing tables for owner images, card orders and job holds. The owner's **Create missing tables** action is an alternative when the database account has permission to create tables. Existing malformed tables require separate review.

The role check reports selected account IDs and staff assignments. Confirm that its IDs match the installation. If the staff assignment ENUM lacks `admin`, preserve the original values and their order when adding the missing option. The optional owner recovery SQL is a separate emergency procedure and must remain outside routine upgrades.

Refresh PHP OPcache if necessary. Reopen the sign-in page to obtain a fresh form. The v0.7.6.3 patch leaves the v0.7.6.2 dashboard footer unchanged. Confirm installation by checking the standalone challenge page and the staff ID search field.

### 12.4 Roll back safely

Pause checkouts and record pending order references. Restore the matching PHP and asset versions together. Preserve media, job holds, audit records and payment history. A PHP rollback does not undo database writes or staff assignments. Review these changes independently before reopening access.

<a id="security"></a>
## 13. 🔒 Security, privacy and operations

The server checks the requested route and the member's authority to access the underlying record. A hidden menu item alone cannot protect data. State-changing requests use POST and a session-bound CSRF check. Staff access changes require reauthentication.

Operators should follow these practices throughout the deployment lifecycle.

- Keep application configuration, encryption material, identity evidence and database backups private. Never include credentials, recovery codes, verification links or wallet secrets in issue reports.
- Restrict access to operational logs. Share a sanitized error reference, timestamp, route and relevant failure stage when requesting help.
- Preserve the encryption configuration needed to read existing protected records. Test restoration in isolation before relying on a backup.
- Separate staging and production databases, mail delivery targets, payments and wallet networks. Use synthetic accounts for acceptance testing.
- Review staff assignments after personnel changes. Confirm that revoked sessions can no longer access privileged pages.
- Document retention periods, access requests, deletion procedures and incident escalation for the installation. Assign an accountable person to review the published privacy and data protection information.

The operator should review the [Privacy Policy](https://zonke.me/?r=page&slug=privacy), [Terms and Conditions](https://zonke.me/?r=page&slug=terms) and [GDPR and Data Protection](https://zonke.me/?r=page&slug=gdpr) pages against actual operations. This specification does not certify legal compliance.

<a id="testing"></a>
## 14. 🧪 Testing and acceptance criteria

Use independent staging sessions and at least two unrelated buyer and freelancer accounts. Record the application version, PHP version, database engine, route, expected outcome and observed outcome for each test.

| Test | Expected outcome |
| --- | --- |
| Public browsing | Home loads, search changes results and pagination preserves the selected filters. |
| Registration | The new account is created once. The latest verification message opens the intended workflow. |
| Missing assignment | An unassigned staff account receives a useful denial and cannot open administration pages. |
| MFA | A fresh code succeeds. An already consumed code fails. A valid unused recovery code works once. |
| Access revocation | A change made during a pending MFA challenge prevents the previous assignment from taking effect. |
| Member isolation | One member cannot read another member's private project, messages, reports or attachments by changing an ID. |
| Staff isolation | Operations administrators can manage listings. Only an owner can change staff assignments. |
| Profile discovery | A freelancer with no completed jobs can appear under a selected category. Public edits apply to the same numeric profile. |
| Job lifecycle | Suspending hides the listing. Restoring a deleted open job requires an explicit resume before publication. |
| Job alerts | A matching subscriber receives the configured alert. A member who opted out does not receive that alert. |
| Advertising | A conflicting booking remains protected. An approved advert uses the agreed slot and quoted duration. |
| Checkout | A verified test payment fulfills the intended order once. Wrong amounts, expired bookings and repeated returns cannot create a second fulfillment. |
| Recovery | A staging restore retains account permissions, active reservations, job holds and private media references. |

### 14.1 Optional local tests

The patch includes CLI checks for developers. Run them from the extracted patch directory against a complete application copy. Replace the example path with the private application directory. The SQLite checks require PDO SQLite.

```bash
php tests/access.php /absolute/path/to/zonke-app/app
php tests/signin.php /absolute/path/to/zonke-app/app
php tests/challenge.php /absolute/path/to/zonke-app/app
```

The challenge test deliberately simulates a factor service failure and can print a diagnostic line. Check its final result. The v0.7.6.2 route tests covered 226 route entries. The v0.7.6.3 local checks exercised the standalone form, staff lookup, synthetic factor verification, revoked access and replay rejection. The full acceptance table remains a deployment checklist.

<a id="troubleshooting"></a>
## 15. 🩺 Troubleshooting

| Symptom | Recommended investigation |
| --- | --- |
| The administrator has no active assignment. | Run the read-only role check. Match the account ID to its staff assignment and ask the verified owner to correct it. Repeated sign-in attempts cannot assign access. |
| The MFA challenge returns HTTP 500. | Match the displayed reference in `storage/logs/application.log`. Confirm that all patch files are present. Check whether the error happened before the form appeared or after submission. |
| MFA reports a factor-stage error. | Check the factor service, enrollment record and protected configuration. Use a previously issued unused recovery code if available. Preserve the existing enrollment while investigating. |
| A request returns HTTP 403. | Confirm the role permits the action and reload any expired form. A stale sign-out request should return home. Check the current account before assuming the session ended. |
| Sign-in returns HTTP 429. | Wait for the displayed interval and reload the form. Check whether other users share the same network address. |
| The home page fails after an upgrade. | Check the database migration and deployed PHP versions. A database helper line identifies where a query failed. Use the driver code and caller location to identify the operation. |
| A mail record says accepted but Gmail returns the message. | Read the final delivery report and inspect the sending domain's authentication. A queue entry cannot prove inbox delivery. |
| MySQL reports error 1267. | Compare the collations of the text columns involved in the comparison. Test a compatible collation change on a backup before modifying production. |
| A profile appears unchanged. | Compare numeric IDs, reopen the public profile and confirm that the correct profile fields were saved and are eligible for publication. |
| An advert position is already booked. | Check both the owner advert and the paid campaign reservation. Select an agreed free position or wait for expiry. |
| A checkout remains pending. | Use the original order's verification action. Compare the provider reference and amount before considering another attempt. |

The original production MFA error remains unconfirmed until its matching server log is available. Avoid sending entire logs, screenshots of identity evidence or authentication details to support.

<a id="releases"></a>
## 16. 📦 Release history and contributions

| Version | Main change |
| --- | --- |
| v0.6.6 | The email delivery engine introduced immediate delivery attempts and traffic-driven retries. |
| v0.7.0–v0.7.2 | The workspace added role-specific dashboards, identity features, persistent navigation and interactive records. |
| v0.7.3–v0.7.4 | Freelancer categories, profile improvements and matching job alerts extended discovery. |
| v0.7.5–v0.7.5.2 | Staff permissions, owner sign-in and authenticator QR enrollment were refined. |
| v0.7.6 | Owner advertising images, marketplace editors, dynamic filtering and hosted card test checkout were introduced. |
| v0.7.6.1 | The application added advertising table fallbacks and reversible job management. |
| v0.7.6.2 | Sign-in gained role-bound sessions, failure-only counters and account switching. |
| v0.7.6.3 | The MFA form became independent of the main layout. Staff lookup and recovery handling were improved. |

Contributors should describe the user-visible problem, affected roles, changed files, database impact and rollback procedure. Include a regression test for the intended action and a denial test for an unauthorized account. Document any new route in the permission map and check both the screen and its data source.

Use synthetic examples and remove personal information before submitting a report. Report sensitive defects privately through [the security reporting process](SECURITY.md).

<a id="company"></a>
## 17. 🏢 Company and support

**Coxygen Global Pty Ltd** develops Zonke Native. Bernard Sibanda is the author of this specification. The company's work includes online marketplaces, blockchain infrastructure and digital tools for creators and developers.

| Resource | Contact or destination |
| --- | --- |
| Company website | [Coxygen Global](https://coxygen.co/) |
| Marketplace | [Zonke](https://zonke.me/) |
| Administration and security | [admin@zonke.me](mailto:admin@zonke.me) |
| Member support email | [support@zonke.me](mailto:support@zonke.me) |
| Business enquiries | [Contact Zonke](https://zonke.me/?r=contact) |
| Public help | [Help centre](https://zonke.me/?r=support) |
| Member support | [Support tickets](https://zonke.me/?r=tickets) |
| Community | [Telegram](https://t.me/coxygenglobal/1) · [WhatsApp](https://chat.whatsapp.com/L8j3BnR2jh3HhBFBJ1awp6) |
| Updates and tutorials | [X](https://x.com/wimscardano) · [YouTube](https://www.youtube.com/@wimscardano/videos) |

For technical support, include the affected release, route, account type, time with time zone, sanitized reference and steps that reproduce the problem. Keep account-specific matters out of public community channels.

<a id="glossary"></a>
## 18. 📖 Glossary

| Term | Meaning |
| --- | --- |
| ADA | ADA is the native currency of Cardano. Test networks use test assets. |
| Assignment | A staff assignment determines which administrative permissions an eligible account receives. |
| Campaign | A campaign is an advert booked for a particular position, price and duration. |
| Cardano Preprod | Preprod is a Cardano test network used to evaluate integrations before production deployment. |
| Coxy Wallet | Coxy Wallet is the wallet integration used for supported account, signing and payment workflows. |
| CSRF | Cross-site request forgery is an attempt to make a browser submit an unintended authenticated action. Zonke checks a session token on protected requests. |
| CTR | Click-through rate expresses advert clicks as a percentage of impressions. |
| DKIM | DomainKeys Identified Mail lets a receiving service check a domain's digital signature on a message. |
| DNS | The Domain Name System publishes records used to locate services and verify domain settings. |
| ENUM | A MySQL ENUM column restricts stored values to a defined list. |
| Escrow | Escrow holds funds under agreed release or return conditions. The implementation determines which conditions are enforceable. |
| GDPR | The General Data Protection Regulation is a European Union framework for personal data protection. |
| InnoDB | InnoDB is the MySQL storage engine used for transactional updates and record locking. |
| KYC | Know Your Customer refers to the process of collecting and reviewing identity information. |
| MFA | Multi-factor authentication requires an additional form of verification during sign-in. |
| Milestone | A milestone is an agreed portion of a project with its own deliverable and acceptance criteria. |
| PDO | PHP Data Objects provides the application's database access interface. |
| Plutus | Plutus is a Cardano smart contract platform used to express on-chain validation rules. |
| Recovery code | A recovery code is a single-use alternative to an authenticator code for an enrolled account. |
| Sandbox | A sandbox is an isolated environment where a workflow can be tested without live settlement. |
| SMTP | The Simple Mail Transfer Protocol transfers outgoing email between clients and mail servers. |
| SPF | The Sender Policy Framework publishes which servers may send mail for a domain. |
| TOTP | A time-based one-time password is a short-lived code generated by an authenticator app. |
| USDCx | USDCx is a dollar-linked digital asset referenced by the payment specification. Its network and asset identifier must be verified for each integration. |
| UTC | Coordinated Universal Time provides a common reference for reports, logs and expiry calculations. |
| x402 | x402 is a payment protocol that uses HTTP payment requests and verification to coordinate access to a resource or service. |

<a id="licence"></a>
## 19. ⚖️ MIT licence

The following licence applies to original Zonke Native code and documentation that Coxygen Global Pty Ltd releases under MIT. Third-party software, commercial templates, trademarks, photographs, user submissions and other separately licensed materials retain their respective terms.

### MIT License

Copyright (c) 2026 Coxygen Global Pty Ltd

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
