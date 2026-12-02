# Component report for Demo Shop Tools 1.2.0

Generated on 2026-12-02 17:58 (UTC) with CRA Kit 1.0.0 from `demo-shop-tools`. It is a starting point for due diligence on third-party components (Article 13(5) of Regulation (EU) 2024/2847), not a certification. Review by hand everything marked with medium or low confidence.

## Summary

| Field | Value |
|---|---|
| Files scanned | 12 (PHP 3, JS 1, CSS 1) |
| Identified components | 5 |
| Findings (high / medium / info) | 3 / 7 / 2 |
| Online check | yes |

## Findings

- **HIGH** guzzlehttp/guzzle 7.4.0 has known vulnerabilities: CVE-2022-31090, CVE-2026-67339, CVE-2022-29248, CVE-2026-55767, CVE-2026-67353, CVE-2022-31042, CVE-2026-69245, CVE-2026-59883, CVE-2026-67354, CVE-2022-31091, CVE-2026-69246, CVE-2026-67355, CVE-2026-55568.
- **HIGH** guzzlehttp/psr7 2.1.0 has known vulnerabilities: CVE-2026-48998, CVE-2026-59882, CVE-2026-49214, CVE-2022-24775, CVE-2026-55766, CVE-2023-29197.
- **HIGH** phpunit/phpunit 9.5.10 has known vulnerabilities: CVE-2026-24765.
- **MEDIUM** Development package phpunit/phpunit is shipped in vendor/phpunit/phpunit. Build releases with `composer install --no-dev`.
- **MEDIUM** Loads assets from other domains (fonts.googleapis.com, cdn.charts.example). Besides the supply chain risk, WordPress.org guidelines do not allow loading third-party JavaScript or CSS unless it is part of a service.
- **MEDIUM** guzzlehttp/guzzle 7.4.0 is at least one major version behind the latest (8.6.2).
- **MEDIUM** guzzlehttp/psr7 2.1.0 is at least one major version behind the latest (3.6.0).
- **MEDIUM** psr/http-message 1.0.1 is at least one major version behind the latest (2.0).
- **MEDIUM** phpunit/phpunit 9.5.10 is at least one major version behind the latest (13.4.8).
- **MEDIUM** Select2 4.0.3 may have known vulnerabilities (CVE-2016-10744). The name was guessed from the file banner: check it.
- **INFO** Folder lib/acme-parser (2 files) looks like third-party code and was not identified. Review it by hand.
- **INFO** Depends on other plugins (Requires Plugins: woocommerce). You do not ship them, but your product relies on them: keep it in mind when setting the support period.

## Product

| Field | Value |
|---|---|
| Name | Demo Shop Tools |
| Version | 1.2.0 |
| Author | Example Studio |
| License | GPLv2 or later |
| Requires WordPress | 6.6 |
| Requires PHP | 7.4 |
| Required plugins | woocommerce |
| Main file | demo-shop-tools.php |

## PHP packages (Composer) (4)

| Package | Version | License | Where | Confidence | Latest | Status |
|---|---|---|---|---|---|---|
| guzzlehttp/guzzle | 7.4.0 | MIT | `vendor/guzzlehttp/guzzle` | high | 8.6.2 | vulnerable, outdated |
| guzzlehttp/psr7 | 2.1.0 | MIT | `vendor/guzzlehttp/psr7` | high | 3.6.0 | vulnerable, outdated |
| phpunit/phpunit | 9.5.10 | BSD-3-Clause | `vendor/phpunit/phpunit` | high | 13.4.8 | vulnerable, outdated |
| psr/http-message | 1.0.1 | MIT | `vendor/psr/http-message` | high | 2.0 | outdated |

## JavaScript and CSS libraries copied into the code (1)

| Package | Version | License | Where | Confidence | Latest | Status |
|---|---|---|---|---|---|---|
| Select2 | 4.0.3 | - | `assets/js/select2/select2.min.js` | medium | - | vulnerable |

## Candidate external services (3)

Domains found next to an HTTP request, an asset loaded from elsewhere, or a setting named like an API URL. They are not components and do not go into the SBOM, but they are part of due diligence and of the "External services" section the WordPress.org readme requires. Expect false positives.

| Host | Type | Code | Where |
|---|---|---|---|
| api.rates.example | request | own | `includes/class-demo-shop-tools-sync.php:21` |
| cdn.charts.example | remote asset | own | `includes/class-demo-shop-tools-sync.php:28` |
| fonts.googleapis.com | remote asset | own | `assets/css/admin.css:1` |

## Known vulnerabilities (OSV.dev) (22)

| Package | Vulnerability | Severity | Fixed in | Summary |
|---|---|---|---|---|
| guzzlehttp/guzzle 7.4.0 | [CVE-2022-31090 (GHSA-25mq-v84q-4j7r)](https://osv.dev/vulnerability/GHSA-25mq-v84q-4j7r) | HIGH | 6.5.8, 7.4.5 | CURLOPT_HTTPAUTH option not cleared on change of origin |
| guzzlehttp/guzzle 7.4.0 | [CVE-2026-67339 (GHSA-94pj-82f3-465w)](https://osv.dev/vulnerability/GHSA-94pj-82f3-465w) | MODERATE | 7.14.2 | Guzzle: Proxy-Authorization headers can be sent to origin servers |
| guzzlehttp/guzzle 7.4.0 | [CVE-2022-29248 (GHSA-cwmx-hcrq-mhc3)](https://osv.dev/vulnerability/GHSA-cwmx-hcrq-mhc3) | HIGH | 6.5.6, 7.4.3 | Cross-domain cookie leakage in Guzzle |
| guzzlehttp/guzzle 7.4.0 | [CVE-2026-55767 (GHSA-cwxw-98qj-8qjx)](https://osv.dev/vulnerability/GHSA-cwxw-98qj-8qjx) | MODERATE | 7.12.1 | guzzlehttp/guzzle: Dot-Only Cookie Domains Match All Hosts |
| guzzlehttp/guzzle 7.4.0 | [CVE-2026-67353 (GHSA-f283-ghqc-fg79)](https://osv.dev/vulnerability/GHSA-f283-ghqc-fg79) | MODERATE | 7.15.1 | Guzzle: Unbounded response cookies risk denial of service |
| guzzlehttp/guzzle 7.4.0 | [CVE-2022-31042, CVE-2022-31043 (GHSA-f2wf-25xc-69c9)](https://osv.dev/vulnerability/GHSA-f2wf-25xc-69c9) | HIGH | 6.5.7, 7.4.4 | Failure to strip the Cookie header on change in host or HTTP downgrade |
| guzzlehttp/guzzle 7.4.0 | [CVE-2026-69245 (GHSA-f7vp-7xgx-4w4r)](https://osv.dev/vulnerability/GHSA-f7vp-7xgx-4w4r) | MODERATE | 7.15.2, 8.0.1 | Guzzle: Noncanonical cookie domain keeps subdomain scope |
| guzzlehttp/guzzle 7.4.0 | [CVE-2026-59883 (GHSA-g446-98w2-8p5w)](https://osv.dev/vulnerability/GHSA-g446-98w2-8p5w) | MODERATE | 7.12.3 | Guzzle: Cookie Disclosure and Injection via IP-Address Domains |
| guzzlehttp/guzzle 7.4.0 | [CVE-2026-67354 (GHSA-h95v-h523-3mw8)](https://osv.dev/vulnerability/GHSA-h95v-h523-3mw8) | MODERATE | 7.15.1 | Guzzle: URI fragments disclosed in redirect Referer headers |
| guzzlehttp/guzzle 7.4.0 | [CVE-2022-31091 (GHSA-q559-8m2m-g699)](https://osv.dev/vulnerability/GHSA-q559-8m2m-g699) | HIGH | 6.5.8, 7.4.5 | Change in port should be considered a change in origin |
| guzzlehttp/guzzle 7.4.0 | [CVE-2026-69246 (GHSA-v5mv-p594-2x33)](https://osv.dev/vulnerability/GHSA-v5mv-p594-2x33) | HIGH | 7.15.2, 8.0.1 | Guzzle: Noncanonical host can bypass host-based checks |
| guzzlehttp/guzzle 7.4.0 | [CVE-2022-31042, CVE-2022-31043 (GHSA-w248-ffj2-4v5q)](https://osv.dev/vulnerability/GHSA-w248-ffj2-4v5q) | HIGH | 6.5.7, 7.4.4 | Fix failure to strip Authorization header on HTTP downgrade |
| guzzlehttp/guzzle 7.4.0 | [CVE-2026-67355 (GHSA-wm3w-8rrp-j577)](https://osv.dev/vulnerability/GHSA-wm3w-8rrp-j577) | MODERATE | 7.15.1 | Guzzle: Host-only cookie scope is not preserved |
| guzzlehttp/guzzle 7.4.0 | [CVE-2026-55568 (GHSA-wpwq-4j6v-78m3)](https://osv.dev/vulnerability/GHSA-wpwq-4j6v-78m3) | MODERATE | 7.12.1 | guzzlehttp/guzzle: Silent HTTPS-Proxy Downgrade to Cleartext |
| guzzlehttp/psr7 2.1.0 | [CVE-2026-48998 (GHSA-34xg-wgjx-8xph)](https://osv.dev/vulnerability/GHSA-34xg-wgjx-8xph) | MODERATE | 2.10.2 | guzzlehttp/psr7 has Host Confusion via Authority Reinterpretation |
| guzzlehttp/psr7 2.1.0 | [CVE-2026-59882 (GHSA-c2w2-prh8-qm98)](https://osv.dev/vulnerability/GHSA-c2w2-prh8-qm98) | MODERATE | 2.12.3 | guzzlehttp/psr7: Host Confusion via Weak URI Host Validation |
| guzzlehttp/psr7 2.1.0 | [CVE-2026-49214 (GHSA-hq7v-mx3g-29hw)](https://osv.dev/vulnerability/GHSA-hq7v-mx3g-29hw) | MODERATE | 2.10.2 | guzzlehttp/psr7 has CRLF Injection via URI Host Component |
| guzzlehttp/psr7 2.1.0 | [CVE-2022-24775 (GHSA-q7rv-6hp3-vh96)](https://osv.dev/vulnerability/GHSA-q7rv-6hp3-vh96) | MODERATE | 1.8.4, 2.1.1 | Improper Input Validation in guzzlehttp/psr7 |
| guzzlehttp/psr7 2.1.0 | [CVE-2026-55766 (GHSA-vm85-hxw5-5432)](https://osv.dev/vulnerability/GHSA-vm85-hxw5-5432) | MODERATE | 2.12.1 | guzzlehttp/psr7: CRLF Injection in HTTP Start-Line Serialization |
| guzzlehttp/psr7 2.1.0 | [CVE-2023-29197 (GHSA-wxmh-65f7-jcvw)](https://osv.dev/vulnerability/GHSA-wxmh-65f7-jcvw) | MODERATE | 1.9.1, 2.4.5 | Improper header name validation in guzzlehttp/psr7 |
| phpunit/phpunit 9.5.10 | [CVE-2026-24765 (GHSA-vvj3-c3rp-c85p)](https://osv.dev/vulnerability/GHSA-vvj3-c3rp-c85p) | HIGH | 8.5.52, 9.6.33, 10.5.62, 11.5.50, 12.5.8 | PHPUnit Vulnerable to Unsafe Deserialization in PHPT Code Coverage Handling |
| Select2 4.0.3 * | [CVE-2016-10744 (GHSA-rf66-hmqf-q3fc)](https://osv.dev/vulnerability/GHSA-rf66-hmqf-q3fc) | MODERATE | 4.0.6 | Improper Neutralization of Input During Web Page Generation in Select2 |

Rows marked with * come from libraries detected by their banner and looked up on npm by a guessed name. Check that the package really is the same before acting on it.

## What to do with this report

1. Deal with HIGH findings first: update or replace components with known vulnerabilities and check whether the vulnerability is exploitable in your product.
2. For every component, check that it receives security updates (release history) and that it has no registered vulnerabilities. Those are the checks listed in Recital 34 of the Regulation.
3. If you find a vulnerability in a component, tell whoever maintains it (Article 13(6)). If you fix it yourself, share the fix.
4. If a vulnerability in a component you ship is being actively exploited in your product, the Article 14 notification is your duty too.
5. Keep the SBOM of every version you release (for example, in the repository next to the tag). From 11 December 2027 it is part of the technical documentation (Annex I, Part II, point 1, and Annex VII). Publishing it for users is optional (Annex II, point 9).
6. Go through the external services list and document the real ones in the readme.

## Limitations

- Detection by banners and file names is heuristic: it can miss files without a leading comment or with generic names.
- npm dependencies come from package.json. If your build does not ship that file, add the libraries by hand or scan the project folder excluding what you do not distribute.
- Packages prefixed with Mozart or Strauss only have an exact version when composer.json pins it.
- Online checks only cover libraries with a known ecosystem (Packagist and npm). Vulnerabilities in the plugin or theme itself live in WordPress databases (Wordfence, Patchstack, WPScan), not in OSV.dev.
