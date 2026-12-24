# Changelog

## 0.7.4

Admin: the numbers over the dashboard charts are 12px, up from 10px, the design system minimum.

## 0.7.3

The signup email field is 16px, up from 15px, so iPhones no longer zoom in when you tap it.

## 0.7.2

A Brevo outage no longer slows the site. Reads from Brevo (the reader count, a member's subscribe status, dashboard numbers) give up after 5 seconds instead of 20, and after one fails they skip Brevo for 5 minutes. The sidebar keeps showing the last reader count it got, for up to a week. Writes (subscribe, unsubscribe, campaigns) keep the 20 second limit and always try. On Dec 23, 2026 Brevo's API hung for about two hours and every uncached page waited 20 seconds on the count.

## 0.7.1

Links to riviantrackr.com in the emailed issue carry campaign tags (`utm_source=newsletter`, `utm_medium=email`, `utm_campaign=riviantrackr-weekly`), so Google Analytics can count those visits as Email. Brevo's own `utmCampaign` setting never added any. The web version of an issue has no tags, and the dashboard's top links leave them out. AIOSEO's "Optimize UTM parameters" has to be off, since it moves the tags behind a `#`.

## 0.7.0

Google Analytics gets a `newsletter_signup` event each time someone subscribes: a confirmed signup form, an invite link, the account switch, the join form box or the welcome prompt. Unconfirmed form requests don't count. The event's `method` says which of those it was (`page`, `sidebar`, `box`, `invite`, `account`, `signup`, `welcome`). It goes through Site Kit's `gtag`, from a one-day cookie that a footer script reads and clears, so it works on cached pages and after the join form's wp-login.php steps.

## 0.6.4

The sidebar card leads with the newsletter's name and one line under it, like the other sidebar cards, instead of a small label over a "Your Friday Rivian roundup" headline. Every signup button reads "Sign up", and the confirmations say "You're subscribed" instead of "You're in".

## 0.6.3

The sidebar card's "Read the latest issue" and "Manage your subscription" links sit 10px apart again. 0.6.2's larger tap area spread them about 30px apart because the card's own margin reset won over the links' negative margin.

## 0.6.2

The invitation email's footnote points to the Notifications tab on the account page, where the newsletter switch lives since 0.6.1. The admin mono stack starts with `ui-monospace` so it doesn't fall back to Courier on iPhone. The sidebar card's "Read the latest issue" and "Manage your subscription" links get a 40px tap area without moving anything.

## 0.6.1

The newsletter is a switch on the account page's Notifications tab, with members' other emails, instead of a tab of its own. Needs RivianTrackr Passkeys 1.16.0; with an older version the Newsletter tab stays. The sidebar card's "Manage your subscription" link opens the Notifications tab.

## 0.6.0

Each issue can end with a "From the requests board" section, before the button: requests newly Planned during the issue's window, then up to four new requests by votes, and a "Vote on the board" link. The list comes from the `riviantrackr_newsletter_requests` filter (`null, $start, $end` in, `['items' => [['title','url','short']], 'url']` out), which RivianTrackr Requests 1.2.0 answers. No section when nothing answers or nothing happened that week.

## 0.5.1

The note under the join form's newsletter box is shorter ("Every Friday morning. Unsubscribe any time.") so it fits on one line.

## 0.5.0

Newsletter at account signup. Needs RivianTrackr Passkeys 1.15.0.

- The join form has a "Send me RivianTrackr Weekly" box, never ticked by default. Ticking it subscribes the new member when they click the link in their signup email, so that click is the confirmation. Logged as source `signup`.
- New members who left it unticked see a one-tap Subscribe under the passkey setup card, the first screen after confirming. It shows once, and not to anyone already on the list. Logged as source `welcome`.
- The dashboard's sources list shows both.

## 0.4.2

Plainer top of the issue, in the email and the web version. Readers said the old one looked AI-made.

- No gold stripe and no boxed card: the issue sits on one plain page.
- The masthead date is regular text, not monospace.
- The intro signature is plain weight.
- No "Top story" label; the lead story follows a thin rule after the intro.
- "Read the story" and "See what’s new" are ink links with the site's 2px gold underline, no arrow.

## 0.4.1

The subscriber count endpoint (`/wp-json/riviantrackr-newsletter/v1/count`) lets Cloudflare cache it for 5 minutes (`s-maxage=300`) instead of `no-store`. It was reaching the server about 7,850 times a day for one site-wide number. Browsers still fetch it fresh, so a new signup shows within 5 minutes. Takes effect once the path is in the Cloudflare cache rule.

## 0.4.0

Newsletter dashboard rework.

- Next issue card: send date, whether the draft is waiting, scheduled or still to be built, and how many stories are in so far.
- Top stats: subscribers with today's change, joined and left in the last 7 days, and last issue opens and clicks.
- Opens leave out Apple Mail preloads (Brevo `trackableViews`), which count every Apple Mail reader as an open. The raw number shows next to it.
- Signups by day chart for the last 30 days.
- Last issue card with delivered, opened, clicked, unsubscribed, bounced or spam.
- Most clicked links show the story title.
- Where readers came from, since launch: newsletter page, sidebar, signup box elsewhere, member invite, account page, and how many confirmation links are waiting. Form placement and confirmation requests are logged from this version on. Unconfirmed requests are deleted after 30 days.
- Admin screens move from the blue admin palette to paper and ink: gold fills, brass links, warm lines, sentence case labels.

## 0.3.4

The live subscriber count ("Join 376 readers.") also shows in the signup form's fine print on the newsletter page and anywhere else the signup box is used.

## 0.3.3

Sidebar card shows the subscriber count ("Join 376 readers.") once the list has 50 or more. It's live: the card asks a public `GET /count` endpoint on every page load (Brevo list size, cached a minute on the server, `no-store` for browsers and Cloudflare), and the cache clears whenever someone subscribes or unsubscribes on the site.

## 0.3.2

Social icons in the email footer (YouTube, X, Instagram, Threads, Bluesky, Facebook, LinkedIn), in the site footer's order. Gray PNGs that read in light and dark. Filter `riviantrackr_newsletter_socials` to change them.

## 0.3.1

Fixed admin styles: a cut-off rule in admin.css stopped the dashboard table and the WordPress dashboard widget from being styled.

Brevo no longer adds its default "If you are not able to see this mail, click here" header or default footer around the email.

Dashboard: new signups and unsubscribes over 30 days, average opens and clicks over the last 4 issues, invites accepted, bounces per issue, the most clicked links in the last issue, and where signups came from.

## 0.3.0

New email layout: logo in the masthead, intro signed by Jose, a Top story block with the photo and a read link, software updates in a raised callout, and the rest as compact rows with thumbnails. One-off emails (confirm, invite, draft ready) carry the logo too.

## 0.2.4

A summary whose first sentence runs past the limit keeps that whole sentence (up to 1.6 times the limit) instead of being cut mid-sentence.

## 0.2.3

- Claude picks the lead story and it moves to the top with the big image, so subject, intro and image agree.
- The email header shows the send date, not the day the draft was built.
- Story summaries end on a full sentence when they can.

## 0.2.2

Claude writes in Jose's voice: new default guidelines (full specific opener, medium sentences, specifics, a quick take), each story's opening paragraphs as context, and the openings of the three latest articles as voice samples.

## 0.2.1

Deleting a draft frees its week, so "Build a draft now" works again right away. The draft window now follows the newest existing issue instead of a stored option.

Claude's default guidelines: lead with the biggest news, not the newest story, and keep preview text to 80 characters or fewer.

## 0.2.0

- Newsletter → Dashboard: subscribers, net signups, opens and clicks per issue from Brevo. A small widget on the WordPress dashboard.
- Claude writes the subject line, preview text and intro, automatically on the Thursday draft and on demand with "Write with Claude". Guidelines are editable and it learns from your last three sent intros.
- Settings and dashboard screens use the shared RivianTrackr admin design.
- The Thursday email button now reads "Review and approve".

## 0.1.4

Sidebar card: subscribed members see "You’re subscribed" with a link to manage it on their account page, in place of no card.

## 0.1.3

`[riviantrackr_newsletter layout="sidebar"]`: a compact card that matches the sidebar guide cards. Hidden for members who already subscribe (status cached 12 hours).

## 0.1.2

Privacy line under the signup button, a "Read the latest issue" link on the newsletter page once an issue has gone out, and web versions of sent issues at /newsletter/issue/<date>/ (noindex).

## 0.1.1

`[riviantrackr_newsletter layout="page"]`: a centered card for the newsletter page that matches the sign-in and register pages.

## 0.1.0

First version: weekly draft, issue editor with preview, test, schedule and send through Brevo, light and dark email template, double opt-in signup form, account page Newsletter tab, one-time member invite, consent log.
