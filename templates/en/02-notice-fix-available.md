# User notice: security fix available

**When to use it:** you have released the version that fixes the flaw. If the flaw was being exploited, the notice also has to tell people how to check whether their site was hit before they updated. Updating closes the door; it doesn't remove someone who already got in.

## Before you release

- If you can, ship the fix on its own, without new features mixed in. From 11 December 2027, Annex I, Part II, point 2 asks for security updates to be separate from functionality updates where technically feasible. Until then it still helps people update without worrying.
- Security updates are free of charge for users during the support period (Annex I, Part II, point 8, also from December 2027). If your licensing model stops updates when a licence expires, review it in good time.
- Have the changelog entry and the readme upgrade notice ready (see below).

## Email to customers and advisory page

**Subject:** [PRODUCT] [FIXED VERSION]: security update, install it as soon as you can

Hi,

[PRODUCT] [FIXED VERSION] is out and fixes the security flaw we told you about on [DATE OF FIRST NOTICE]. [If there was no earlier notice: This release fixes a security flaw that affects versions X to Y.]

**What to do.** Update from Dashboard > Updates or from the Plugins screen. [For paid products: If your licence has expired, you can still download the fixed version from [URL].]

**What it fixes.** [Type of flaw and who could exploit it, in one or two sentences.] [Identifier: CVE-XXXX-XXXXX, if assigned.]

**If you can't update right now**, [mitigation].

**Check whether you were hit.** The flaw was being exploited [since DATE / before the fix], so updating isn't enough if someone got in earlier. Look for:

- [Administrator accounts you didn't create.]
- [New or modified files in …]
- [Other concrete indicators.]

If you find any of these, [what to do: change passwords, restore a backup from before DATE, write to us at …].

[Optional: Thanks to [RESEARCHER OR COMPANY] for reporting it.]

More details at [ADVISORY PAGE URL]. If you have questions, reply to this email or write to [SECURITY EMAIL].

[SIGNATURE]
[Date and time]

## Short notice

> [PRODUCT] [FIXED VERSION] fixes a security flaw that was being actively exploited. Update now and check for administrator accounts you don't recognise. Details: [URL]

## Changelog

Start the line with "Security" so it stands out:

```
= 2.4.1 =
* Security: fixed a stored XSS in form field labels that was being actively exploited (CVE-XXXX-XXXXX). Props [researcher].
```

## Readme upgrade notice

WordPress shows the "Upgrade Notice" section next to the update message on the Plugins screen. Keep each entry to about 300 characters:

```
== Upgrade Notice ==

= 2.4.1 =
Security release. Fixes a vulnerability that is being actively exploited. Update now and check Users for administrator accounts you did not create.
```

## Dashboard notice after updating

People who update rarely read the changelog. If the flaw was being exploited, it's worth showing administrators a notice that links to the advisory page. `snippets/aviso-escritorio.php` has an example: dismissible, visible only to users who can update plugins, and only on the Dashboard and Plugins screens.

## Public disclosure

From 11 December 2027, once the update is out you must publicly disclose the fixed vulnerabilities: description, affected products, impact, severity and how to remediate (Annex I, Part II, point 4). The advisory page and the changelog already cover most of it. For the machine-readable version there's a CSAF template in `csaf/`.
