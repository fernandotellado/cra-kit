# Advisory in CSAF format

Article 14(8) asks you to inform users "where appropriate in a structured, machine-readable format". CSAF 2.0 (an OASIS standard) is the format European CERTs use and their tooling understands.

`exa-2026-001.json` is a complete example for a fictional plugin, validated with the BSI validator library (schema, mandatory and optional tests). To use it:

1. Copy the file and rename it after your identifier, in lowercase: `yourbrand-2026-001.json`.
2. Set `document.tracking.id` to that same identifier and `publisher` to your details.
3. Adjust `product_tree`: the affected range goes in a `product_version_range` (`vers:generic/>=2.0.0|<2.4.1`) and the fixed version in a `product_version`.
4. Rewrite the texts (`notes`, `remediations`, `threats`) with what you tell users in the notice.
5. If you already have a CVE, add `"cve": "CVE-YYYY-NNNNN"` inside the vulnerability.
6. Every time you update it, add an entry to `revision_history`, bump `version` and change `current_release_date`.
7. Validate it before publishing, for example in [Secvisogram](https://secvisogram.github.io/), the BSI's editor.

Publish it on your site (for example `https://yoursite.com/security/csaf/2026/yourbrand-2026-001.json`) and link it from the advisory page.
