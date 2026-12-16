=== LeadShield.ai – AI Anti-Spam & Fake Lead Blocker for WordPress Forms (No CAPTCHA) ===
Contributors: leadshieldai
Tags: anti-spam, spam protection, contact form spam, fake leads, form spam
Requires at least: 5.6
Tested up to: 7.2
Requires PHP: 7.2
Stable tag: 1.0.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Stops spam, bots and fake leads on Contact Form 7, WPForms, Gravity Forms, Elementor and more, with a reason for every verdict. No CAPTCHA.

== Description ==

Your contact form is filling up with junk: throwaway addresses, gibberish names, bot submissions, sales pitches from real mailboxes and, more and more, enquiries written by AI that read like a real person. Your sales time goes on chasing ghosts, and if you run Google or Meta ads, every junk conversion teaches the algorithm to find you more of the same.

LeadShield checks every submission as it's sent, stops the fakes before they land, and tells you why each one was stopped.

**No CAPTCHA.** Real visitors never see a puzzle or tick a box. The checks run on the submission itself.

= Forms it protects =

One setting, nothing to set up per form:

* **Contact Form 7**
* **WPForms**
* **Gravity Forms**
* **Elementor Forms** (Elementor Pro)
* **Ninja Forms**
* **Formidable Forms**
* **WooCommerce** registration and contact forms (you can leave checkout out with one setting)
* **Any other form on the page**, including forms a page builder or theme adds after the page loads

Contact, quote, booking-request, lead and sign-up forms are all covered. WordPress comments are not: LeadShield is built for forms that bring in leads.

= What it checks =

* **Email**: syntax, a live mail-server (MX) lookup, a throwaway-domain list refreshed weekly, and typo rescue (someone typing `gmial.com` is offered `gmail.com` instead of being lost)
* **Behaviour**: a hidden trap field, how fast the form was completed, and whether a person actually typed, moved a mouse or touched the screen (mobile taps and browser autofill count as human)
* **IP reputation**: known abusive addresses, from live threat data
* **Phone**: whether the number can exist and is valid for its country, when there's a phone field
* **Device fingerprinting** *(Pro and Agency, and your first 14 days)*: the same device submitting over and over. Hashed in the visitor's browser; no third-party tracking scripts are loaded
* **AI message analysis** *(Pro and Agency, your first 14 days, and 10 messages a month on Free)*: reads the whole enquiry in context to catch sales pitches sent from valid addresses, machine-written spam and made-up identities

Every submission gets a 0 to 100 risk score and a plain-English reason, so you always know *why* something was stopped.

= Try it before it blocks anything =

Turn on **Observe mode** in your LeadShield dashboard: every submission is checked and nothing is blocked, and a report every seven days shows what would have been stopped. Turn on blocking when you trust it.

= Bots that skip the page are caught too =

Many spam bots never load the page: they post straight to the form's address, so no browser check sees them. LeadShield also checks Contact Form 7, WPForms, Gravity Forms, Elementor Pro, Ninja Forms, Formidable Forms and WooCommerce registration submissions on your server. A submission the browser check already passed carries a signed pass, so it's accepted without being checked or counted twice. You can switch the server check off in Settings → LeadShield.

= When an AI agent fills in your form =

People now ask AI agents to fill in forms for them. LeadShield checks for ChatGPT, Claude, Gemini and Muse. When one proves who it is, by a signature that matches a key its company publishes or an address its company publishes, the lead in your dashboard carries its name, and its automated browser isn't held against it. The message, the email and the phone are still checked, and a bot that only borrows a name isn't believed. Not every visit carries that proof: a lead without it is checked like any other. On Pro and Agency you can hold leads from proven agents for a look first, or keep them out.

= Who to answer first =

Your LeadShield dashboard opens with the real leads who asked for a quote, a booking or a call and haven't had an answer yet, each with buttons to call, text or email. It's on every plan.

= Is your form protected now? =

Before you install anything, scan your contact page with the free [Form Check](https://leadshield.ai/tools/form-check). It reads the page and shows which form plugin it uses and which spam protection can be seen from outside (reCAPTCHA, hCaptcha, Turnstile, a hidden trap field, Akismet, CleanTalk). It never submits your form.

= Leads that never touch WordPress =

The same LeadShield account checks leads from your CRM, Zapier, Make, Facebook lead ads or any form tool, through a private lead-intake address, and there's a one-click app on the GoHighLevel Marketplace. You can also upload a CSV of leads you already have and get a verdict on every row.

= Exit Rescue (optional) =

When a visitor has typed into a form and goes to leave without sending it, one short note can remind them it hasn't been sent and take them back to it. Off by default: switch it on in Settings → LeadShield. It shows at most once per page, never stops anyone leaving, and runs only in the visitor's browser, so nothing they type is sent or stored unless they submit the form.

= Fail-open by design =

If LeadShield is ever slow or unreachable, your forms submit normally. An outage on our side can never cost you a real lead.

= Pricing =

* **Free**: 100 checks a month, with AI analysis of 10 messages a month, free for as long as you like, no card
* **Pro** $99 a month: 10,000 checks, plus AI message analysis, device fingerprinting, webhooks, CSV export and Google Ads / Meta exclusion exports
* **Agency** $249 a month: unlimited checks, one account for all your clients' sites, client reports with your name and logo, tunable risk thresholds and configurable data retention

Every account starts with 14 days of Pro, with no card, and then stays on the Free plan unless you upgrade. Comparisons with other anti-spam plugins, with dated sources: [leadshield.ai/compare](https://leadshield.ai/compare).

= Privacy =

The plugin sets no cookies and no browser storage on your visitors, and loads no third-party tracking. Exit Rescue, if you switch it on, runs entirely in the visitor's browser and sends nothing. Screened lead data is deleted automatically after 90 days by default (configurable, down to zero, on the Agency plan). Exactly what is sent, and when, is listed under External services below.

== Installation ==

1. Install and activate the plugin.
2. Create a free account at [leadshield.ai/signup](https://leadshield.ai/signup): no credit card required.
3. Copy your API key from your LeadShield dashboard (the "API key" card).
4. In WordPress, go to **Settings → LeadShield**, paste the key, and save.
5. Test it: submit one of your own forms using `test@mailinator.com`. It should be blocked, and appear in your dashboard within seconds with the reason shown. (In Observe mode it goes through and is flagged instead.)

== External services ==

This plugin connects your forms to the LeadShield.ai service, which screens each submission for fake, bot and spam leads. It does nothing until you save a LeadShield API key in Settings → LeadShield.

Once a key is saved:

* Front-end pages load the LeadShield script from https://leadshield.ai/js/shield.js. As with any externally hosted script, the visitor's browser connects to leadshield.ai to fetch it, so the service receives the visitor's IP address and browser user agent.
* When a page loads, the script asks https://leadshield.ai/api/shield-config whether the visitor is an AI agent (ChatGPT, Claude, Gemini or Muse) that gives or proves its name. The request carries your site key and, like any request from a page, your site's address and the visitor's IP address and browser user agent. For a person the answer is no, and nothing more is sent. Only for such an AI agent does the script also send the page's address (without anything after the "?"), the page of your site it came from, and whether the page has a lead form and the agent began filling it in, to https://leadshield.ai/api/agent-visit, so you can see which AI agents visit your site.
* When a visitor submits a protected form, the script sends the form's email, name, company, phone and message fields, the form's other answers (so the site owner can review a flagged submission in full; never passwords, hidden or file fields, or anything labelled as a card, bank, ID or security detail), the page address, the address of the page the visitor came from, the page's language, how long the form took to fill in, whether keys, mouse or touch were used, a one-way device hash, any ad-click IDs and campaign tags in the page address (such as gclid, fbclid or utm_source) and the form's id or name attribute to https://leadshield.ai/api/validate, which replies with a verdict. The visitor's IP address and user agent are part of that request.
* Nothing is sent from a form until it is submitted.
* Server check (on by default, Settings → LeadShield): when a submission to a supported form plugin arrives without the browser check's pass, which is what bots posting straight to the form look like, this site's server sends the same email, name, company, phone and message fields, the visitor's IP address and user agent, the page address and whether the browser check ran to https://leadshield.ai/api/validate, which replies with a verdict. A submission that carries a valid pass is not sent anywhere.
* To verify passes, the plugin fetches LeadShield's public key from https://leadshield.ai/api/pass-key at most once a day. The request carries no visitor data.
* Exit Rescue, if you switch it on, makes no requests of its own. When a visitor submits a form after its reminder, that submission carries one extra yes/no value saying the reminder was shown.

The service is provided by LeadShield.ai: [terms of service](https://leadshield.ai/terms), [privacy policy](https://leadshield.ai/privacy).

== Frequently Asked Questions ==

= Does it work with Contact Form 7? =

Yes. Contact Form 7 forms are checked in the browser as they're sent, and on your server too, so bots that post straight to the form are caught. The server check was tested on Contact Form 7 6.2.5 in November 2026.

= Does it work with WPForms, Gravity Forms, Elementor, Ninja Forms or Formidable Forms? =

Yes, all of them, with no per-form setup, in the browser and on your server. The server check was tested on WPForms 2.0.4 in November 2026. Any other form on the page is checked in the browser.

= Will it block real customers? =

Hard blocks are kept for high-confidence junk (a score of 70 or more). Borderline submissions are marked "suspicious", and a setting decides whether those are blocked. Every verdict has a plain-English reason in your dashboard. To be sure, start in Observe mode: nothing is blocked until you turn blocking on.

= Does it recognize ChatGPT, Claude, Gemini and Muse? =

Yes, when they prove who they are. OpenAI, Google and Meta sign some of their agents' visits, and Anthropic and Google publish the addresses theirs come from. LeadShield checks that proof, and the lead in your dashboard then carries the agent's name. A lead without proof is checked like any other, so nothing is missed. An assistant working inside someone's own browser looks exactly like that person, so LeadShield doesn't guess.

= Do my visitors have to solve a CAPTCHA? =

No. The checks run on the submission itself. Real visitors notice nothing.

= I already use reCAPTCHA or Turnstile. Do I still need this? =

They check whether the visitor is a bot. They don't read what was written, so a person typing a sales pitch or fake details passes them. LeadShield works alongside a CAPTCHA and checks the lead itself. More: [leadshield.ai/compare/recaptcha-alternative](https://leadshield.ai/compare/recaptcha-alternative).

= Does it protect WordPress comments? =

No. LeadShield is built for forms that bring in leads: contact, quote, booking and sign-up forms, and WooCommerce registration.

= Does it slow down my site? =

The script is small and loads asynchronously, so it never holds up the page. A check usually takes well under a second, and after 5 seconds the form submits anyway.

= Can I protect only some forms? =

Yes: enter a CSS selector in the settings. This is useful on WooCommerce, where you may want to protect registration and contact forms and leave checkout untouched. (The server check is off while a selector is set.)

= Is there really a free plan? =

Yes. Every account starts with 14 days of Pro, then stays on the Free plan: 100 checks a month, for as long as you want it, no card. You can also check up to 250 leads you already have, without an account, at [leadshield.ai/audit](https://leadshield.ai/audit).

= Does it show a "Protected by LeadShield" badge on my site? =

Only if you switch it on in Settings → LeadShield. It's off by default.

= What is Exit Rescue? =

An optional reminder, off by default. When a visitor has typed into a form and goes to leave without sending it, a short note says the form hasn't been sent and offers to take them back to it. It checks only whether the form's fields are filled in, never what they say, and nothing is sent or stored unless the visitor submits. It skips search boxes, login forms and forms already sent, and shows at most once per page.

= What happens if I hit my monthly limit? =

Submissions pass through unchecked until the limit resets on the 1st: your forms keep working. You're emailed at 80% and 100%, so it's never a surprise.

== Screenshots ==

1. The settings screen: paste your API key and every form on the site is protected.
2. The dashboard, shown with sample data: what was blocked, and the plain-English reason for each verdict.
3. Blocked submissions opened up, shown with sample data: each one's risk score and reasons.

== Changelog ==

= 1.0.4 =
* The settings screen links to Form Check, a free scan of your contact page that shows which spam protection can be seen from outside, with your site's address filled in.
* A rewritten directory listing that names every form plugin covered, and a live preview.
* Nothing changes in how your forms are screened.

= 1.0.3 =
* New server check, on by default: submissions to Contact Form 7, WPForms, Gravity Forms, Elementor Pro, Ninja Forms, Formidable Forms and WooCommerce registration are also checked on your server, so bots that post straight to a form without loading the page are caught.
* A submission the browser check already passed is accepted without a second check, and isn't counted twice against your monthly allowance.
* Still fail-open: if LeadShield is slow or unreachable, the submission goes through.
* The server check is off while "Limit to specific forms" is set, and can be switched off in Settings → LeadShield.

= 1.0.2 =
* New, optional Exit Rescue setting (off by default): one short reminder when a visitor goes to leave a form they've started without sending it. It runs only in the visitor's browser and sends nothing unless they submit.
* Nothing else changes in how your forms are screened.

= 1.0.1 =
* A clearer name in the plugin directory: LeadShield – Block Fake Leads & Form Spam.
* Added screenshots of the settings screen and dashboard to the listing.
* Nothing changes in how your forms are screened, and there is nothing to reconfigure.

= 1.0.0 =
* Initial release: real-time form screening, settings screen with API key, optional credit badge (off by default), suspicious-blocking toggle and optional form selector.

== Upgrade Notice ==

= 1.0.4 =
Adds a link to Form Check on the settings screen. Nothing changes in how your forms are screened.

= 1.0.3 =
Catches bots that post straight to your forms without loading the page. On by default; nothing to set up.

= 1.0.2 =
Adds an optional Exit Rescue reminder, off by default. Nothing changes on your site unless you switch it on.

= 1.0.1 =
A clearer plugin name and new screenshots. Nothing changes on your site.

= 1.0.0 =
Initial release.
