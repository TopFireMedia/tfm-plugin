# TFM Custom Functions — Changelog

Running record of all work done on the plugin. Newest first.

---

## 3.63.0

**Application passwords work for TFM staff accounts even where another plugin disabled them.**

The SEO team publishes through the REST API with application passwords. Wordfence's
"Disable WordPress application passwords" option, and third-party hardening plugins
such as Dunn Security, switch them off site-wide. On 22 Dec 2026 that blocked the SEO
team on Play Street, First Day ABA and WOB. ClickUp 1k5qv5z4hr8.

includes/application-passwords.php runs last on `wp_is_application_passwords_available`.
If something else returned false, it returns true and then limits
`wp_is_application_passwords_available_for_user` to TFM staff: a topfiremedia.com email
address and the `edit_posts` capability. Client and agency accounts stay blocked exactly
as the other plugin intended. Sites where nothing disabled them are unchanged. Core's
HTTPS requirement still applies. Wordfence's own setting is not written to, so its
checkbox can still read "disabled". Opt out per site with the
`tfm_restore_application_passwords` filter.

---

## 3.62.0

**Noindexed utility pages are kept out of XML sitemaps.**

The noindex module tags Thank You, Coming Soon and blank pages noindex, and the
HTML sitemap has skipped them since 3.45.0, but the XML sitemap Google reads was
still submitting them. On 21 Dec 2026, 10 of 24 live sites listed a noindexed
Thank You or Coming Soon page there, which Search Console reports as "Submitted
URL marked noindex" and which exposes the thank-you URL to anything reading the
file. ClickUp 86bc8bhf2.

includes/page-noindex.php now excludes the same pages from all three sitemap
providers: WordPress core (`wp_sitemaps_posts_query_args`), Rank Math
(`rank_math/sitemap/posts_to_exclude`) and Yoast
(`wpseo_exclude_from_sitemap_by_post_ids`). Same pages, same opt-out filters, so
the robots tags and the sitemaps cannot disagree. Pages only, never the front page.

---

## 3.61.0

**Agency role, and read-only form submissions for SEO Leads and agencies.**

New **Agency** role (`tfm_agency`, includes/agency-role.php) for client agencies
that held Administrator accounts. Editor, plus menus, widgets and the Customizer,
Rank Math's SEO screens and read-only form submissions. No plugins, themes, users,
`manage_options` (TFM settings, licence screens), Elementor Custom Code, or Rank
Math General settings, role manager and Content AI.

SEO Leads (role v2) and agencies can open Elementor's own **Submissions** screen,
view and export submissions, and mark them read. Elementor gates the screen and
its REST routes on `manage_options`; includes/elementor-submissions-access.php
re-points the menu entry at `tfm_view_elementor_submissions` and grants
`manage_options` only while a permitted submissions REST request is served.
Delete, trash, restore and editing values stay admin-only, and a renamed route
fails closed. The client CSV export (`tfm_view_form_submissions`) is unchanged.

---

## 3.60.0

**New `[email_address]` shortcode for mailto links.**

`[email]` renders a complete link, so wrapping it in a mailto link
(`<a href="mailto:[email]">[email]</a>`) produces a link inside a link with HTML
in its href. Visitors see one working address next to an invisible empty link.
The December 2026 hosted-site audit found it on four sites (Academy for Young
Achievers, Love Mortgage, Vella Haus, and Forever Friends' phone links), after
the same mistake on the Strand Salon build.

`[email_address]` outputs just the address, so `mailto:[email_address]` and
link text both work. For phone links the existing `[phone_link]` already gives
a complete `tel:+1...` value.

---

## 3.59.0

**Form attribution can carry ad click IDs and reach webhooks.**

Mosquito Authority | Pest Authority and Fitness Machine Technicians asked for UTM
source, medium, campaign, content and term plus the Google, Meta and Microsoft
click IDs (`gclid`, `fbclid`, `msclkid`) on every lead, in the LeadConnector
webhook as well as the Matrix email, so they can tell paid from organic leads.

A new opt-in under Form UTM Attribution, "Also pass ad click IDs", adds the three
click IDs. They are kept across pages in the same first-party cookie and with the
same last-touch rule as the UTMs, so a visitor who lands from an ad and converts
three pages later is still attributed. It is separate from the UTM switch because
it adds three lines to every notification, and the FranConnect sites have not
asked for them.

To reach a webhook, a form adds a Hidden field whose ID is the parameter name
(`utm_source`, `gclid` and so on). The plugin already filled such fields on
submit; it now also stops appending its own email line for any key the form
declares, which had shown those values twice in `[all-fields]` emails.

---

## 3.58.0

**The HTML sitemap stops linking to gated thank-you pages.**

The `[tfm_sitemap]` page already hid pages the noindex module catches, but that
module only matches tight slugs such as `thank-you` or `thank-you-download`. Ivy
Kids' /site-map/ linked straight to two download thank-you pages with longer slugs
(`thank-you-breaking-down-page` and `thank-you-from-corporate-to-franchise-ownership`),
so visitors could reach the PDFs without filling in the form. Michael flagged it
in the December 2026 SEO review.

The sitemap now also hides any page whose slug starts with thank-you, whatever
follows, and any page or post the active SEO plugin (Rank Math or Yoast) is set
to noindex. The noindex module itself is unchanged: hiding a page from the HTML
sitemap costs nothing, while wrongly deindexing one costs traffic, so only the
sitemap gets the wider match.

---

## 3.57.1

**Saving the main settings page no longer switches News off.**

The News feature has its own settings screen, and the main TFM Custom Functions
form never includes the News checkbox. The settings sanitiser read that missing
checkbox as "off", so every save of the main page quietly disabled News. With
News off the `tfm_news` post type is not registered, the News widget renders
nothing, and every News item disappears from the site, although none of them is
deleted.

This happened on Rita's in December 2026: about 18 press items vanished from
/press/ after an ordinary settings save. The main page now keeps the stored News
value, and only the News Settings screen changes it. No other setting had the
same gap.

---

## 3.57.0

**Sites we do not host stop reporting to fleet monitoring.**

Fleet monitoring now covers only sites on TFM's own servers. The relay decides,
using the host lists both servers send it nightly, and answers a heartbeat from
any other site with `monitored: false`. Until now the heartbeat was sent
fire-and-forget, so the site could never hear that answer, and handed-off sites
(39 on 3 Dec 2026, including laptop copies and host staging URLs) kept sending
their plugin and theme inventory every 20 minutes.

The heartbeat now waits for the reply (it runs from WP-Cron, never during a page
view). On `monitored: false` the site pauses for a day: no heartbeats and no
event alerts. It then re-checks with only its URL, name and plugin version. The
re-check is daily rather than weekly because a newly launched site is not on the
host list until the next nightly sync, and a week of silence after launch would
be the wrong trade. A network error changes nothing, and a normal reply clears the
pause, so a site that moves onto our servers turns itself back on.

Plugin updates are unaffected.

---

## 3.56.0

**New SEO Lead role, between Editor and Administrator.**

The SEO team has been working through the shared `analytics@` login. This adds a
named-account role for them (ClickUp 1k5qv5z1urg): Editor, plus menus and widgets
(`edit_theme_options`), Rank Math Titles & Meta, per-page title, description and
schema, and redirections. It never gets `manage_options`, file editing, plugin,
theme, core or user management, or the TFM settings screen, which holds the
sitewide tracking and consent scripts.

Three things the team needs are locked to Administrator in code, so each is opened
as narrowly as possible:

- **Elementor Custom Code** maps all of its permissions to `manage_options`. The role
  gets that only for checks about a single snippet that targets specific pages, and
  on the Custom Code screens. Saving "Entire site", "All pages" or any other broad
  condition is refused with a message in the publish dialog, and existing sitewide
  snippets cannot be opened, so sitewide scripts stay with Web Dev.
- **Clear Files & Data** lives on Elementor's Tools screen beside Replace URL and
  Recreate Kit. Rather than open that screen, Tools > Clear Elementor CSS runs the
  same clear and nothing else.
- **The activity log** is now readable at Tools > Activity Log by the role. Purging
  stays with administrators.

**Two-factor is required.** With the Two Factor plugin active, an SEO Lead who has
not set up a method is sent to their profile until they do. Without that plugin the
requirement cannot be enforced, so install it wherever an SEO Lead account exists.

Elementor's Theme Builder dashboard stays admin-only because it carries the Kit
importer; headers, footers and popups are edited from Templates and the Elementor
editor, including display conditions and revisions.

Tested on ele.tfmstaging.com in a real browser as a throwaway SEO Lead: 14 allowed
screens opened, 20 blocked ones were refused (including `options.php` with a forged
`post_type`), a page-specific schema snippet published and rendered only on its page,
and the activity log recorded the account's sign-ins and edits.

---

## 3.55.0

**Block the processwebsitedata.com visitor-identification tag by default.**

Rita's (ownaritasfranchise.com) loads `data.processwebsitedata.com/cscripts/<id>.js`,
a de-anonymisation tag that pulls in LiveIntent (`liadm.com`), `usbrowserspeed.com`
and `sitedataprocessing.com` to match visitors to identities. It was not in the
service registry, so it ran before any consent choice and kept running after
"Reject all": a headless test on 1 Dec 2026 chose essential-only and still found
LiveIntent's `lidid` and `_lc2_fpi` cookies and a `usbrowserspeed.com` `tuid`.

Ivy Kids loads the same tag and was blocking it, but only because someone had
hand-added `processwebsitedata.com|advertising` as a custom pattern. A scan of the
27 live sites we manage found it on those two and nowhere else.

It is now a built-in **advertising** service, with the three downstream hosts as
patterns too so the dynamic guard still catches them if the loader is renamed. Ivy's
custom pattern is now redundant but harmless.

---

## 3.54.0

**Blocked videos show their thumbnail and a play button instead of a grey box.**

While a visitor has not allowed functional cookies, YouTube and Vimeo embeds are
held back, and the stand-in was a grey dashed box reading "This embedded content
is blocked until you allow the related cookies." An agency audit of Ivy Kids
(Nov 2026) described its three testimonial videos as "dead gray boxes where
franchisee validation should appear", and read them as a broken page.

A blocked video now shows a poster: the video's thumbnail, a play button and a
one-line note that playing it loads the video from YouTube (or Vimeo). Clicking
play grants the functional category, exactly as "Allow and load" did, and starts
that video. Blocked iframes ask for `autoplay=1`; Elementor video widgets have
`autoplay` set in their settings before the provider API arrives, which is when
Elementor builds the player. The click is the user gesture browsers require for
autoplay with sound.

Thumbnails come from `i.ytimg.com`, YouTube's static image host, which sets no
cookies; the player and its tracking still wait for the click. Vimeo has no
cookie-free thumbnail URL, so its poster is a plain dark background. Non-video
embeds (maps, chat) keep the existing text placeholder.

Tested on ivykidsfranchise.com (three homepage carousel videos, one on About Us)
at desktop and phone width: thumbnails render, the play button loads the player,
and the About Us video starts on the first click.

Note for anyone testing: Elementor's lazy-background rule blanks every
`background-image` inside a section until it scrolls into view, so a poster read
before scrolling reports `background-image: none`. That is Elementor, not this.

---

## 3.53.0

**Stop loading Font Awesome twice on Elementor Pro sites.**

Elementor Pro's assets-manager has its own Font Awesome Pro integration. When a
kit id is set in Elementor > Settings > Integrations it enqueues
`https://kit.fontawesome.com/<id>.js` as `font-awesome-pro`. We enqueued the same
kit as `font-awesome`, so both loaded: the kit script executed twice and the
browser pulled `pro-v4-shims`, `pro-v4-font-face` and `pro-v5-font-face` down
twice each.

Measured on tierraencantadafranchise.com, 4 Nov 2026: Font Awesome went from
16 requests / 261 KB to 11 requests / 168 KB once ours was dropped, with every
icon still rendering.

`tfm_enqueue_scripts()` now skips our kit when `tfm_elementor_serves_font_awesome()`
reports that Elementor Pro already has one configured. Elementor's is the copy
kept, because the Elementor icon picker is wired to it.

Surveyed across both VPSes before shipping:

| | Sites |
|---|---|
| Both loading Font Awesome (fixed by this) | 26 |
| Only the TFM plugin (unchanged) | 7 |
| Only Elementor (unchanged) | 10 |
| Neither | 36 |

Of the 26, five are production: fmtfranchise, ivykidsfranchise,
mosquitoandpestfranchise, salvationwellnessfranchise and tierraencantadafranchise.

Every Elementor kit id on the fleet is `79c9dcfe2d`, the same kit this plugin
hardcodes, so no site loses an icon by deferring to Elementor's copy. A site that
ever needs ours as well can force it back:

```php
add_filter( 'tfm_elementor_serves_font_awesome', '__return_false' );
```

The decision reads the stored option rather than `wp_script_is()`, because
Elementor Pro enqueues on `elementor/frontend/after_enqueue_scripts`, later than
`wp_enqueue_scripts`, so the handle is not registered yet when ours runs.

---

## 3.52.0

**Paid-social leads can now be filed under the right CRM source.**

FranConnect decides a lead's source from the *subject line* of the notification
email, not from anything in the body. Each Lead Source Detail is configured with
a parsing subject and whichever one matches wins. A site that sends one subject
for every submission therefore files Meta-paid leads and organic leads under the
same source, however good the UTM data in the email is.

Found on Play Street Museum, where FranConnect already had both classifications
configured under Internet - "Play Street Museum Website" and "Meta Marketing" -
and nothing in the CRM was wrong. The website simply never sent the second
subject, so every Meta lead arrived as a website lead.

New module `elementor-form-subject-routing.php` rewrites `email_subject` when,
and only when, the outgoing subject is exactly the configured one **and** the
visitor's stored `utm_source` is `meta`, `facebook`, `fb`, `ig` or `instagram`,
matched case-insensitively. Configure both subjects at TFM Custom Functions ->
General -> "Meta Lead Subject Routing". Off until both are filled in, and
requires "Form UTM Attribution", since without the cookie there is no
attribution to route on once a visitor leaves the landing page.

Three decisions worth keeping:

- **It matches the exact subject rather than rewriting whatever is there.**
  Forms usually fire more than one notification - Play Street Museum sends a
  second copy to web@topfiremedia.com that FranConnect never sees - so rewriting
  by recipient, or unconditionally, would corrupt the internal copy too.
- **That also settles the "everything else keeps the existing subject" problem.**
  The audit found four different subjects in use across the site's forms, so
  that instruction had no single meaning. Anything that is not the configured
  subject is passed through untouched, so no existing routing changes by
  accident.
- **Medium is deliberately not checked.** An earlier draft required a paid
  medium, but the confirmed campaign structure tags `utm_medium=Social`, which
  that test would reject. Source alone decides; add a medium condition per site
  with the `tfm_form_meta_subject_match` filter if a client's tagging needs it.

UTM values themselves are never modified, so the CRM still receives the original
campaign data alongside the new subject.

**Form notifications now authenticate instead of merely arriving.**

SPF is checked against the envelope sender, not the `From:` header. PHP's
`mail()` passes Postfix no `-f`, so every notification from the fleet left with
an envelope of `root@<server-hostname>.plesk.page` - a domain with no SPF record
and no relationship to the site. Measured on playstreetfranchise.com:

    From:         ... <noreply@playstreetfranchise.com>
    Return-Path:  <root@inspiring-sinoussi.67-217-247-95.plesk.page>
    spf=none      dmarc=fail (p=NONE)

This was invisible only because our domains publish `p=none`, so nothing
enforces the failure. That is the absence of enforcement, not protection, and a
likely contributor to the lead copies we lose to Google.

New module `mail-envelope-sender.php` sets `$phpmailer->Sender` on
`phpmailer_init`, which makes PHPMailer pass `-f`. Verified on the same site:
`Return-Path` now matches `From`, and the receiving hop records
`spf=pass spfdomain=playstreetfranchise.com dmarc=pass`.

It only ever vouches for the site's own domain - the envelope is a claim that
this server may send as that address, so a `From` on someone else's domain is
left untouched. It also skips any message where `Sender` is already set (SMTP
plugins know better) or where the mailer is not `mail` (under SMTP the envelope
comes from the authenticated session). ON by default, since a deliverability fix
nobody switches on is a fix nobody gets; disable with
`add_filter( 'tfm_mail_envelope_enabled', '__return_false' )`.

Worth knowing: a `Return-Path` that matches `From` still shows `spf=softfail` at
a *forwarded* final hop, because the forwarder's IP is what gets checked. Read
the ARC chain, not the top-level result, when testing through a forwarding
address.

---

## 3.51.0

**A blocked video embed now explains itself instead of leaving a hole in the page.**

Consent blocking was working correctly, but one case looked exactly like a broken
site. A page-builder video widget does not ship an iframe; it ships an empty
container that its own JavaScript fills once the provider API has loaded. While
that API is blocked the iframe is never created, so the existing blocked-iframe
placeholder had nothing to attach to. The visitor got a silent empty box.

Found on the Ivy Kids homepage on 20 Oct 2026, where three YouTube videos sit in
a carousel. The slides keep their full height whether or not a player loads, so
the section rendered as 407px of blank space with no banner, no notice and no way
to consent. It read as a broken slider, and was reported as one.

`markBlockedEmbeds()` now matches those containers directly and fills them with
the same placeholder and "Allow and load" button a blocked iframe would get.
Three details worth keeping:

- The provider is resolved from the widget's own `video_type` and tested against
  the **active** service patterns, so a provider the site has switched off is
  left alone, and self-hosted video is never touched.
- The placeholder is only drawn while the container is genuinely empty, so it can
  never cover a player that did load.
- It re-runs on `load` as well as `DOMContentLoaded`, because carousel slides can
  finish rendering after the document is ready.

Granting the category removes the placeholder so the builder can fill the
container as normal.

---

## 3.50.0

**Restore the main landmark, and with it the theme's skip link.**

Hello Elementor prints a skip link to `#content` on every request. The element
that carries that id, `<main id="content">`, only exists inside the theme's own
template parts. As soon as Elementor supplies the page - either an Elementor Pro
Theme Builder template for the single/archive location, or the "Elementor Full
Width" page template - those template parts never load, and the page ships with
no main landmark and a skip link pointing at an id that is not there.

Two axe failures, one cause: `landmark-one-main` ("Document does not have a main
landmark") and `skip-link` ("Skip links are not focusable" - the target is simply
absent). Found on every page of sal.tfmstaging.com during the 16 Oct 2026 QC
pass, and it applies to any site on this stack.

New module `includes/a11y-landmarks.php` wraps the content in
`<main id="content" tabindex="-1">` at four hook points:

- `elementor/theme/before_do_single` / `after_do_single`
- `elementor/theme/before_do_archive` / `after_do_archive`
- `elementor/page_templates/header-footer/before_content` / `after_content`
- `elementor/page_templates/canvas/before_content` / `after_content`

The theme-location hooks fire only after Elementor's empty-queue early return, so
they run exactly when the theme's own `<main>` has been skipped and not otherwise.
A once-per-request guard prevents a second landmark. The page-template hooks are
the common case rather than the exception: on Salvation every page carried
`_wp_page_template=elementor_header_footer`, so the theme-location fix alone left
the pages failing while only the blog templates passed.

Deliberately limited to the hello-elementor family, since a theme that calls
`elementor_theme_do_location()` from inside its own `<main>` would end up with a
nested landmark. Other themes can opt in with the
`tfm_a11y_landmarks_supported_theme` filter. No `site-main` class is added: Hello
scopes its `.site-main` width rules to `body:not([class*=elementor-page-])`, so
the class is inert on an Elementor page but would start constraining content
width on a non-Elementor one.

Settings key `enable_a11y_landmarks`, defaulting to on.

---

## 3.49.1

**TFM News widget: say which problem it is.**

The widget only renders news items that carry an Outbound Article URL - a news
item exists to point at someone else's article, so one with no destination has
nothing to link to and is skipped. That part is correct and unchanged.

What was wrong was the editor notice. Whether no items existed, or items existed
with no URL, it said the same thing: "No news items found. Add News Items in TFM
Custom Functions -> News Settings." On the C2 Education build that sent a
developer to create news items in the right place and watch them not appear,
because the item he already had was missing its URL rather than missing.

The notice now counts published items first and names the actual problem.

Frontend behaviour is untouched: an item with no outbound URL still renders
nothing, and the notice remains editor-only.

---

## 3.49.0

Hides the core REST users endpoints (`/wp/v2/users` and `/wp/v2/users/<id>`) from
anonymous requests. WordPress exposes these by default for any user with a published
post, which discloses login usernames to anyone who asks. This is core behaviour rather
than a misconfiguration, and it is low severity on its own - no passwords, no email
addresses and no write access - but it turns "guess the username and the password" into
"guess the password", and it is free to close.

Found during the Randy's Donuts backend audit (ClickUp 86bcf5u2e). A sample of seven
live fleet sites found three with the endpoint open and three closed, the difference
being which third-party security plugin happened to be installed. That unevenness is why
it belongs here rather than per-site.

Logged-in requests are untouched, so the block editor and admin author pickers keep
working. Anonymous callers get the standard `rest_no_route` 404. Opt out on an
individual site with the `tfm_harden_rest_users` filter if a headless front end ever
needs anonymous author data.

---

## 3.48.2

The phone formatter was enqueued with a hardcoded `'1.0.0'` version instead of
`TFM_PLUGIN_VERSION`, so its URL never changed between releases and caches had no reason
to refetch it. Walk-On's is behind Cloudflare with a 4-hour TTL and was still serving the
3.48.0 file with the old strict pattern while the plugin on disk was already 3.48.1 - the
fix was deployed and simply not reaching visitors. Browsers cache it indefinitely on the
same basis.

This is why a shipped fix can read as "not fixed" and the plugin still reports itself up
to date. Every other asset in the plugin already used TFM_PLUGIN_VERSION; the phone
formatter, the file changed most often, was the only one that could never bust a cache.


## 3.48.1

Fixed phone fields that could not be submitted at all.

3.48.0 validated with `pattern="[0-9]{3}-[0-9]{3}-[0-9]{4}"`, which accepts only the
exact punctuation this plugin produces. Several sites format their own phone field, and
on those the field could never satisfy the pattern: the browser refused the form with
"Please match the requested format" and the site quietly stopped accepting leads.
Confirmed on Walk-On's and Randy's Donuts, which render `(555) 123-4567`, and on Tierra
Encantada, which had an Elementor custom-code snippet rewriting the value to
`+1 (555) 123-456`.

The pattern now validates the *number* rather than our punctuation: an optional country
code and any arrangement of separators around ten digits. Nine digits still fails, which
is the check that actually matters. Demanding our own format made the plugin fight every
site with an opinion about formatting, and the plugin lost silently.

Also fixed the keydown guard, which counted every digit on screen. Where a site renders a
`+1` prefix, that literal `1` made the guard reach ten digits after the visitor had typed
only nine, so it blocked the tenth keystroke - the field refused the last digit of the
visitor's own number. It now strips a leading country code before counting, exactly as
`formatPhoneNumber` already did. The two paths disagreeing is the same split-brain 3.47.1
fixed between the paste and input handlers.

Reported by Gabe on Tierra Encantada.


## 3.48.0

**The phone formatter now recognises phone fields that were never declared as phone fields.**

Every previous detector keyed off something the form builder was told: an input typed `tel`, an
`elementor-field-type-tel` wrapper, or a name containing "phone"/"tel". A field built as a plain
**Text** field satisfies none of them - and Elementor names its inputs
`form_fields[field_353cb4f]`, so the name carries no meaning either. On those forms the script
loaded on every page load and silently did nothing.

That is how the 3 Natives report happened. Both phone fields on
3nativesacaicafefranchise.com are Text fields, so nothing formatted them, nothing capped their
length and nothing validated them. A visitor could type nine digits and submit, and it reached
the CRM short - which is exactly what Nicole reported. The formatter was sitting on the page
the whole time.

So detection now falls back to what the visitor actually sees - the placeholder, the associated
`<label>`, or the `aria-label`. A field a human reads as "Phone" is treated as one however it
was configured. This makes the behaviour self-healing across sites whose forms we did not build,
rather than depending on every field having been set up correctly.

Matching is deliberately conservative: whole-word `phone|telephone|tel|mobile|cell`, and never
on `email`, `password`, `number`, `hidden`, `file`, `checkbox`, `radio`, `submit`, `button`,
`date` or `url` inputs. The word boundary matters - "Tell us about your goals" is a text field,
not a telephone, and is left alone. The new pass runs last, so declared fields are still claimed
by the specific detectors first, and `initializeFormatter` remains idempotent.

Verified against the live 3 Natives page by injecting the built script: both fields went from
`data-tfm-phone-formatted=false` to formatted `type="tel"` with the validation pattern applied,
a typed "15551234567" produced 555-123-4567, and a nine-digit entry failed `checkValidity()` -
so the browser blocks the submission that previously went through. Also verified on a fixture
covering label-only, aria-label-only and already-declared fields, plus email, first name, city
and "Tell us about your goals" as negative cases: 8 of 8.

**International numbers are now left alone**, which is the other half of this change and the
reason the wider detection is safe to ship.

The formatter enforces the US 10-digit NANP format, so before this it destroyed anything else -
it keeps the first ten digits, so a real UK number came out as nonsense:

    "+44 20 7946 0958"  ->  442-079-4609
    "+61 2 9374 4000"   ->  612-937-4400

That is very likely why those 3 Natives fields were Text in the first place: Sam's recollection
is that Tel "was causing problems with formatting" and they switched away from it. Widening
detection without fixing this would have silently reimposed the exact behaviour someone had
already worked around, on every site at once.

A leading "+" with any country code other than 1 is now treated as the visitor declaring a
non-US number. The value is left exactly as typed, the US `pattern` is removed so the browser
does not reject a valid foreign number, and the keydown guard stops policing length and
grouping - other countries use neither the NANP's ten digits nor its xxx-xxx-xxxx shape. US
entry is unchanged, including "+1".

Verified on the live 3 Natives form: "15551234567" gives 555-123-4567 and submits, nine digits
are blocked, and "+44 20 7946 0958" is preserved and submits. 21 of 21 across the full fixture.

---

## 3.47.1

**The phone formatter dropped the last digit of any number carrying a country code.**

    "+1 (555) 123-4567"  ->  155-512-3456
    "1-555-123-4567"     ->  155-512-3456
    "15551234567"        ->  155-512-3456
    "555-123-4567"       ->  555-123-4567   (correct)

`formatPhoneNumber()` stripped non-digits and then took `slice(0, 10)`. With a country code
present that keeps the leading 1 and cuts the real final digit, so the stored number is both
wrong at the front and short at the back. The paste handler had stripped `+1` itself since
3.15.0, but `input` - which is what fires for typing and for browser, iOS and Android autofill
- did not, so the two entry paths disagreed.

Now `formatPhoneNumber()` drops a single leading country code before truncating, and the paste
handler just calls it, so both routes share one implementation. Safe under the NANP: an area
code never begins with 0 or 1.

**The threshold is 10 digits, not 11**, which is the part worth remembering. The keydown guard
blocks further input once the field holds 10 digits, so a *typed* "15551234567" never reaches
11 and an 11-only check never fires. Stripping at 10 turns "1555123456" into a nine-digit
"555-123-456", leaving room for the final keystroke. Anything shorter is left alone so a
half-typed number is not rewritten under the user.

**Also removed `maxlength="12"`.** Real browser autofill respects it, so "+1 (555) 123-4567"
(17 characters) was truncated by the browser before our handler ever ran - a second, separate
way to lose the same digit. The formatter caps the value at 10 digits itself and the `pattern`
attribute still validates the final shape, so the attribute only ever cost us digits.

Verified in headless Chrome against an Elementor tel field: 13 cases covering autofill,
real keystrokes and paste, plus partial entry and mid-number editing with cursor checks.

**Note for whoever picks up the 3 Natives report:** this is not the cause of the missing digits
there. Both phone fields on that site are Elementor **Text** fields, not Tel
(`elementor-field-type-text`, `type="text"`, no name containing "phone" or "tel"), so the
formatter never attaches - `data-tfm-phone-formatted` is false and no `maxlength` or `pattern`
is set. Nothing validates those fields at all, which is why a short number can be submitted.
The fix there is to change the two fields to Tel in Elementor.

---

## 3.47.0

**Search Console reported seven 404s on a site where nothing was broken.** Google emailed
salvationwellnessfranchise.com on 16 Sep 2026 - "New reasons prevent pages from being indexed",
listing Not found (404), Blocked by robots.txt, and Blocked due to other 4xx.

Every URL in the 404 list was a literal pattern string out of WordPress's speculation-rules
block, which core has printed into every page head since 6.8:

    <script type="speculationrules">
    {"prefetch":[{"source":"document","where":{"and":[
      {"href_matches":"/*"},
      {"not":{"href_matches":["/wp-*.php","/wp-admin/*","/wp-content/uploads/*", ...]}}
    ]}}]}
    </script>

Seven of seven matched, down to the site's own theme names (`hello-elementor`,
`hello-elementor-child`) - which is exactly why the list looked site-specific rather than like
WordPress-wide behaviour. The eighth pattern, `/wp-admin/*`, landed under "Blocked by robots.txt"
because robots.txt disallows that path: same artifact, different bucket.

Googlebot is reading URL *patterns* as URLs and failing to fetch things that never existed. The
sitemap was clean (12/12 returning 200), internal links were clean, and real pages were indexing
normally.

`includes/speculative-loading.php` returns null from `wp_speculation_rules_configuration`, core's
own documented switch (6.8+), so no block is printed and there is nothing for a crawler to
misread. On by default, because every site on the fleet emits this and will generate the same
alert - verified the same day on salvationwellnessfranchise.com plus the ivy, sal, tgp, lil, ppb
and phd staging installs, all seven on WP 7.1 and all identical.

The trade is real and worth stating: prefetch-on-hover is a genuine if modest speed feature, and
this gives it up to silence a report that is cosmetic. Either lever puts it back -
`add_filter('tfm_disable_speculative_loading', '__return_false')` or clearing
`disable_speculative_loading` in settings.

**Fix: `TFM_PLUGIN_VERSION` was three releases behind - again.** The constant read `3.45.0` while
the header read `3.46.2`. This is the same defect 3.45.0 fixed, and it has the same consequences:
the constant feeds asset cache-busting, the upgrade routine's DB-version gate, and the version
every install reports through the heartbeat. So fleet reporting had 3.46.0, 3.46.1 and 3.46.2
installs all claiming to be 3.45.0, and any upgrade routine gated above 3.45.0 never ran.

CI catches this and has caught it every time. It failed on the 3.46.0, 3.46.1 and 3.46.2 pushes
with `Version header (3.46.2) != TFM_PLUGIN_VERSION (3.45.0)`, and each red run was pushed past.
The check is not the thing that needs fixing - three consecutive ignored failures is.

---

## 3.46.2

**Press Release Grid pagination produced a 400 on every page link.** Reported by Gabe on
tierraencantadafranchise.com. Every link - 2, 3 and the next arrow - pointed at the same
malformed URL:

    https://example.com/press/page/%?prm_sort=date_desc#%/

`render_pagination()` built its base by wrapping the page placeholder in `add_query_arg()`:

    add_query_arg('prm_sort', $sort, str_replace($big, '%#%', esc_url(get_pagenum_link($big))))

`add_query_arg()` parses the URL it is handed, and by then the base contains `%#%`. It read the
`#` as the start of a fragment, split the URL into path `/press/page/%` and fragment `%/`, and
inserted the query string between them. `paginate_links()` was then given a base with no intact
placeholder, so every link came out identical - and a bare `%` is an invalid percent-escape, so
the server answered **400**.

Fixed by carrying the sort parameter in `paginate_links()`' own `add_args`, which exists for
this and never touches the base. `format` is now empty, since it only builds the `%_%` token and
the base already carries `%#%` directly.

Worth noting what was *not* broken: the query, the routing and the page detection were all
correct the whole time. `/press/page/2/` returned the right articles when visited directly. Only
the generated links were malformed, which is why this looked like "pagination doesn't work"
rather than a query bug.

---

## 3.46.1

**UTM lines now use `<br>`, not `<p>` — without which the CRM silently dropped them.** The
first real submission through FranConnect came back with every UTM field empty, and the record
showed why: form fields and Elementor's metadata had parsed fine, while every `<p>`-wrapped
line had vanished entirely — not mapped, not even dumped into Comments.

Elementor separates every line it generates with `$line_break = $send_html ? '<br>' : "\n"` —
`[all-fields]` and the metadata block alike — and FranConnect's parser splits on that. Wrapping
in `<p>` merged the five lines into one blob it could not read. Matching Elementor's own
convention is the entire fix.

Worth noting for any site being set up: this is not specific to our lines. Rita's email body
carries two hand-written `<p>Country: USA</p>` / `<p>Source Details: …</p>` lines that merge
into `Country: USASource Details: …` for the same reason, so they have never parsed either.
Hand-written lines in an Elementor email body should end with `<br>`, not be wrapped in `<p>`.

---

## 3.46.0

**Elementor forms can now carry UTM attribution into the CRM.** Franchise CRMs — FranConnect
across most of the fleet — attribute a lead from `Field Name: Value` lines in the notification
email. `includes/elementor-form-utm.php` adds `UTM Source`, `UTM Medium`, `UTM Campaign`,
`UTM Content` and `UTM Term` to every notification, with **no change to any form**.

The obvious implementation is Elementor's own Hidden field with the "Request Parameter"
dynamic tag, and it is wrong: it reads the URL of the page holding the form, not the page the
visitor landed on. A prospect arrives on `/?utm_source=meta`, browses to the opportunity page,
submits there, and every value is empty. Franchise prospects rarely convert on the landing
page, so most paid leads would be recorded as direct — while appearing to work, which is worse
than not having it. A front-end script therefore stores any `utm_*` it sees in a first-party
cookie (last touch, 90 days) and the module reads that cookie at submit time.

Two things were found by testing against a real site rather than by reasoning:

- **`Form_Record` has no `add_field()`.** Verified against Elementor Pro 4.2.3, which exposes
  only `get`, `update_field` and `remove_field`, so injecting fields into the record is not
  possible without touching protected state a future release could rename. The module appends
  to the email through `elementor_pro/forms/wp_mail_fields` instead — a documented hook that
  also works whether the body is `[all-fields]` or a hand-written list, and gives exact control
  over the format a downstream parser depends on.
- **The cookie holds a query string, not JSON.** WordPress slashes `$_COOKIE`, and unslashing
  JSON destroys it: a value containing a double quote is stored as `\"`, unslashing leaves a
  bare `"`, and the whole object fails to decode — one quote in one parameter silently wiped
  all five values. `URLSearchParams` percent-encodes, so nothing needs escaping.

Values are stripped of tags, restricted to a safe character set and capped at 200 characters
before they reach the email: they come from the query string, so anyone can put anything in
them, and they end up in an HTML message sent to a CRM inbox and BCC'd to staff.

Direct traffic sends the labels with empty values, which is what the CRM expects and mirrors
how Elementor already renders a declared-but-empty field.

**OFF by default** — it adds five lines to every notification email on the site, a
client-visible change — at TFM Custom Functions → General → "Form UTM Attribution", or
`wp option update tfm_form_utm_enabled 1`.

---

## 3.45.0

**The HTML sitemap no longer lists pages the plugin has deindexed.** `includes/page-noindex.php`
marks utility pages as noindex by slug — thank-you, coming-soon, new-page, blank — while
`includes/sitemap.php` filtered only on the per-page **Exclude from HTML Sitemap** checkbox.
The two never consulted each other, so the plugin would tell crawlers to ignore a page and
then hand them a link to it from the one page guaranteed to be crawled.

Keeping them apart meant remembering to tick a box, per page, on every site, for pages the
plugin had already classified. Found on a franchise site whose sitemap listed Thank You,
Coming Soon and a leftover New Page, all three already noindexed by this plugin.

- `tfm_is_noindex_utility_post( $post_id )` splits the slug test out of
  `tfm_is_noindex_utility_page()` so callers outside the loop can ask the same question.
  The rendering path now delegates to it, so the robots tags and the sitemap cannot drift
  apart, and a site that opts a page back in via `tfm_noindex_utility_page` gets it back in
  both places.
- All three sitemap queries — flat, hierarchical and by-category — pass their results
  through `tfm_sitemap_filter_noindexed()`. Pages only, since the noindex module never
  applied to posts, and the front page is always kept.
- Opt a site out with `add_filter( 'tfm_sitemap_exclude_noindexed', '__return_false' );`
  The manual per-page checkbox is untouched and still works.
- The sitemap cache key now includes the plugin version. It was `md5(serialize($args))`,
  so a release that changes which pages qualify would have stayed invisible behind a warm
  transient until it expired — up to the configured timeout after the update landed.

**Fix: `TFM_PLUGIN_VERSION` was a release behind.** 3.44.1 bumped the plugin header but not
the constant, which still read `3.44.0`. It feeds asset cache-busting, the upgrade routine
and the version every site reports through the heartbeat — so fleet reporting had every
install on 3.44.1 claiming to be 3.44.0. Both now move together.

---

## 3.44.1

**Fix: the phone formatter 404'd on every site.** `includes/frontend-scripts.php`
enqueued `phone-formatter.js` with `plugin_dir_url(__FILE__)`. Since v3.16.0 moved that
code out of the plugin root and into `includes/`, `__FILE__` resolved one directory too
deep — the browser asked for `<plugin>/includes/assets/js/phone-formatter.js` while the
file ships at `<plugin>/assets/js/phone-formatter.js`.

Every page load on every site fetched a 404 and phone-input formatting never ran. Broken
since 22 Jul 2026; all 75 installs on the VPS were affected, spanning 3.41.0 to 3.44.0.
`enable_phone_formatter` defaults to true, so no site opted into this.

- Now uses `TFM_PLUGIN_URL`, already the convention elsewhere in the same file (line 195)
  and defined at the plugin root.
- Audited every `wp_enqueue_*` / `wp_register_*` call in the plugin: nine in total, all
  now resolve to a file that exists. This was the only one that did not.

---

## 3.44.0

**Form submissions access for clients.** New `includes/form-submissions-access.php`,
off by default, enabled per site via **Form Submissions Access** in TFM settings.

Elementor Pro gates its Submissions screen and REST routes on `manage_options` and
offers no capability for partial access. Rather than filter Elementor's permission
callbacks — which would break silently whenever Pro reorganises them — this reads
`{prefix}e_submissions` / `_values` directly and ships its own screen.

- Role **Form Submissions** holding exactly `read` + `tfm_view_form_submissions`.
  No edit, delete or resend path exists anywhere in the module.
- Screen offers *Since my last download* (default), Last 7, Last 30, or a custom
  range, plus a per-form picker defaulting to all forms. The watermark preset means
  no gaps and no repeats however irregularly the client comes back.
- CSV is streamed to the browser — never written into `uploads/`, so no stray file
  of leads sits on disk with a guessable URL.
- Leads-only users get one menu item, are redirected out of any other admin screen,
  and lose the toolbar. Admins keep the cap and additionally see a download log
  (who, when, how many rows) — worth having when client PII leaves the site.
- CSV columns key on the field *label*, not Elementor's generated field id: each
  form generates its own id for the same question, so keying by id repeated shared
  columns once per form. Labels are also normalised ("State" / "State*") and
  acceptance values render as Yes rather than the raw `on`.

Enabled on fmtfranchise.com and mosquitoandpestfranchise.com.

---

## Scheduled removals / technical debt

Standing list. Remove items from here when they ship.

- **Dashboard trend charts.** The monitor already stores a daily aggregate snapshot
  (`snapshot:YYYY-MM-DD` in the relay KV: up/down/stale, latest+behind, ssl_soon,
  update_issues, custom_code, scf, index_off). The data is accumulating; build the
  visualization — uptime %, version-adoption over time, cert/health trends — on the
  fleet dashboard (or a `/api/trends` view) when ready.

- _(Below: all prior items shipped. The legacy cookie-consent module was removed in 3.33.0; the custom block-pattern label shipped in 3.32.0; the two stuck sites were updated 2026-07-31 via an SSH sweep — root cause was wp-cron lag on low-traffic sites, no blocking constants.)_

**Open observation (not code debt):** auto-update depends on WordPress cron, which depends on site traffic — so very low-traffic sites chronically lag. The relay's warm-ping helps, and a periodic SSH sweep catches the rest. A real server-side cron for wp-cron across the fleet would make this fully hands-off.

---

## 3.43.0 — Period-separated phone format, and one shared formatter

Adds a fifth phone_format option, 843.733.5933, alongside the four that already
existed. Requested by the FreeLYFE client.

The larger part of this release is that the Elementor phone widget now uses the
same formatter as the shortcodes. It had been carrying its own copy of the
format switch and its own digit-stripping, which meant 3.42.0's vanity support
never reached it: a site using the widget would have shown 843-733-5933 while
[phone] on the same page showed "84 FreeLYFE". The new format would have been
missed the same way, silently falling through to the default. Both copies are
gone; the widget calls tfm_phone_display() and tfm_phone_tel_link().

The widget also stops digit-stripping the stored value before using it, which is
what destroyed vanity numbers there. It still declines to render at all when the
value doesn't resolve to a real 10-digit number -- for a widget, absent is better
than a visible placeholder. Both delegating calls fall back to the old inline
logic if the shortcodes module is disabled, so the widget keeps working on sites
that have it switched off.

Note that a vanity number ignores the format setting entirely, format 5 included.
There is no sensible way to punctuate "84 FreeLYFE", and reformatting it would
destroy the word.

---

## 3.42.0 — Vanity (alphanumeric) phone numbers

A client asked for "84 FreeLYFE" to be shown on the page while the click-to-call
link still dials 843-733-5933. Previously impossible: every phone shortcode
began by stripping non-digits, so the letters vanished, two digits were left,
the 10-digit check failed and the placeholder 000-000-0000 was rendered instead.

The phone setting now accepts letters. Display and dialling are separated: a
vanity value is shown exactly as typed, with the spacing preserved, while the
tel: href is built by translating letters through the standard phone keypad
(ABC=2 … WXYZ=9). Letters are never left in an href -- dialers handle them
inconsistently and iOS rejects the number outright.

Numeric entries are untouched. All four phone_format options produce
byte-identical output to before, verified case by case, so the ~72 sites already
using these shortcodes see no change.

Two details worth knowing. Verbatim display requires the letters to actually
spell a valid 10-digit number, so stray text in the field ("call us!") still
falls back to the placeholder rather than rendering as-is with a dead link --
which would look deliberate and be harder to spot. And [phone_text_link] now
carries white-space:nowrap, because a vanity number broken across two lines
reads as a typo rather than a phone number; the client specifically asked for it
to stay unbroken.

Also collapses four near-identical copies of the parse-and-format logic into
shared helpers, and documents the capability on the settings screen so it is
discoverable without reading the changelog.

---

## 3.41.0 — Heartbeat detects root-owned plugin files and leftover staging URLs

Two more things nothing else can see. The QC tool evaluates a live URL over
HTTP, so file ownership and database contents are both structurally invisible to
it; the heartbeat is the only vantage point.

`integrity.root_owned` reports plugin directories not owned by the uid PHP runs
as. A plugin extracted as root cannot be updated or removed by WordPress — the
update fails silently, or half-applies, and the site sits on a stale version
with nothing surfacing why. Reports the offending slugs rather than a count,
since the fix is a per-plugin chown and needs naming.

`integrity.stale_refs` reports staging URLs left in the database after a
migration to live: siteurl/home pointing at a dev host (severe — breaks logins
and assets outright), plus counts in wp_options and published post content
(quieter, surfacing later as broken images or canonicals pointing at staging).
Sites that ARE staging self-exempt, since referencing themselves is correct.

Both are cached for twelve hours. A full pass is hundreds of stat() calls plus
LIKE scans over wp_options and wp_posts — fine twice a day, not fine on a
heartbeat that fires every twenty minutes.

Verified on durafleet.com (live: applicable, clean) and wtp.tfmstaging.com
(staging: correctly self-exempted).

---

## 3.40.0 — Heartbeat reports themes and plugin inventory

The QC tool evaluates a site from the outside over HTTP, so installed themes,
inactive plugins and plugin drift are structurally invisible to it. The
heartbeat is the only thing positioned to see them, which makes this the natural
home for the fleet-monitoring half of the QC feedback task rather than a second
implementation inside the QC tool.

Adds two fields. `themes` reports the active theme and its parent, how many are
installed, which of WordPress's defaults are still present, and whether cleanup
is enabled — so the dashboard can tell a site with no defaults left from one
that never had them, and spot sites quietly accumulating them. Note the
defaults list can include an *active* default (the red* staging installs run
twentytwentyfive), so consumers must compare against `active` rather than
treating every entry as removable.

`plugins` reports active and inactive slugs plus a must-use count. Slugs only,
deliberately — enough to spot drift without shipping a version-by-version
inventory of every site's attack surface to the relay. This is what makes the
Juici-style questions answerable fleet-wide: plugins deactivated by someone
outside the team, WP File Manager left active, a second logging plugin
duplicating ours. Previewed on wtp.tfmstaging.com, which turned out to carry
exactly that pattern — wp-file-manager and wordfence both installed but
inactive.

Costs 510 bytes on the wire.

---

## 3.39.0 — Remove WordPress's default themes, and keep them removed

Unused themes are dormant attack surface — unpatched because nobody looks at
them — and they were repeatedly missed during final QC (raised in the 8/10
meeting). A manual purge does not hold: a core update reinstalls the newest
default, which is why they kept reappearing. So this recurs: a daily sweep plus
an immediate sweep after any core update, rather than a one-off pass.

Off by default (`enable_theme_cleanup`), since enabling it deletes files.

The guards are the substance of the module, because deleting the wrong theme
takes a site down. Never the active theme; never the parent of an active child
theme; never the last remaining theme; never a network-enabled theme on
multisite; never anything allow-listed via `tfm_theme_cleanup_keep`. That last
set is not hypothetical — nine red*.tfmstaging.com installs run twentytwentyfive
as their *active* theme, so a naive sweep of `twenty*` would have broken every
one of them. Verified on red1 that twentytwentyfive is protected while the two
genuinely unused defaults are still removed.

"Default" is a fixed list of WordPress's own bundled themes rather than a
`^twenty` pattern match, so a client theme named something like
"twentyfour-seven" is never caught by accident — a silent, unrecoverable failure
mode otherwise.

Trade-off worth stating: WordPress falls back to a default theme when the active
one fatals, and removing them all removes that net. Accepted, because recovery
mode keeps wp-admin reachable from WP 5.2 on, and for a client site an unstyled
fallback is arguably worse than an outage you are told about. Sites that want
the net can keep one via the tfm_theme_cleanup_keep filter.

---

## 3.38.1 — Consent banner button layout and primary-button styling

Two rendering faults in the tracking-consent banner, both visible on
silbarsecurityfranchise.com and both affecting any site whose theme styles
buttons globally or uppercases their labels.

**The primary button lost its styling to the theme.** The base rule was
`.tfm-tc-btn` — a single class, which a theme rule such as `.elementor button`
outranks. The ghost variant has always been written as `#tfm-tc-root
.tfm-tc-btn-ghost`, so on those themes the ghost buttons kept our styling while
the primary button silently inherited the theme's: "Accept All" rendered as an
outlined pink button instead of the filled primary. The base rule is now
ID-scoped to match, with an explicit `.tfm-tc-btn-primary` rule alongside it so
the primary action is unambiguous even where a theme wins on some property we
have not anticipated. This is the likely cause of durafleet's unreadable
red-on-red third button as well — worth re-checking there.

**The third button wrapped to its own row.** The card layout capped at 420px,
leaving ~380px of usable width against roughly 456px needed for the three
default labels once a theme uppercases them in a condensed face. The card is
now 520px, button padding is tightened from 18px to 14px, and labels are
`white-space: nowrap` so they never break mid-word. Where wrapping is still
genuinely unavoidable — a much longer custom label — buttons now grow to fill
their row, so it reads as a deliberate stack rather than an orphaned last
button.

Diagnosed from a render of the live banner rather than from the stored label
text, which understates the width themes actually produce.

---

## 3.38.0 — never index thank-you / coming-soon / blank pages

- **New module `includes/page-noindex.php`.** Thank-you, coming-soon and leftover blank "new page" templates are now forced to `noindex, nofollow`. A fleet audit found **20 such pages still indexable across 12 live client sites** — thank-you pages leak conversion funnels into search results, and coming-soon pages get indexed before launch and then rank for the brand.
- **Why here and not Rank Math.** Rank Math is active on only 29 of 78 installs, and several affected sites either have it deactivated or have never had it. Activating an SEO plugin purely to set one flag would rewrite titles, meta descriptions, sitemaps and schema across a live client site — vastly more change than the problem justifies. The TFM plugin is already everywhere and auto-updates, so this covers current and future sites uniformly.
- **Three robots surfaces are hooked** — `wp_robots` (core), `rank_math/frontend/robots`, `wpseo_robots_array` (Yoast) — because whichever SEO plugin is active owns the output and the others never fire. Verified against a Rank Math site and a site with no SEO plugin at all.
- **Matching is deliberately conservative.** Slug-based (not title-based, so re-worded titles don't silently opt out), restricted to `is_singular('page')`, and `is_front_page()` is explicitly excluded so a homepage can never be deindexed by its slug. The base slug may carry only a known-safe suffix (`page`, `copy`, `download`, a number) — an open-ended wildcard would also swallow real content like `thank-you-note-blog-post-about-etiquette` or `coming-soon-blog-recap`, and wrongly deindexing a page that earns traffic costs far more than leaving one thank-you page indexed. 35 unit cases, including those negatives, pass; the tightened patterns still cover all 20 pages found.
- Overridable per page via `tfm_noindex_utility_page`, and per site via `tfm_noindex_slug_patterns` or `add_filter('tfm_noindex_utility_page','__return_false')`.
- Staging needed nothing — `dev-noindex.php` already forces `blog_public=0` across `*.tfmstaging.com`, which core honours on every page.

## 3.37.0 — block WhatConverts out of the box

- **WhatConverts added to the built-in blocked-services registry.** It was the only tracker still setting cookies before consent on sites that had the banner switched on: verified on three sites where every Google tag was correctly held back, yet `wc_visitor` (400 days), `wc_client` and `wc_client_current` were still written on a cold visit with no interaction.
- It evaded the registry because it ships from a **randomised CloudFront hostname** — deliberately, to get past ad blockers — which also means no cookie scanner flags it. Across the sites we manage the hostname is shared and only the numeric script id differs, so it can be matched directly: `ksrndkehqnwntyxlhgto.com` and the vendor's stable backend `iconnode.com`, plus the inline `$wc_leads` bootstrap as a fallback if the CDN hostname ever rotates.
- Previously this needed a hand-entered custom pattern on every site, which meant the fleet rollout would have silently left the most privacy-significant tracker running. Now it is blocked wherever consent is enabled, with no per-site configuration.

## 3.36.2 — acceptance Yes/No has a settings toggle

- **Added a checkbox** at *TFM Custom Functions → General → "Form Acceptance Yes/No"*, so the feature can be switched on per site from the admin rather than only by wp-cli. The `tfm_form_acceptance_enabled` option still works as an equivalent, so it can be flipped in a sweep without loading the UI, and the `tfm_form_acceptance_values` filter still overrides both.

## 3.36.1 — acceptance Yes/No is opt-in per site

- **Now off by default.** 3.36.0 applied it fleet-wide, which changes the wording of client notification emails on every site with an acceptance field — not something to impose on ~78 sites for one client's request. Enable where it's wanted with `wp option update tfm_form_acceptance_enabled 1`, or force it in code via the existing `tfm_form_acceptance_values` filter.
- Enabled on buildwithcirclek.com, which is what prompted it.

## 3.36.0 — Elementor Forms report acceptance checkboxes as Yes/No

- **An unchecked consent checkbox now says "No" instead of nothing.** An unchecked HTML checkbox submits no value, so Elementor had nothing to render: the field appeared in the notification email with its label and a blank value, and `[field id="..."]` resolved to an empty string. An unchecked opt-in was therefore indistinguishable from a broken form — which matters when the checkbox is the record of consent.
- Hooks `elementor_pro/forms/process`, which fires at the end of `Form_Record::process_fields()` and so before any action (email, webhook, save-to-database) reads the record. Elementor's own Upload field uses the same hook to populate values, so this is the supported place to do it. `Form_Record::set_fields()` seeds every declared field with an empty value, which is why an unchecked acceptance field is already present in the record and can simply be filled in.
- Applies to **every** submit action, not just email — the database entry and any webhook payload get the explicit value too.
- Filterable: `tfm_form_acceptance_values` (return false to disable per site) and `tfm_form_acceptance_labels` (change the wording, e.g. "Opted in"/"Declined").

Raised by a client on buildwithcirclek.com, whose Opt-Out checkboxes are optional and so can legitimately be left unticked. Adding a field ID and dropping `[field id="..."]` into the email body — the obvious fix — can't work, because the problem is the absent value rather than the missing reference.

## 3.35.0 — tidy orphaned options

- **One-time cleanup deletes options left behind** by the legacy cookie-consent removal (3.33.0) and earlier absorptions: `tfm_cookie_consent_settings`, `tfm_cookie_consent_activated`, `tfm_absorbed_cleanup`, and the handover header-scan caches. Harmless if already gone; just keeps each site's options table clean.

## 3.34.0 — staged / canary auto-updates

- **Auto-update now honors an optional fleet rollout policy** served by the relay (`/api/rollout`), so a release doesn't have to hit all ~78 sites at once. Pin the fleet at a version (`hold_at`), update a **canary** site or two by hand and verify on the dashboard, then lift the hold to release to everyone. Canary hosts always take the latest. It **fails open** — if the relay is unreachable, normal auto-update proceeds, so a relay outage can never freeze the fleet's updates. Policy is cached ~30 min per site; overridable via `TFM_ROLLOUT_URL`.

## 3.33.0 — remove the legacy cookie-consent module

- **Deleted the superseded cookie-consent module** (`includes/cookie-consent.php` + `includes/cookie-consent/`, 11 files, ~4,600 lines). TFM Tracking Consent (3.26.0) replaced it with real prior-consent blocking, Consent Mode v2, and consent receipts. Removal was **gated on the fleet reporting zero sites still using the legacy system** — confirmed via the heartbeat (`cookie_consent.system`): 0 legacy across all reporting sites. Also removed the now-dead pieces: the legacy branch in `tfm_heartbeat_cookie_consent_state()`, the `tfm_tracking_consent_conflict_notice()` admin warning, and the one-time `tfm_cookie_consent_default_off()` migration (every site is long past it). The standalone-plugin file-cleanup for the external "TFM Cookie Consent" plugin is unaffected and stays.

## 3.32.0 — custom cookie block-patterns can carry a display label

- **Custom block patterns now accept an optional label** so custom-blocked vendors appear in the `[tfm_cookie_declaration]` table. Format is now `pattern|category` **or** `pattern|category|Label` — the label is what shows in the declaration (e.g. `widget.example.com|advertising|Acme Widget`). Previously a site relying on custom rules published an incomplete declaration because custom patterns had no display name. Existing two-field lines keep working unchanged; the blocking map still uses only pattern + category.

## 3.31.0 — report update health to the fleet dashboard

- **The heartbeat now reports why a site might be stuck behind:** whether auto-update is enabled, and whether a GitHub token is set (a leftover token 401s against the public repo and silently blocks update checks — the likely cause of a site being stranded on an old version). The fleet dashboard gains an **"Updates"** column (Auto / Auto off / Token set / —), an **"Update issues"** count, and a matching filter, so a stranded site is flagged at a glance instead of found by accident.

## 3.30.0 — paginate the full activity-log history

- **The activity log viewer now pages through all recorded history**, not just the most recent window. Added server-side **Newer / Older** navigation with a running total ("Showing X–Y of Z events"), backed by a new `count_logs()` on the logger (streams line-by-line, low memory). Within each window, DataTables still provides its own paging, search, filter, and sort. Window size stays filterable via `tfm_activity_log_view_limit` (default 1000). Replaces the old fixed "most recent 500/1000 only" behavior.

## 3.29.0 — purge the existing failed-login backlog from the activity log

- **One-time cleanup strips the existing `user_login_failed` entries from the activity-log files.** 3.28.0 stopped writing new ones, but the historical spam still filled the files and dominated the recent view until it aged out. This rewrites each monthly log file keeping only the real events, so the log shows meaningful accountability history immediately. Only touches a file that actually contains failed-login entries; other entries and the file format are preserved. Combined with the 500 → 1000 viewer limit from 3.28.0, far more real activity is now visible at once.

## 3.28.0 — stop logging failed logins (they were flooding the activity log)

- **Failed logins are no longer written to the activity log.** They're constant automated bot traffic on every WordPress site, and because the log viewer shows a capped window of recent entries, failed-login spam was crowding out the real accountability events the log exists for — leaving only ~a day of useful history. Removing them restores days/weeks of real activity. (They were already dropped from ClickUp alerts in 3.25.0; this does the same for the on-site log.) Re-enable per-site with `add_filter('tfm_log_failed_logins', '__return_true')`. Failed logins remain the job of a dedicated security plugin (e.g. Wordfence).
- **Activity-log viewer raised from 500 to 1000 entries** (filterable via `tfm_activity_log_view_limit`), for more history at a glance now that the noise is gone.

## 3.27.0 — heartbeat every 20 minutes instead of 10

The relay's datastore (Upstash) bills per command and has a 500,000/month
ceiling on its plan. Fleet usage reached 885,000 and Upstash began rejecting
requests, which took the dashboard and the down-alerting offline. Across the
fleet the heartbeat was the single largest consumer.

- **Heartbeat interval 10 min -> 20 min.** Halves the plugin's share of the
  budget. Freshness costs little: up/down is decided by the relay's direct ping,
  not by the heartbeat, and a site is only declared down after 45 minutes
  without contact — so a 20-minute heartbeat still gives two chances inside that
  window. This reverses the 3.19.2 change, which lowered it to 10 minutes for
  fresher "last seen" before the per-command cost was understood.
- **Interval is now filterable** via `tfm_heartbeat_interval` (seconds), clamped
  between 5 and 45 minutes so a site can't be set to hammer the relay or drift
  past the down threshold.
- The schedule was renamed `tfm_ten_minutes` -> `tfm_heartbeat`; the old
  definition is retained so sites still holding an event on it stay valid until
  the migration moves them across on the next `init`.

Relay-side changes made alongside this (see tfm-alert-relay): the dashboard now
fetches all sites in one `MGET` rather than one `GET` each and refreshes every
5 minutes rather than 60 seconds, the heartbeat endpoint only writes set
membership on first contact, and the monitor polls every 5 minutes instead of 2.
Combined projection: ~2,082K commands/month down to ~214K.

## 3.26.1 — "Do Not Sell or Share" is now an actual opt-out

- **`[tfm_do_not_sell]` opts the visitor out in one click.** It previously emitted the same `data-tfm-tc-action="preferences"` as `[tfm_consent_link]`, so both links merely opened the preferences panel — identical behaviour with a different label. The `tfm-tc-dns` class it added had no JavaScript and no CSS behind it, and the docblock's claim that it "opens preferences with advertising highlighted" was never implemented. An opt-out link that requires opening a panel, finding a toggle and saving is more steps than it should be. It now withdraws the Advertising and Personalization categories directly — the ones that constitute a sale or share — and preserves whatever the visitor already chose for Analytics and Functional, which are business purposes rather than a sale. Pass `mode="preferences"` for the old behaviour.
- **Added a confirmation toast.** The link usually lives in a footer with no panel open, and `decide()` ends by hiding the banner, so clicking it previously produced no visible feedback at all. The confirmation is `role="status"` with `aria-live="polite"`, and honours `prefers-reduced-motion`.
- **`do_not_sell` added to the consent-receipt allow-list.** The REST endpoint validates the action against a fixed list, so opt-out receipts would have been rejected with a 400 and lost. The `action` column is `VARCHAR(20)`, so the value fits.

## 3.26.0 — absorb TFM Tracking Consent; fix the old consent module

Started as an enforcement layer bolted onto the existing cookie-consent module. On finding that a separate standalone plugin — **TFM Tracking Consent 1.0.0**, live on ivykidsfranchise.com — already solved the same problem better, that work was discarded and the standalone absorbed instead. Comparison notes are at the bottom.

### Absorbed: TFM Tracking Consent

Now lives under `includes/tracking-consent/`, loaded by `includes/tracking-consent.php`, using the same `tfm_handover_absorbed_plugin()` handover as cookie-consent and press-releases. Option name (`tfm_tc_settings`), class names and text domain are preserved, so a site running the standalone keeps its configuration and simply stops loading the separate plugin.

What it does that the old module never did:

- **Three-layer prior-consent blocking.** Server-side tag rewrite to `type="text/plain"` with `src` moved to `data-tfm-tc-src`, a `document.createElement` gate that catches trackers injected at runtime by other scripts, and a MutationObserver fallback. The `createElement` gate matters on these sites: a server-side rewrite alone cannot stop an Elementor video widget building a YouTube player after page load.
- **Cache-safe by construction.** Blocking is identical for every visitor and unblocking happens in the browser, so page caches stay correct. Verified live on ivykidsfranchise.com behind NitroPack.
- **Google Consent Mode v2** with all six storage signals plus `wait_for_update`, reading the consent cookie so returning visitors get correct defaults without a denied-then-granted flicker. GTM can run strict (container never loads pre-consent) or in Consent Mode.
- **26-service built-in registry** plus per-site `needle|category` patterns for vendors served from rotating hostnames.
- **Consent receipts** — action, categories, consent version, salted one-way IP hash (raw IPs never stored), truncated user agent. Rate-limited REST endpoint, admin viewer, CSV export.
- **Shortcodes**: `[tfm_consent_button]`, `[tfm_consent_link]`, `[tfm_do_not_sell]` (CCPA/CPRA), `[tfm_cookie_declaration]` (auto-generated category/service table for privacy policies).
- **Global Privacy Control** honoured as an opt-out; five categories; accessible dialog with focus management; Elementor Pro template support.

Ported in from the discarded work, being the only two things it did better:

- **`url_passthrough` is now a setting.** It was hardcoded `false`. When on, ad click IDs survive between pages while storage is denied, so conversion measurement degrades instead of vanishing. Off by default — it rewrites outbound links.
- **Optional region scoping** for the denied default (`GB,DE,FR`). Empty means deny worldwide, which stays the default because US state laws expect it.

### Fixed in the old cookie-consent module

It is now deprecated in favour of the above, but two real bugs are fixed since 30 sites still hold its option:

- **Fatal JavaScript syntax error.** `add_cookie_blocking_script_early()` opened an `else {` that was never closed, so the whole inline blocking script failed to parse with "Unexpected end of input" and the `document.cookie` override was **never installed on any site** since it shipped. Verified in a headless browser against a live site: `getOwnPropertyDescriptor(document,'cookie')` returned undefined and no TFM blocking log appeared.
- **Settings silently wiped on save.** `sanitize_settings()` rebuilt the array from scratch and returned only keys it knew about, destroying anything else on every save. Same class of bug as the 3.12.11 News regression. Now starts from the stored option, still forcing checkboxes to `false` when absent since unchecked boxes are never POSTed.
- Removed two `console.log` calls that ran on every page load regardless of debug mode.

An admin notice warns if both consent systems are enabled at once.

### Fleet visibility

- **Heartbeat reports consent state** in a `cookie_consent` block: `system` (`tracking`/`cookie`/`none`), `banner`, `consent_mode`, `prior_blocking`, `block_iframes`, `respect_gpc`, `receipts`, a `patterns` count, and a derived `enforcing`. Tracking Consent wins when enabled, otherwise the legacy module is reported, so sites mid-migration read accurately. Booleans and counts only — never banner copy or pattern hostnames, matching the `custom_scripts` rule. The relay recomputes `enforcing` rather than trusting it.
- The fleet monitor gained a Consent column, a "Consent not enforced" stat and filter (see tfm-alert-relay).

### Upgrade behaviour

**This release changes nothing on any live site.** Tracking Consent ships disabled: the standalone defaulted to `enabled => 1` because activating it was itself the opt-in, but absorbed it arrives everywhere at once, so it is forced off unless the site was migrated from an active standalone (provenance in `tfm_tc_activated`). There is no migration routine for the old module either — with its enforcement keys absent, every check already reads as off.

The one real behaviour change is on sites that already had the **old** banner enabled: its cookie blocking will start working where it previously failed silently. Currently that is zero sites on the VPS — a wp-cli sweep of all 33 WordPress installs found the old banner off everywhere.

## 3.25.0 — stop alerting failed logins to ClickUp
- **Failed logins no longer create ClickUp alerts.** They're constant automated bot traffic on every WordPress site, so the volume was overwhelming and useless as a signal. Removed `user_login_failed` from the alerted actions (still recorded in the activity log; re-add per-site via the `tfm_alert_actions` filter if ever needed). The relay also mutes it as a backstop, so the noise stopped fleet-wide immediately.

## 3.24.0 — force dev sites to noindex
- **Development sites can never be indexed.** Any `tfmstaging.com` subdomain (or the apex) now has search-engine indexing forced **off** and locked — WordPress behaves as noindex regardless of the stored setting, and Settings → Reading can't re-enable it. The stored value is normalized to 0 too (so Plesk, the settings screen, and the heartbeat all agree), with an explanatory notice on the Reading screen. Live sites are unaffected. Detection is overridable via the `tfm_is_dev_site` filter.

## 3.23.0 — report search-engine indexing state to the fleet dashboard
- **The heartbeat now reports whether search-engine indexing is on** (WordPress Settings → Reading → "Discourage search engines", i.e. the `blog_public` option — the same thing Plesk shows). The fleet dashboard gains an **"Index"** column (On / Off / — for not-yet-reporting), a **count of sites with indexing off**, and an **"Indexing off" filter** — so a live site accidentally left non-indexable (noindex) is easy to spot. Staging sites are expected to show Off; the value is for eyeballing production sites.

## 3.22.0 — SCF fleet visibility, ping-based up/down, name-display fix
- **Heartbeat now reports whether Secure Custom Fields / ACF is active**, so the fleet dashboard can show an "SCF active" column, count, and filter — a checklist of where SCF can still be removed (now that Press Releases no longer need it).
- **Site name is sent decoded**, fixing names with apostrophes or ampersands that showed as raw HTML entities (e.g. `&#039;`) on the dashboard. The dashboard also decodes defensively, so existing entries display correctly right away.
- **Up/down is now decided by directly pinging each site** (relay change), not by whether the site phoned home. A ping is authoritative and doesn't depend on the site getting traffic, so status is far more reliable; a site is only flagged down after consecutive failed pings, and "last seen" reflects the last successful contact.

## 3.21.0 — press releases no longer require Secure Custom Fields
- **Made SCF/ACF optional for Press Releases** (it was the *only* feature in the plugin using it, and only for four simple fields: external URL, source name, release date, featured flag).
  - The Elementor "Press Release Grid" widget now reads those fields with `get_post_meta()` (ACF/SCF already stored them there under the same keys), so it renders **with or without SCF installed**.
  - Added a **native meta box** for editing the fields that appears **only when SCF is not active** — when SCF is present, its field group is used instead, so there's no duplicate box.
  - Data is preserved exactly: same meta keys, dates stored in ACF's `Ymd` format, so existing press releases, sort order, and templates are unchanged — and **SCF can now be uninstalled fleet-wide** without breaking press releases. No full SCF rebuild.

## 3.20.0 — cookie consent inactive by default
- **The cookie-consent banner is now off by default.** Earlier builds seeded it **on** for every install, so sites that never used cookie consent got a banner. Now it's enabled only where the site actually used it: when the absorb handover deactivates an **active** standalone "TFM Cookie Consent", it records provenance and keeps the banner on; every other install defaults to off. A one-time migration turns the banner off on any site that was only auto-enabled by the old default (sites with provenance are preserved). It can still be enabled per-site from the plugin settings. _Rule: off by default, but if it was active in the old standalone plugin it stays active._

## 3.19.2 — fresher "last seen" on low-traffic sites
- **Heartbeat interval tightened to 10 minutes** (was 15), and existing sites are migrated off the old 15-minute schedule automatically.
- Paired with a relay change (the fleet monitor now nudges every site each run, every ~5 min, which wakes its wp-cron), so a site's "last seen" stays within roughly 15 minutes **even with zero visitor traffic** — previously an idle staging site could show "45+ min ago" because WordPress cron only runs on a page visit. Real-traffic sites were always fine; this fixes the idle case.

## 3.19.1 — remove absorbed standalones that were already deactivated
- **Fixed:** the file cleanup only removed absorbed standalones that were *active* at update time (via the handover). A copy that had already been **deactivated** before the update — commonly TFM Cookie Consent — was left on disk. Cleanup now removes any **installed-but-inactive** copy of an absorbed plugin (Press Release Manager, TFM Cookie Consent), identified by folder/file name or declared plugin name. It stays conservative: it never deletes an active plugin, uses direct filesystem access only (defers otherwise, never prompting for credentials), and is gated by a plugins-directory signature so it isn't a per-request cost.

## 3.19.0 — begin retiring the custom-scripts feature
_Phase 1 of sunsetting the plugin's custom head/footer scripts in favor of Elementor's Custom Code area. Nothing breaks — existing code keeps running; new input is frozen; a migration checklist is added._
- **Custom head/footer scripts are now frozen.** Existing scripts still render exactly as before, but the fields are **read-only** — no new or edited code can be saved. This is enforced **server-side** (the save handler only ever keeps the current value or clears it), not just in the UI, so it can't be bypassed by posting directly. The tab shows a "Deprecated" notice pointing to Elementor &rarr; Custom Code.
- **Removal is allowed.** Each field has a **Remove** checkbox so a site's code can be cleared once it's been migrated.
- **Fleet migration checklist.** The heartbeat now reports whether a site still has custom scripts and their total size — **metadata only; the code itself never leaves the site** (it can contain secrets). The dashboard shows a **"Custom code"** column, a count of sites still to migrate, and a "Needs migration" filter, so the rollout can be tracked to zero. Once no site reports custom code, the feature can be removed entirely (a later release).

## 3.18.2 — hands-off updates & absorbed-plugin file cleanup
- **Background auto-updates for the plugin.** TFM Custom Functions now updates itself on WordPress's own schedule, so a published release rolls out across the fleet within hours with no per-site action. Pull-based (each site fetches from the TFM repo over HTTPS) — it adds no inbound endpoint or new attack surface. On by default; opt out on a specific site with `define('TFM_DISABLE_AUTO_UPDATE', true);` or the `tfm_enable_auto_update` filter.
- **Absorbed standalones are now fully removed, not just deactivated.** After the handover deactivates an absorbed standalone (Press Release Manager / TFM Cookie Consent), the plugin deletes its leftover files too. Conservative by design: it only ever deletes plugins TFM itself queued during handover and only once they're inactive, it never scans or guesses, it defers silently if the host filesystem isn't directly writable, and the removal is recorded in the activity log.

## 3.18.1 — robust absorbed-plugin handover
- **Fixed the absorbed-plugin handover missing some installs.** The deactivation of the now-absorbed standalones (Press Release Manager, TFM Cookie Consent) matched only one exact main-file name, so sites that packaged the plugin under a different folder/file name kept the standalone active (risking a class/CPT redeclaration and a confusing "still active" state). Matching is now loose: it normalizes folder/file names (case, spaces, underscores, `.php`) **and** falls back to matching the plugin's declared "Plugin Name" header — so it catches every packaging variant across the fleet, and also clears stale/ghost entries whose files are gone. The header scan is cached against the active-plugins list so it isn't a per-request cost. (Found during the staged 3.18.0 rollout on staging.)

## 3.18.0 — fleet alerting, heartbeat & health dashboard
- **ClickUp alerts for critical events.** The plugin sends critical activity-log events (plugin activate/deactivate/delete, role change, user delete, failed logins, permanent delete, core update) to a central ClickUp "Site Alerts" list via a TFM relay — non-blocking, throttled (1 per event+actor per 5 min). No credential lives on any site (the ClickUp token stays at the relay).
- **Heartbeat + fleet auto-discovery.** Each site checks in every 15 min (wp-cron) with its version/health info; the relay records it, so the fleet self-registers — no manually maintained site list.
- **Site-down + recovery alerts.** A relay cron (every 5 min) flags sites that stop checking in (no heartbeat for 45 min, confirmed by a direct request) → "site down" ClickUp task; a "recovered" task when they return. (Detecting downtime must be external — a down site can't report itself — so it watches for missing heartbeats.)
- **Fleet dashboard.** A relay page lists every site with its plugin/PHP/WP version, last-seen, and up/down status.
- The relay is a small Vercel service in its own repo (`TopFireMedia/tfm-alert-relay`). The plugin only needs the relay URL (baked-in default, overridable via `TFM_ALERT_RELAY_URL`).

## 3.17.0 — absorb the team plugins (Press Releases + Cookie Consent)
- **Merged two standalone TFM plugins into TFM Custom Functions** (fewer plugins to maintain per site):
  - **Press Release Manager** → `includes/press-releases.php` + the "Press Release Grid" Elementor widget. Preserves the `press_release` CPT, its ACF/SCF fields, and the widget name (`press_release_grid`), so existing press releases and Elementor pages are unchanged.
  - **TFM Cookie Consent** → `includes/cookie-consent/` (classes + assets) + a `includes/cookie-consent.php` bootstrap. Preserves the `tfm_cookie_consent_settings` option and class names, so existing configuration is unchanged. Removed debug `error_log` noise.
- **Safe fleet handover:** when TFM updates, if a now-absorbed standalone is still active, TFM stays dormant that request and automatically deactivates it (fleet-wide, incl. sites with no login access), then takes over on the next load — no class-redeclaration fatal. Verified on the local site clone with both standalones active.
- **Secure Custom Fields is intentionally NOT bundled** — it's a large (25 MB) third-party plugin, so it stays a standalone dependency; the absorbed plugins use it for their fields.

## 3.16.0 — modularize the monolith
- Split the 3,674-line `topfiremedia.php` into a thin bootstrap (~285 lines) plus focused includes: `settings.php`, `shortcodes.php`, `sitemap.php`, `frontend-scripts.php`, `svg-uploads.php`, `news.php`, `revisions.php`, `upgrades.php`, `admin.php`, `optimizations.php`, `login-branding.php`. Code moved verbatim (no logic change); verified on a full local clone (site renders identically, shortcodes/logging/admin all work, no fatals, no duplicate functions).
- **Restored the `disable_emojis` feature.** It had been stored as a single commented-out one-line blob, so the setting did nothing; it's now proper code in `optimizations.php` and actually strips the WordPress emoji scripts/styles when the setting is enabled (verified live).


## 3.15.0 — security, efficiency & phone-formatting batch
_Batched release (tested together to avoid many separate fleet updates; validated on a full local site clone)._

**Security**
- **Fixed stored-XSS via SVG uploads.** SVG mime restricted to `unfiltered_html` users; new `TFM_SVG_Sanitizer` strips `<script>`, event handlers, `<foreignObject>`, external entities (XXE), and script/data URIs from every uploaded SVG (payload-tested); unsafe files rejected. Added `wp_check_filetype_and_ext` handling so legitimate SVGs still upload.
- **Removed the `[financial_test]` debug shortcode**, which printed the franchise financials array on the front end.
- **Login-logo URL now safely quoted** in its CSS `url()` context.

**Phone formatting**
- The formatter now handles **every** `input[type="tel"]`, not just recognized form builders (Elementor Pro / Gravity / CF7).
- A one-time upgrade **auto-removes the redundant manual "format all tel inputs" script** across all installs — surgical (only that script block; other custom scripts preserved), recorded in the activity log, opt-out via `define('TFM_KEEP_LEGACY_PHONE_SCRIPTS', true)`.

**Performance / efficiency**
- Font Awesome + phone-formatter now toggleable (default on); deferral filter registered only when enabled; `window.tfmPhoneNumber` printed only when a phone is set (_note: `undefined` instead of a placeholder on unconfigured sites_); sitemap debug-page cache fix + query tuning; updater uses the version constant; debounced `video-defer.js` / `phone-formatter.js` observers; dead-code cleanup.

## 3.14.2 — Activity-logging rebuild (accountability)
- **Rebuilt the activity log to reliably record who did what.**
  - Captures the real acting user on every event; non-interactive actions labeled `cron`/`wp-cli`/`rest`/`unauthenticated` instead of a blank user. Login events attributed to the logging-in user.
  - Full event coverage: logins, failed logins, logouts, registrations, profile/role changes, user deletion; publish/edit/status/trash/delete across all post types (autosaves/revisions skipped, changed fields recorded); **Elementor** edits; media; comments; plugin activate/deactivate/delete; theme switch; plugin/theme/core updates; security-relevant option changes (allowlist).
  - Real severity filtering via a working Log Level setting (All / Important / Critical); severity stored per entry.
  - Removed the log-noise firehose; on by default with a one-time upgrade that enables it on existing installs.
  - Viewer shows newest activity first (was capped at the oldest 500 entries), never renders a blank actor, and adds a Log Level selector.
  - Reviewed (independent adversarial pass), `php -l` clean, staging-tested.

## 3.13.1 — Update-channel verification
- Corrected code comments now that the default update source is a public repo. Used as the differential test that proved sites pull updates from the TFM-owned repo.

## 3.13.0 — Security + update-source migration
- **Removed a hardcoded GitHub token** from the updater (was present in source and git history); the token is now read from a `TFM_GITHUB_TOKEN` wp-config constant or the settings option, never hardcoded.
- **Removed `debug_update_checker()`**, which made a synchronous, uncached GitHub API request on every wp-admin page load and used none of the results.
- **Added a per-request cache to `tfm_load_settings()`** (was rebuilding a ~55-key defaults array on ~45 calls per request).
- **Made the update source configurable** — repo URL and branch overridable via `TFM_UPDATE_REPO`/`TFM_UPDATE_BRANCH` constants or filters.
- **Repointed the default update source** to the Top Fire Media-owned public repo (`TopFireMedia/tfm-plugin`); delivered through the previous repo as the migration release so all sites move onto the TFM channel automatically.

## 3.12.11 — Baseline
- Starting point before this engagement.
