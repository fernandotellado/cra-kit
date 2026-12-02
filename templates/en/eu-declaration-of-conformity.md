# EU declaration of conformity (skeleton)

**Don't sign it yet.** The declaration of conformity and CE marking apply to products placed on the market from 11 December 2027, and you only draw it up after assessing conformity with the essential requirements of Annex I. For most plugins and themes that assessment is done by the manufacturer (internal control, module A: Annex VIII, Part I). Products whose core function matches an Annex III category follow different rules.

This skeleton follows Annex V and helps you see which details you'll need. It doesn't replace the assessment or the technical documentation (Annex VII), which is where the real work is.

## Full declaration (Annex V)

```
EU DECLARATION OF CONFORMITY
No. [unique identifier of the declaration]

1. Product with digital elements: [name], type [WordPress plugin / theme],
   version [X.Y.Z] [and anything that identifies it uniquely: slug, SKU…].

2. Manufacturer: [legal name], [postal address].
   [Or authorised representative: name and address.]

3. This declaration of conformity is issued under the sole responsibility
   of the manufacturer.

4. Object of the declaration: [description allowing traceability: name, version,
   SHA-256 checksum of the distributed package].

5. The object of the declaration described above is in conformity with the
   relevant Union harmonisation legislation: Regulation (EU) 2024/2847
   [and any other applicable legislation].

6. References to the harmonised standards, common specifications or
   cybersecurity certifications used: [list, or "none"].

7. Notified body, where applicable: [name and number], conformity assessment
   procedure performed and certificate issued. [For internal control, module A:
   not applicable.]

8. Additional information: [optional].

Signed for and on behalf of: [legal name]
[Place and date of issue]
[Name, function and signature]
```

The fixed sentences in points 3 and 5 of this skeleton are working wording. Before using them, copy them from Annex V of the [Regulation on EUR-Lex](https://eur-lex.europa.eu/eli/reg/2024/2847/oj/eng).

## Simplified declaration (Annex VI)

Article 13(20) lets you ship a simplified declaration instead of the full one, as long as it includes the exact web address where the full one can be read. The model in Annex VI starts like this:

> Hereby, [name of manufacturer] declares that the product with digital elements type [designation of type of product with digital elements] is in compliance with Regulation (EU) 2024/2847.

It continues with the web address of the full declaration. Copy the exact wording from Annex VI before using it.

For a plugin, the natural place for the simplified declaration is the security information section of the readme and the product page (see `product-security-information.md`, point 6).
