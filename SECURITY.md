# 🛡️ Zonke security policy

Report suspected security issues privately to [admin@zonke.me](mailto:admin@zonke.me). Use **Zonke security report** in the subject. For ordinary sign-in or delivery problems, start with [support@zonke.me](mailto:support@zonke.me).

## 1. Scope and release status

This policy covers the Zonke Native project and the service at [zonke.me](https://zonke.me). It covers account access, identity evidence, private messages, uploads, staff permissions, adverts, project records and payment integrations.

| Release | Reporting guidance |
| --- | --- |
| v0.7.6.3 | This is the latest documented patch in this set. Include the underlying installation version when reporting a problem. |
| v0.7.6.2 and earlier | Reports are welcome. Identify the installed patches so maintainers can assess whether a later change addresses the issue. |
| Modified or third-party deployments | Identify the relevant customization and notify the deployment operator privately. |

The [changelog](CHANGELOG.md) records published changes. This document makes no commitment to backport fixes to a particular branch. An installation may differ from the most recent documented patch.

## 2. What to report

Examples include a buyer seeing another buyer's private project, a revoked staff session retaining access, a private identity file becoming public or a payment being credited twice. Stop as soon as you have enough information to describe the issue.

Use accounts and records you control in an authorized test environment. Do not access another person's records, disrupt the live service, transfer funds or publish reproduction details. If unrelated personal data appears unexpectedly, close the page and report the location without copying it.

## 3. What to send

1. Describe the affected feature, release and environment. Include the time and time zone.
2. Explain the permissions you expected and the outcome you observed.
3. Provide the minimum steps needed to reproduce the issue with fictional records.
4. Include a sanitized error reference and a safe way to contact you.
5. Tell the team if you believe access or exposure is continuing.

Keep the first email brief. Exclude credentials, MFA codes, private keys, seed phrases, session cookies, database exports, identity documents and raw logs. Ask for an agreed private transfer method if additional evidence is necessary.

## 4. How a report is handled

The reviewer should acknowledge receipt, assign a reference and assess whether anyone remains at risk. Active exposure or unauthorized financial activity takes priority. The reviewer should explain the next step and agree on an update schedule with the reporter.

For an accepted report, the maintainer coordinates containment, a fix and a regression test. If a report cannot be reproduced, the reviewer should explain what additional information would help. If the team declines a report, it should explain the reason and invite relevant new evidence. No fixed response or resolution time is promised.

The team should agree on disclosure timing with the reporter and publish a sanitized advisory when appropriate. Reporter credit requires consent. Keep identifying details out of public commits, issues and release notes.

## 5. Operator checks

After a fix, verify both the permitted action and the denied action. Recheck active sessions, direct record links, downloads and exports where relevant. Reconcile affected orders before repeating any settlement. Follow the [release review process](MAINTAINERS.md) and document any remaining exposure privately.

---

[Zonke Native](README.md) · [Coxygen Global Pty Ltd](https://zonke.me) · [MIT licence](LICENSE)
