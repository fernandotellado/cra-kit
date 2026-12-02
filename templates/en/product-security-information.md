# Product security information (Annex II)

From 11 December 2027, every product must come with the Annex II information, on paper or electronically, in language that's easy to understand, and it must stay available for at least 10 years or the support period, whichever is longer (Article 13(18)).

For a plugin or theme, the practical approach is a section on the product page and another in the readme that links to it. The table shows where each item comes from and the template below puts them together.

| Annex II point | What it asks for | For a plugin or theme |
|---|---|---|
| 1 | Manufacturer name or trademark, postal address, email and website | Details of the company or sole trader who sells it |
| 2 | Single point of contact for vulnerabilities and where the disclosure policy is | Security email and policy URL |
| 3 | Product name, type and information that identifies it | Name, slug, version |
| 4 | Intended purpose, security environment, essential functions and security properties | What it does, supported WordPress and PHP versions, what data it handles |
| 5 | Circumstances of use that may lead to significant risks | Setups you advise against: open registration, over-privileged roles, sites without HTTPS… |
| 6 | Web address of the EU declaration of conformity, where applicable | Declaration URL |
| 7 | Type of technical security support and end date of the support period | See below |
| 8 | Instructions for secure installation and use, effect of changes, installing updates, secure removal including user data, how to turn off automatic security updates, information for integrators | You can link to your documentation |
| 9 | Where the SBOM is, if you choose to make it available to users | Optional: URL of each release's SBOM |

## Template

```markdown
## Security information

**Manufacturer:** [Legal name], [postal address], [email], [website].

**Security contact:** [security@company.com]. Vulnerability disclosure policy: [URL].

**Product:** [Name] ([slug]), version [X.Y.Z].

**Intended use:** [What it does in one or two sentences.] Works with WordPress [minimum version] or later and PHP [minimum version] or later. [What data it handles: for example, it stores form submissions in your site's database and doesn't send them to any external service.]

**Uses we advise against:** [Example: giving access to the form builder to users you don't trust; running it on sites without HTTPS.]

**EU declaration of conformity:** [URL]

**Security support:** we release free security updates for this version until [month and year]. [What it covers: security fixes for the latest release; users can update at no cost.]

**Security instructions:**
- Secure installation and setup: [URL or steps].
- Updates: install them from Dashboard > Updates. [If you turn them on by default: automatic updates are enabled; to turn them off, click "Disable auto-updates" on the Plugins screen.]
- Uninstalling: deleting the plugin from the Plugins screen removes [options, tables, files]. [If it keeps data, say so and explain how to remove it.]
- [If relevant: information for anyone integrating the product into another one.]

**Software bill of materials (SBOM):** [Optional: URL]
```

## The support period

What the Regulation says (Article 13(8) and (19)):

- At least five years, unless the product is expected to be in use for less. If it's expected to be used for longer, the period should be longer.
- The end date, with at least month and year, must be clearly shown at the time of purchase.
- What you took into account to set it goes into the technical documentation.
- Where technically feasible, users should be told when support ends.

During that period security updates are free of charge (Annex I, Part II, point 8), and Article 13(10) allows supporting only the latest version as long as users of earlier ones can update at no cost.

A case that hits paid plugins with yearly licences: in their CRA FAQ (updated 4 September 2026), the Commission services explain that free and open-source software monetised only through a support subscription can stay in use after the user stops paying, and that in that case the support period equals the length of the active subscription. A GPL plugin sold with a yearly update licence looks a lot like that example, but it isn't exactly that example. If that's your model, decide with your lawyer how you apply it and put it in writing.

Text for the purchase page:

> Security support: free security updates until [month and year].

If you tie it to the licence, the date you show has to be the one you'll actually honour for whoever buys that day.
