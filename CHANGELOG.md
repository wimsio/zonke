# 📦 Zonke Native changelog

This history summarizes the documented releases of [Zonke](https://zonke.me) through v0.7.6.3. It describes changes in the release packages. Check the installed files before assuming that a particular site includes a change.

## Unreleased

No additional changes are recorded in this edition. Contributors should describe user-visible changes here until the next release is prepared.

## v0.7.6.3 · 18 December 2026

### Changed

- The MFA sign-in challenge now uses a standalone form that can load independently of the marketplace layout.
- Owners can find a staff account by its numeric ID in Administrator permissions.
- The verification workflow rechecks the account and assignment before consuming a code. An unused recovery code can be checked independently when authenticator data cannot be decrypted.
- Unexpected verification failures now produce a reference and a diagnostic stage for investigation.

### Upgrade notes

Apply this patch to a complete v0.7.6.2 installation. Replace the three supplied private PHP files and install the challenge stylesheet. The dashboard footer still displays v0.7.6.2. Confirm the installed patch by checking the challenge form and staff ID search.

Local checks covered fresh codes, replay rejection, revoked access, simulated decryption failure and recovery. The original production HTTP 500 cause remains unconfirmed.

## v0.7.6.2 · 18 December 2026

### Changed

- Sign-in recognizes a legacy owner account type when its separate staff assignment also identifies the owner.
- Sessions are tied to the account type and staff assignment. The account menu includes **Switch account**.
- Failed sign-in checks count once per applicable account and IP limit. Reusing a consumed form does not add another failure.
- Operations administrators see marketplace accounts in their user statistics.

### Upgrade notes

Apply this patch after v0.7.6.1. Existing sessions require a fresh sign-in. Run the read-only role check before changing permissions. The optional owner recovery procedure is reserved for independently verified installations with no assigned owner.

## v0.7.6.1 · 18 December 2026

### Added and fixed

- Owners and operations administrators can suspend, resume, delete and restore eligible jobs. The application preserves previous job status and protects project history.
- Public browsing can continue when the optional advertising image table is missing.
- The dashboard converts database totals to numeric values before formatting them. Database diagnostics include a driver code and caller location.

### Upgrade notes

The cumulative patch supports complete v0.7.5.2 and v0.7.6 installations. The migration adds missing tables for slot images, card orders and job holds. Preserve job holds when restoring the jobs table.

## v0.7.6 · 17 December 2026

- Authorized staff can edit marketplace profiles, job details and categories. The user and job lists gained dynamic search and filters.
- Owner adverts gained optional images. Campaign reviewers can identify occupied positions and select an available alternative.
- Hosted Stripe and Paystack checkout adapters were added for staging. Live card processing and payouts remain outside this release.

## Earlier milestones

| Version | Change |
| --- | --- |
| v0.7.5–v0.7.5.2 | These releases refined owner and staff sign-in, permission checks and QR enrollment for authenticator apps. |
| v0.7.3–v0.7.4 | Freelancers gained category selection and matching job alerts. Profile updates and public discovery were refined. |
| v0.7.0–v0.7.2 | These releases introduced role-specific workspaces, identity features, persistent dashboard navigation and searchable records behind statistics. |
| v0.6.6 | The mail workflow added immediate delivery attempts and traffic-driven retries for queued messages. |

See the [upgrade guide](README.md#installation) for deployment order. Report a regression through [Support](SUPPORT.md) or email [support@zonke.me](mailto:support@zonke.me). Send private security concerns to [admin@zonke.me](mailto:admin@zonke.me).

---

[Zonke Native](README.md) · [Coxygen Global Pty Ltd](https://zonke.me) · [MIT licence](LICENSE)
