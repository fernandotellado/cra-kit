# Worksheet for the ENISA reporting platform

Fill this in before you log in to the Single Reporting Platform (SRP). Once the 24-hour clock is running, you don't want to find out that a field takes 255 characters or that dates go in UTC.

Fields, limits and when they are required come from the [ENISA SRP glossary](https://www.enisa.europa.eu/topics/product-security/single-reporting-platform-srp/cra-srp-glossary2) (version 1.3, 10 September 2026). ENISA keeps updating the platform (1.2.1 shipped on 20 October 2026), so check against the live form.

## Access (sort it out before you need it)

- Portal: https://portal.cra-srp.enisa.europa.eu/
- You register as an authorised representative (AR) of your company, with an EU Login account and two-step verification. The EU Login options that work with the least fuss: a platform passkey, a security key or the EU Login mobile app.
- You pick the CSIRT designated as coordinator for the country of your company's main establishment and accept the terms.
- The CSIRT validates your registration in parallel. You don't need to wait for validation to notify.
- If someone else needs to be able to notify (an on-call colleague), the primary representative has to be verified before inviting them. Invitations expire after 7 days.
- Platform support: cra-srp-helpdesk@enisa.europa.eu

Your details:

| Item | Value |
|---|---|
| Primary representative (AR) | |
| Secondary representatives | |
| Coordinating CSIRT | |
| Validation status | |
| Where the emergency access details are kept | |

## Work out the deadlines

In Tools > CRA Kit, with the kit's plugin, or by hand, in UTC:

| Milestone | Date and time UTC |
|---|---|
| Awareness of exploitation (or of the incident) | |
| Early warning (awareness + 24 h) | |
| Notification (awareness + 72 h) | |
| Fix or mitigation available (vulnerabilities only) | |
| Final report (vulnerability: fix + 14 days; incident: 72 h notification + 1 month) | |

## Common fields

| No. | Field | Limit | 24 h | 72 h | Final | What to enter for a plugin or theme |
|---|---|---|---|---|---|---|
| 1 | Notification type | Vulnerability / Incident | Required | - | - | Vulnerability for a code flaw being exploited. Incident if your publishing account, update server or similar was compromised. |
| 2 | Title | 255 | Required | - | - | `Actively exploited stored XSS in Example Forms form builder` |
| 3 | Summary | 4000 | Required | - | - | What is happening, since when you know, what evidence of exploitation you have. No exploit code. |
| 4 | Manufacturer name | automatic | - | - | - | Filled in by the platform. |
| 5 | Member States where product available | list | Required | - | - | Countries where you know it's used. A plugin in the WordPress.org directory is downloadable across the EU: tick all of them if you can't narrow it down. |
| 6 | Product Name | 255 | Required | - | - | The plugin or theme's commercial name. |
| 7 | Product Version | 255 | Required | - | - | Affected range: `2.0.0 - 2.4.0` |
| 7a | Additional Information | 255 | Optional | - | - | WordPress.org slug or product URL. |
| 8 | Product Type | Default / Important / Critical | Optional | - | - | Nearly every plugin and theme is Default. Check Annex III if your product is a password manager, a firewall or anti-malware. |
| 9 | Product class | list | Optional | - | - | Only for Important or Critical. |
| 10 | Product category | list | Optional | - | - | Only for Important or Critical. |
| 11 | End of support indicator | Yes / No | Optional | - | - | Whether the affected version is out of support. |
| 12 | Component name | 255 | Optional | - | - | If the flaw is in a third-party library: `dompurify 3.2.6` |
| 13 | Mitigating measure expected shortly | Yes / No | Optional | - | - | |
| 14 | User action able to reduce impact | 4000 | Optional | - | - | Same as what you tell users in the notice: deactivate, block, check. |
| 15 | Considered sensitivity of information | 255 | Optional | Optional | - | If you ask for it not to be shared yet, say why in one sentence. |
| 16 | Corrective or mitigating measures taken | 2000 | Optional | Optional | **Required** | Version released, date, other measures. |
| 17 | Corrective measures users can take | 4000 | Optional | Optional | **Required** | `Update to 2.4.1. Check for unknown administrator accounts…` |
| 18 | Attack vector | 255 | - | Optional | - | `Network, authenticated (contributor role)` |

## Actively exploited vulnerability (AEV)

| No. | Field | Limit | 24 h | 72 h | Final | What to enter |
|---|---|---|---|---|---|---|
| v19 | CVE ID | 255 | Optional | - | - | If assigned. Wordfence, Patchstack and WPScan are CNAs and can assign one. |
| v20 | EUVD ID | 255 | Optional | - | - | European Vulnerability Database identifier, if there is one. |
| v21 | General information | 4000 | Optional | **Required** | - | General nature of the flaw and of the exploit. |
| v22 | Date corrective measure available | date and time | Optional | Optional | **Required** | Release date of the fixed version, in UTC. |
| v23 | Details of security update or corrective measure | 2000 | Optional | Optional | **Required** | What the fixed version changes. |
| v24 | Severity description | 4000 | Optional | Optional | **Required** | CVSS vector and score plus one sentence explaining it. |
| v25 | Impact description | 4000 | Optional | Optional | **Required** | What the attacker gets and how many sites may be affected. |
| v26 | Date and time aware of AEV | date and time | **Required** | - | - | When you had reliable evidence of exploitation, in UTC. This starts the clock. |
| v26a | Date and time AEV occurred (UTC) | date and time | Optional | automatic | - | First known exploitation, if earlier. |
| v27 | Malicious actor | 100 | Optional | Optional | Required if known | |
| v28 to v30 | Particularly exceptional circumstances (PEC) | list and 800 | - | Optional | - | Only if you ask to delay dissemination for security reasons. |

## Severe incident (SI)

| No. | Field | Limit | 24 h | 72 h | Final | What to enter |
|---|---|---|---|---|---|---|
| i31 | Suspected unlawful or malicious act | 255 | **Required** | automatic | - | Whether you suspect an unlawful or malicious act behind it. |
| i32 | General information on incident nature | 4000 | Optional | **Required** | - | |
| i33 | Applied and ongoing mitigation measures | 4000 | Optional | Optional | **Required** | |
| i34 | Severity description | 4000 | Optional | Optional | **Required** | |
| i35 | Impact description | 4000 | Optional | Optional | **Required** | |
| i36 | Threat type or root cause | 255 | Optional | Optional | **Required** | |
| i37 | Date and time aware of incident (UTC) | date and time | **Required** | - | - | |
| i38 | Date and time incident occurred (UTC) | date and time | Optional | Optional | - | |
| i39 | Initial assessment | 4000 | Optional | **Required** | - | |

## Early warning draft

This is enough at 24 hours. Don't wait for the fix.

```
Notification type: Vulnerability
Title:
Summary:
Member States:
Product name:
Product version:
Date and time aware (UTC):
Component name (if third-party):
User action able to reduce impact:
Mitigating measure expected shortly: Yes / No
```
