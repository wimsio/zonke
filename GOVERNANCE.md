# 🏛️ Zonke project governance

Coxygen Global Pty Ltd stewards [Zonke](https://zonke.me). This document explains how contributors and maintainers propose changes, resolve disagreements and record decisions about the software.

## 1. Responsibilities and boundaries

| Participant | Responsibility |
| --- | --- |
| Community members | Members identify problems, propose improvements and explain how changes affect their work. |
| Contributors | Contributors prepare focused changes, provide evidence and respond to review. |
| Maintainers | Maintainers assess compatibility, review contributions, coordinate releases and document decisions. |
| Project steward | Coxygen Global Pty Ltd resolves escalated project decisions and identifies who may authorize a release or change repository access. |
| Deployment operators | Operators decide when to deploy an approved release and remain responsible for their installation, backups and access controls. |

Repository responsibilities and marketplace permissions are separate. A contributor does not receive access to member records. An application administrator does not automatically receive repository write access. The [maintainer guide](MAINTAINERS.md) explains how to request a review or raise a conflict.

## 2. Propose a change

For a small correction, describe the issue and submit a focused pull request. For a change that affects multiple roles, stored data or integrations, write a short proposal explaining the problem, affected users, alternatives, expected benefit, failure cases and rollback plan.

Keep ordinary engineering discussions visible to contributors. Move vulnerabilities, identity evidence, personnel matters and account-specific disputes to the appropriate private channel. Publish a sanitized summary when the decision affects other users.

## 3. Review and decide

Maintainers seek agreement through evidence and discussion. They should consider usability, accessibility, security, privacy, maintenance cost, compatibility with existing installations and the ability to reverse the change.

| Change | Review approach |
| --- | --- |
| Documentation or presentation | A maintainer checks accuracy, readability and links. |
| Application behaviour | A reviewer checks the expected outcome, affected roles and regression tests. |
| Authentication, money movement, identity data or schema changes | The author should request an independent review and provide a recovery plan. The reviewer should identify any unresolved risk before release. |
| Urgent incident | An authorized operator can contain the immediate problem within their remit. Maintainers should document the action, verify recovery and review the decision afterwards. |

Record the outcome as accepted, deferred or declined. Include the rationale, unresolved questions and any follow-up owner. A merged contribution does not establish that the public website has been updated.

## 4. Handle disagreement and conflicts

A participant with a financial, personal or professional conflict should disclose it and leave the decision to an uninvolved reviewer. When reviewers disagree, summarize the options and identify what evidence could settle the question. A small reversible trial may help.

If the disagreement remains unresolved, send the decision record and requested outcome to [admin@zonke.me](mailto:admin@zonke.me). Ask for an independent reviewer if the escalation concerns the original decision-maker. New evidence can justify reconsideration.

## 5. Amend this document

Propose amendments through the same review process. Explain which responsibility or decision changes and update the related documents in the same contribution. Direct member support requests to [support@zonke.me](mailto:support@zonke.me) and conduct reports to the [Code of Conduct](CODE_OF_CONDUCT.md).

---

[Zonke Native](README.md) · [Coxygen Global Pty Ltd](https://zonke.me) · [MIT licence](LICENSE)
