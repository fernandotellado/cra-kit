# User notice: severe incident

**When to use it:** what failed isn't the plugin code but something that affects its security. The Regulation calls an incident severe when it affects, or can affect, the product's ability to protect data or functions, or when it has led or can lead to malicious code running in the product or on users' systems (Article 14(5)).

Typical WordPress cases:

- Someone gets into your WordPress.org account or your repository and publishes a release with malicious code.
- Your update or licence server hands out a tampered zip.
- Your licence database, with API keys or customer data, is stolen.
- Your build process pulls a compromised dependency into a published release.

The notification deadlines are the same as for a vulnerability (24 and 72 hours), but the final report is due one month after the 72-hour notification. Informing users falls under the same Article 14(8).

## Before you send it

- Say what you know and what you don't know yet. "We are investigating whether…" beats a claim you'll have to correct later.
- Give exact dates and versions: "downloads between 3 December 10:00 UTC and 4 December 18:30 UTC".
- If personal data is involved, the GDPR applies on top: notify your data protection authority within 72 hours (Article 33) and tell the people affected when the risk to them is high (Article 34). These are separate from the Cyber Resilience Act duties.

## Email to customers and advisory page

**Subject:** Security incident at [PRODUCT / SERVICE]: what happened and what you need to do

Hi,

We're writing about a security incident that may affect your site.

**What happened.** [The facts, plainly. Example: On 3 December at 10:00 UTC someone used our account to publish version 3.2.0 of [PRODUCT], which contained malicious code. We pulled it at 18:30 UTC the next day and released 3.2.1, which is clean.]

**Who is affected.** [Who needs to act: sites that updated to 3.2.0 / anyone who downloaded the plugin between X and Y / customers with an active licence on DATE.] [How to check: look at the installed version under Plugins…]

**What you need to do.**

1. [Install the clean version: update to 3.2.1, or delete the plugin and reinstall it from …]
2. [Check for what the malicious code may have left: users, files, scheduled tasks…]
3. [Change anything that may have been exposed: passwords, API keys, the licence key.]

**What we know and what we don't.** [Confirmed facts.] We are still investigating [open questions]. [If personal data was affected, say so clearly and say which data.]

**What we have done.** [Actions taken: pulled the release, closed the access, rotated credentials, enforced 2FA, reviewed the release process.] [Optional: We have reported the incident to the competent authorities.]

We'll update this notice at [URL] as we learn more. Questions: [SECURITY EMAIL].

[SIGNATURE]
[Date and time of this version of the notice, with time zone]

## Short notice

> Security incident: [which version or which downloads] of [PRODUCT] [contained malicious code / may be affected]. Update to [CLEAN VERSION] and follow the steps at [URL]
