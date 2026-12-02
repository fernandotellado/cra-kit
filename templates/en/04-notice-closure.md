# User notice: closure and follow-up

**When to use it:** the case is resolved and you know what happened. It isn't mandatory, but it closes the thread of earlier notices, cuts down support questions and leaves a public record of what you changed.

The final report you file on the ENISA platform is not published. This notice is the version for your users, without details that could help an attacker.

## Email to customers and advisory page

**Subject:** [PRODUCT]: closing the security notice of [DATE]

Hi,

We're closing the security notice about [PRODUCT] from [DATE OF FIRST NOTICE]. Here's a summary of what happened and what we've changed.

**What happened.** [Cause, explained for non-developers. Example: the form builder didn't clean the text of field labels, which let someone store code that ran when the form was opened.]

**How many sites were affected.** [What you know, with its uncertainty. Example: we know of N affected sites; we can't tell whether there were more.]

**What we've changed.** [Concrete measures: review of that kind of code across the whole plugin, automated tests, mandatory 2FA on publishing accounts, signed packages…]

**What's left for you to do.** [If anything: "If you haven't updated to [VERSION] yet, do it now" / "If you found an unknown administrator, also change…". If nothing, say so.]

[Optional: Thanks to [RESEARCHER, CUSTOMERS WHO SENT LOGS] for their help.]

The full history is at [ADVISORY PAGE URL].

[SIGNATURE]
[Date]
