# v0.3.0 hosting acceptance tests (browser-only)

Use synthetic accounts and a private staging deployment. The offline suites are not a substitute for these tests.

| Test | Expected |
|---|---|
| Upgrade existing 32-table v0.2.0.3 installation | 42 tables; three APPLIED history records; original owner, MFA, content and jobs unchanged |
| Repeat migration | No duplicate data, no old migrations replayed |
| Setup disabled | Setup URL unavailable after removing activation file |
| Guest pages | Homepage, Find work, Find talent, About load; 20-result pagination |
| Owner sign-in and MFA | Existing authenticator works; staff permissions unchanged |
| Job management | Buyer creates job, selects subcategory, skills, budget, proposal and delivery dates; moderator approves |
| Advanced filtering | Matching category/skill/experience/work mode/budget only; expired jobs excluded |
| Cancel job | Pending proposals rejected; invitations revoked; active trials prevent cancellation |
| Talent profile | Freelancer updates availability, experience and rate; portfolio edit works; optional GD photo re-encoded |
| Public ratings | Only sandbox completion/review counts; no fake badges or KYC claims |
| Saved jobs | Save/remove; unavailable listing doesn't disclose private job details |
| Invitations | Buyer invites from freelancer profile; recipient accepts/declines; unrelated user denied; no hiring on invite acceptance |
| Proposal | Freelancer submits and updates pending proposal; withdraw/resubmit; duplicate or expired bid rejected |
| Trial | Offer with due date, accept, submit, request revisions, resubmit, complete; amount explicitly nonfinancial |
| Trial dispute | Either participant reports; support/owner resolves; content editor denied |
| Hiring | Buyer hires chosen bid, creates one project; all open trials must be resolved first; duplicate hire blocked |
| Milestone plan | Split agreed USD 1,000 into 200, 600, 200; invalid total rejected; freelancer accepts; 3 milestones visible |
| Pending plan | Submitting work blocked; decline/withdraw leaves original schedule unchanged |
| Parallel milestone review | Submit two milestones, accept one, request change on other; state reflects remaining tasks |
| Completion | Only after every milestone is accepted; rating available after completion; no money moves |
| Activity history | Submission, revision and acceptance entries visible only to participants |
| Project dispute | Pending plan withdrawn; no delivery while disputed; admin sandbox resolution works |
| Inbox | Buyer starts chat, freelancer replies, unread badge changes, mark read through displayed page |
| Message attachment | Upload permitted small text/PDF/JPEG/PNG, recipient downloads; blocked conversation cannot send |
| Private files | Wrong MIME/extension, invalid filename, excessive size/quota rejected; outsider denied; storage outside web root |
| Scanner | Required mode fails closed if unavailable; basic mode is not antivirus |
| Profile photo | JPEG/PNG only, size/dimension bounds, re-encoding; remove photo; suspended profile not served |
| Admin reports | Owner/auditor see grouped counts; other roles denied |
| Access control | Direct POST without CSRF denied, sensitive GET denied, cross-user project/trial/message IDs denied |
| Mail | Queue test from owner, Cron Jobs processes it; actual inbox arrival verified |
| Storage and key | Private paths not accessible via HTTP; preserve encryption key; no raw credentials in status/errors |

## Read-only phpMyAdmin checks

```sql
SELECT version, state, applied_at FROM schema_migrations ORDER BY version;
SELECT COUNT(*) AS table_count FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE();
```

Expected 3 applied history entries and 42 tables for an unmodified dedicated database. These queries do not reveal account details or modify anything. Do not send full database dumps to troubleshoot.

## Offline developer tests (already provided; optional for a development environment)

`php tests/marketplace.php` and `php tests/migration-simulation.php`. They are deliberately CLI-only; no need to make them public or run them on your hosting. The migration simulation uses a fake database, not a live server. For live database acceptance, use the protected Setup Studio and workflow checklist above. A full concurrency and load test remains required before public production.
