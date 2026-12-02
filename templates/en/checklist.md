# Checklist for plugin and theme sellers

Not legal advice. First decide whether the Regulation applies to you, and in what role, using the [Commission guidance (C/2026/6013)](https://eur-lex.europa.eu/eli/C/2026/6013): manufacturer, open-source software steward or out of scope.

## Now (since 11 September 2026)

- [ ] I know what I am for each product. I can be the manufacturer of the paid version and the open-source steward of the free one.
- [ ] I have an EU Login account with two-step verification and I'm registered as a representative on the ENISA platform (`srp-notification-worksheet.md`).
- [ ] A second person can notify if I'm not around, or I know who will do it for me (and delegating doesn't remove my responsibility).
- [ ] I have a public channel for vulnerability reports: `security.txt` and an email address someone reads (`vulnerability-disclosure-policy.md`).
- [ ] I know how I'll find out that something of mine is being exploited: Wordfence, Patchstack and WPScan alerts for my products, support forums, customer emails.
- [ ] My user notice templates (01 to 04) are filled in with my details and channels.
- [ ] I have the list of third-party components for each product (with the CRA Kit plugin) and I've gone through the HIGH findings.
- [ ] I know where the case log is (`case-log.md`) and who fills it in.

## Every release

- [ ] I generate the SBOM of the version I distribute and keep it next to the tag.
- [ ] I go through the component report: known vulnerabilities, abandoned packages, development dependencies slipping in, assets loaded from elsewhere.
- [ ] If I find a vulnerability in a component, I tell its maintainer (template 05).
- [ ] If the release fixes a security flaw: changelog line starting with "Security", readme upgrade notice and, if it was being exploited, a user notice (template 02).
- [ ] I review the code's security before releasing.

## Before 11 December 2027

- [ ] Coordinated disclosure policy published and enforced (Annex I, Part II, points 5 and 6).
- [ ] Single point of contact that users can identify (Article 13(17)).
- [ ] Support period decided and justified in writing, with the end date visible at purchase (Article 13(8) and (19)).
- [ ] Licensing model reviewed: security updates are free during the support period.
- [ ] Security updates separate from functionality updates where feasible.
- [ ] Annex II security information in the readme and on the product page (`product-security-information.md`).
- [ ] Risk assessment and Annex I, Part I essential requirements (security by design, secure by default, no known exploitable vulnerabilities).
- [ ] Annex VII technical documentation, SBOM included.
- [ ] Conformity assessment, EU declaration of conformity and CE marking (`eu-declaration-of-conformity.md`).
- [ ] Checked whether any of my products falls under Annex III (password managers, anti-malware, firewalls…) and which procedure applies.
