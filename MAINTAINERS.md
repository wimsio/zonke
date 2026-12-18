# 👥 Zonke maintainers

This directory identifies the public contacts for [Zonke Native](https://zonke.me) and describes how the project handles reviews, releases and handovers.

## 1. Public contacts

| Responsibility | Contact |
| --- | --- |
| Project stewardship | Coxygen Global Pty Ltd coordinates project administration through [admin@zonke.me](mailto:admin@zonke.me). |
| Project specification | Bernard Sibanda is the author credited in the [README](README.md). Send documentation corrections through the contribution process. |
| Technical review and release coordination | Request a maintainer through [admin@zonke.me](mailto:admin@zonke.me). Include the component and contribution reference. |
| Member assistance | Send account, listing, advert and project enquiries to [support@zonke.me](mailto:support@zonke.me). |
| Private security review | Follow [SECURITY.md](SECURITY.md) and send the initial report to [admin@zonke.me](mailto:admin@zonke.me). |

This directory lists contact responsibilities. It does not identify individual production operators or confer repository or application permissions.

## 2. Route a review

| Area | What should the reviewer check? |
| --- | --- |
| Account access and MFA | Check assignment changes, session revocation, enrollment, replay prevention and account recovery. |
| Marketplace and profiles | Check search visibility, record ownership, approval status and the handling of private identity evidence. |
| Projects and communications | Check that only authorized participants can access messages, attachments and delivery records. |
| Advertising and finance | Check booking conflicts, expiry, duplicate verification, order amounts and the separation of test and live records. |
| Hosting and email | Check cPanel installation steps, migration order, queue behaviour and sanitized diagnostics. |
| Documentation and translations | Check the audience, version, cross-references, accessibility and terminology. |

## 3. Prepare a release

- [ ] Confirm the base version, changed files and installation order. State clearly whether the distribution is a full installation or a patch.
- [ ] Review permissions, migration behaviour and recovery steps with the relevant reviewer.
- [ ] Run the applicable tests and record the software versions, results and untested areas.
- [ ] Inspect the archive for accidental configuration, logs, member information and generated test data.
- [ ] Test extraction and compare the contents with the release manifest. Verify checksums when supplied.
- [ ] Update the [changelog](CHANGELOG.md), installation instructions and support guidance. Distinguish local testing from deployment confirmation.
- [ ] After an authorized deployment, check public browsing, sign-in, role boundaries and the changed workflows. Record the outcome.

## 4. Change or hand over responsibilities

A contributor interested in maintaining a component can send examples of prior work, the proposed scope and availability to the project steward. The steward should document the decision and grant only the permissions required for the assignment.

When a maintainer steps down, record open issues, pending reviews, release dependencies and unresolved regressions. Transfer responsibility through approved access controls, revoke obsolete access and update this directory. Never transfer personal credentials or publish private contact details.

For review disputes or conflicts of interest, follow [GOVERNANCE.md](GOVERNANCE.md).

---

[Zonke Native](README.md) · [Coxygen Global Pty Ltd](https://zonke.me) · [MIT licence](LICENSE)
