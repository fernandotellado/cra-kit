# Report to the maintainer of a component you ship

**When to use it:** while reviewing your plugin's dependencies (for example with the CRA Kit plugin) you find a vulnerability in a third-party library, paid or open source.

Article 13(6) requires the manufacturer to report it to whoever makes or maintains the component and, if you fixed it yourself, to share the code or documentation of the fix.

Two things to keep in mind:

- If the component's vulnerability is being actively exploited in your product, the Article 14 notification is your duty too, even though the code isn't yours.
- If it exists but can't be exploited in your product (you don't use that feature, for example), there's no duty to notify through the platform, but you still have to tell the maintainer.

## Where to report

In order of preference:

1. The channel the project itself names: `SECURITY.md`, GitHub's Security tab (private vulnerability reporting) or its `security.txt`.
2. The maintainer's security or contact email.
3. If they don't answer within a reasonable time, a CNA or a national CERT that can coordinate the case.

Never in a public issue while there's no fix.

## Message

**Subject:** Security report: [TYPE OF FLAW] in [COMPONENT] [VERSION]

Hi,

We maintain [PRODUCT], which ships [COMPONENT] [VERSION]. While reviewing it we found a security flaw that we believe affects you.

- **Component and versions:** [COMPONENT], tested on [VERSION]. [If you know: also earlier versions since X.]
- **Type of flaw:** [for example, XSS in option …, deserialisation of untrusted data in …]
- **Impact:** [what an attacker can achieve and what they need]
- **How to reproduce:** [steps or a minimal proof of concept]
- **Is it being exploited?** [Yes, with this evidence / We are not aware of it]
- **Proposed fix:** [patch attached, private link to a diff, or "we don't have a fix"]

We'd like to coordinate disclosure: [proposal, for example, publish details once a fixed version is out or after 90 days at the latest]. If you'd rather use a different timeline, let's talk.

In [PRODUCT] we will [our own mitigation in the meantime: update as soon as you release / apply the patch to our copy / disable the feature].

Thanks.

[SIGNATURE]
[Contact email and, if you use one, PGP key]
