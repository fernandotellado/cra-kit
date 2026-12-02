=== CRA Kit ===
Contributors: fernandot
Tags: cyber resilience act, sbom, security, cyclonedx, spdx
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Component list (SBOM), due diligence report and Cyber Resilience Act deadlines for the plugins and themes you sell.

== Description ==

CRA Kit is for developers who sell WordPress plugins or themes in the European Union and have to meet the Cyber Resilience Act (Regulation (EU) 2024/2847). It adds one screen, Tools > CRA Kit, with two tools.

**Component list (SBOM).** Pick an installed plugin or theme, or upload the zip you distribute, and get:

* A CycloneDX 1.6 and an SPDX 2.3 SBOM, both validated against the official schemas.
* A due diligence report in Spanish or English, on screen and as a Markdown download.

It finds what generic SBOM tools miss in WordPress code: Composer packages actually shipped (and development packages that slipped into the build), packages prefixed with Mozart or Strauss, JavaScript and CSS libraries copied into the code, bundled plugins and SDKs, folders that look like third-party code, and candidate external services for the readme.

With the online check it also looks up known vulnerabilities (OSV.dev), latest versions and abandoned packages (Packagist and npm).

**Reporting deadlines.** Enter when you became aware of an actively exploited vulnerability or a severe incident and get the 24 h, 72 h and final report deadlines of Article 14, in UTC and in your time zone.

Use it on your development site. It reads the files of the plugin or theme you pick; it does not audit the site it runs on, because a website is not a product under the Regulation.

The same file runs from the command line for continuous integration, without WordPress:

`php cra-kit.php sbom path/to/plugin --format=cyclonedx,spdx,md --online`
`php cra-kit.php deadlines "2026-12-05 14:30" --tz=Europe/Madrid`

Templates for user notices, the disclosure policy, the ENISA reporting form and more are in the GitHub repository, in Spanish and English.

This plugin is not legal advice.

== External services ==

Only when you tick "Online check" before generating a report, the plugin sends the names and versions of the packages it found, and nothing else, to:

* OSV.dev, to look up known vulnerabilities: https://osv.dev/ (run by Google, privacy policy: https://policies.google.com/privacy)
* Packagist, to read the latest version and whether a PHP package is abandoned: https://packagist.org/about
* The npm registry, to read the latest version and whether a JavaScript package is deprecated: https://www.npmjs.com/ (privacy policy: https://docs.npmjs.com/policies/privacy)

Nothing about your site is sent, and nothing is sent unless you tick the box.

== Installation ==

1. Download cra-kit.zip from the latest release on GitHub.
2. Go to Plugins > Add New Plugin > Upload Plugin and upload it.
3. Activate it and open Tools > CRA Kit.

== Frequently Asked Questions ==

= Should I install it on my customers' sites? =

No. Install it on your development or staging site, where the plugin or theme you sell is installed, or upload the release zip.

= Who can use it? =

Administrators who can activate plugins. On a multisite network, only network administrators, because the plugin and theme folders are shared by every site.

= Where are the results stored? =

In a transient for the user who generated them, for one hour. Nothing is written to the uploads folder. Uploaded zip files are extracted to a temporary folder and deleted after the scan.

== Changelog ==

= 1.0.0 =
* Initial release.

== Support ==

Need help or have suggestions?

* [Official website](https://servicios.ayudawp.com)
* [Issues on GitHub](https://github.com/fernandotellado/cra-kit/issues)
* [YouTube channel](https://www.youtube.com/AyudaWordPressES)
* [Documentation and tutorials](https://ayudawp.com)

Love the plugin? Please give the repository a star and help spread the word!

== About AyudaWP.com ==

We are specialists in WordPress security, SEO, AI and performance optimization plugins. We create tools that solve real problems for WordPress site owners while maintaining the highest coding standards and accessibility requirements.
