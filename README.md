# CRA Kit

A free plugin and templates for WordPress plugin and theme developers who sell in the European Union and have to deal with the Cyber Resilience Act (Regulation (EU) 2024/2847). No compliance subscription, no account.

[Versión en español](LEEME.md)

> This is not legal advice. First check whether the Regulation applies to you, and in what role, with the [Commission guidance (C/2026/6013)](https://eur-lex.europa.eu/eli/C/2026/6013). Most free plugins published by individuals are out of scope, and companies that publish free, non-monetised plugins are open-source software stewards with much lighter duties.

## What's inside

| What | What it's for | CRA reference | Applies from |
|---|---|---|---|
| `cra-kit/` (plugin) | SBOM (CycloneDX 1.6 and SPDX 2.3) and due diligence report for a plugin or theme, plus the Article 14 deadlines calculator | Art. 13(5) and (6), Art. 14, Annex I Part II(1) | Due diligence and deadlines: now. SBOM: 11-12-2027 |
| `templates/en/01` to `04` | User notices: exploited with no fix yet, fix available, severe incident, closure | Art. 14(8) | 11-09-2026 |
| `templates/en/05` | Report to the maintainer of a component you ship | Art. 13(6) | Now |
| `templates/en/csaf/` | Machine-readable advisory (CSAF 2.0) | Art. 14(8), Annex I Part II(4) | 11-09-2026 |
| `templates/en/srp-notification-worksheet.md` | Every field of the ENISA reporting platform, with limits and when each one is required | Art. 14 and 16 | 11-09-2026 |
| `templates/en/case-log.md` | Case log: awareness time, decisions, deadlines, notices sent | Art. 14 | 11-09-2026 |
| `templates/en/vulnerability-disclosure-policy.md` | Disclosure policy and `security.txt` | Annex I Part II(5) and (6), Art. 13(17) | 11-12-2027 |
| `templates/en/product-security-information.md` | Annex II information for the readme and product page, support period | Art. 13(8), (18) and (19), Annex II | 11-12-2027 |
| `templates/en/eu-declaration-of-conformity.md` | Skeleton of the full and simplified declarations | Annex V and VI | 11-12-2027 |
| `templates/en/checklist.md` | What to do now, every release and before December 2027 | - | - |
| `snippets/aviso-escritorio.php` | Snippet for your own plugin: dismissible dashboard notice after a security release | Art. 14(8) | 11-09-2026 |
| `examples/github-actions/` | Workflows to build the SBOM on every release and check components on every pull request | - | - |

Spanish versions of every template are in `plantillas/es/`.

## The plugin

Download `cra-kit.zip` from the [latest release](https://github.com/fernandotellado/cra-kit/releases), upload it in Plugins > Add New Plugin and open **Tools > CRA Kit**. It needs WordPress 6.2 and PHP 7.4 or later.

Install it on your development or staging site, not on your customers' sites. It reads the files of the plugin or theme you pick, or of the zip you upload, and does not audit the site it runs on: a website is not a product under the Regulation (paragraph 21 of the guidance), and the plugins installed on it are other people's products.

### Component list (SBOM)

Pick an installed plugin or theme, or upload the zip you distribute (better, if your build leaves out development files), and choose the outputs: CycloneDX, SPDX and the due diligence report in Spanish or English. The report is shown on screen and every file can be downloaded. Results are kept for one hour for the user who generated them; uploaded zips are extracted to a temporary folder and deleted after the scan.

What it detects:

- Composer packages actually shipped (`vendor/composer/installed.json`), with licence, version and dependency graph. It flags development packages that slipped into the build and packages installed from a branch instead of a tagged release.
- Packages prefixed with Mozart or Strauss. Composer no longer lists them, so most SBOM tools miss them. It also flags folders in the prefixed directory that match no declared package (usually transitive dependencies).
- Packages sitting in a `vendor` folder without Composer metadata.
- Runtime npm dependencies from `package.json` and `package-lock.json`.
- JavaScript and CSS libraries copied into the code, from their banner (`/*! Select2 4.0.13 */`) or their file name, and the same library shipped in two versions.
- Bundled plugins (anything with its own `Plugin Name` header by another author) and the Freemius SDK.
- Folders that look like third-party code and weren't identified.
- Candidate external services: domains next to an HTTP request, assets loaded from other domains (scripts, styles, Google Fonts in CSS) and settings or constants named like an API URL. Useful for the "External services" section that the WordPress.org readme requires.

The **online check** is off by default. When you tick it, the plugin sends package names and versions, and nothing else, to OSV.dev (known vulnerabilities), Packagist and the npm registry (latest version, abandoned or deprecated packages). Libraries detected by their banner are looked up on npm by a guessed name and marked as such. Stylesheets alone are not looked up, because npm advisories describe JavaScript flaws.

`examples/demo-shop-tools/` is a fake plugin with known problems, and `examples/output/` holds what CRA Kit produces for it.

### Reporting deadlines

Enter when you became aware of an actively exploited vulnerability or a severe incident and you get the early warning (24 h), notification (72 h) and final report deadlines, in UTC and in your time zone. For a vulnerability, the final report is due 14 days after the fix or mitigation is available. For a severe incident, one month after the 72-hour notification.

### From the command line

The same plugin file runs without WordPress, for continuous integration:

```
php cra-kit/cra-kit.php sbom my-plugin/ --format=cyclonedx,spdx,md --online --lang=en
php cra-kit/cra-kit.php sbom my-plugin-1.4.0.zip --fail-on=high
php cra-kit/cra-kit.php deadlines "2026-12-05 14:30" --tz=Europe/Berlin --lang=en
php cra-kit/cra-kit.php --help
```

The workflows in `examples/github-actions/` use it to attach the SBOM to every release and to fail a pull request when a shipped component has known vulnerabilities. That run never touches WordPress: the command line entry point only works from the PHP CLI, and the file exits when it is requested through the web.

### Standards and validation

The CycloneDX and SPDX output is validated against the official schemas (`cyclonedx-python-lib` and `spdx-tools`) on every push, and the CSAF examples with the BSI validator library (schema, mandatory and optional tests). If you already use [cyclonedx-php-composer](https://github.com/CycloneDX/cyclonedx-php-composer), [cyclonedx-npm](https://github.com/CycloneDX/cyclonedx-node-npm) or [Syft](https://github.com/anchore/syft), keep using them. Just check that the SBOM describes the package you ship and not your development environment: Composer's plugin, for example, includes development dependencies unless you tell it to leave them out. CRA Kit adds what is specific to WordPress (prefixed packages, copied libraries, bundled plugins, external services) and the due diligence report.

## What the CRA plugins offer, and where to find it here

Several plugins in the WordPress.org directory sell or give away "CRA compliance". This is what they usually offer and the alternative in this kit:

| What they offer | Here |
|---|---|
| SBOM in CycloneDX or SPDX | The plugin, both formats, validated against the official schemas |
| Vulnerability monitoring of dependencies | The plugin's online check and the `sbom-check.yml` workflow, weekly and on every pull request |
| Disclosure policy page, reporting form and `security.txt` | Policy template and `security.txt`. You don't need a form: an address someone reads is enough |
| PDF compliance reports | The Markdown report. Any editor exports it to PDF |
| Document generator and declaration of conformity | Templates for notices, policy, Annex II information and declaration |
| Incident log and deadline tracking | `case-log.md` and the plugin's deadlines calculator |
| Tamper-evident history of SBOMs | Commit the SBOM of each release next to its tag, or attach it to the release with `sbom-release.yml`. Git already gives you the history |
| Compliance score | Deliberately left out. A score doesn't tell you whether you comply |
| Scanning the plugins installed on your site | Left out too. A website is not a product under the Regulation and the plugins you install are other people's products |

## Not legal advice

The templates and the plugin help you meet obligations you've already identified. They don't decide for you whether the Regulation applies, which role you play or how to handle the grey areas. Where it matters, talk to a lawyer.

## License

Plugin, snippet, tests and examples: GPL-2.0-or-later, see [LICENSE](LICENSE).

Templates (`templates/` and `plantillas/`): CC0 1.0, see [LICENSE-templates](LICENSE-templates). Copy them, change them, put your name on them. No attribution needed.

## Support

Need help or have suggestions?

- [Official website](https://servicios.ayudawp.com)
- [Issues on GitHub](https://github.com/fernandotellado/cra-kit/issues)
- [YouTube channel](https://www.youtube.com/AyudaWordPressES)
- [Documentation and tutorials](https://ayudawp.com)

Love the kit? Please give the repository a star and help spread the word!

## About AyudaWP.com

We are specialists in WordPress security, SEO, AI and performance optimization plugins. We create tools that solve real problems for WordPress site owners while maintaining the highest coding standards and accessibility requirements.
