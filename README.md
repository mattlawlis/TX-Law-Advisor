# TX Law Advisor

Production-grade WordPress plugin for `txlawadvisor.com`, developed by Lawless Media Ltd.

This plugin provides a Texas attorney directory with map-first browsing, verified firm profiles, site-native reviews, Stripe subscriptions, and a full front-end onboarding flow for attorneys — all scoped exclusively to Texas.

---

## What's Inside

| Layer | Technology |
|---|---|
| **Map** | Google Maps JS API (weekly channel) + `@googlemaps/markerclusterer` |
| **Map style** | Custom pastel / yellow-highway style applied to all directory and profile maps |
| **Cluster pins** | Brand `map-pin.png` with a white numeric label overlay |
| **Directory UI** | REST-driven paginated list + practice-area chip cards (no star ratings in grid) |
| **Attorney profiles** | Featured image + `logo_attachment_id` meta, TinyMCE bio editor, front-end photo upload |
| **Subscriptions** | Stripe Checkout (monthly + optional annual billing), tiered plans (Standard / Pro Spotlight) |
| **Reviews** | WP comment type `txla_review`, 1–5 stars, one per reviewer, cached aggregates |
| **SEO** | Custom titles, meta descriptions, Open Graph + Twitter Card, BreadcrumbList JSON-LD, XML sitemap filters |
| **Theme** | `tx-law-advisor-theme` child-ish theme — hero video, Google Maps, typography, responsive nav |

---

## Requirements

- WordPress 6.4+
- PHP 8.0+
- Composer (for Stripe SDK)

---

## Installation

1. Copy the plugin folder into `wp-content/plugins/tx-law-advisor/`.
2. Run `composer install` inside the plugin directory to install `stripe/stripe-php`.
3. Activate the plugin in WordPress admin.
4. Install and activate the `tx-law-advisor-theme` found in `tx-law-advisor-theme/`.
5. Visit **TX Law Advisor → Settings** and configure Stripe keys, pricing, Google Maps API key, and email templates.
6. Create the four required pages (see table below) and assign them in **Settings → General**.
7. Set your primary navigation in **Appearance → Menus** — assign a menu to the **Primary Navigation** location.

---

## Core Architecture

### Content model

- CPT: `txla_attorney` — each attorney / firm profile
- CPT: `txla_ad` — ad inventory slots
- Taxonomy: `txla_practice_area` — filterable in the directory and on profile pages

### Attorney photos

Photos are resolved in priority order:

1. `logo_attachment_id` meta → attachment URL (WP Media Library entry)
2. WordPress Featured Image (post thumbnail)
3. Importer `logo` seed URL (remote)

When a front-end upload via the Edit Profile form succeeds, both `logo_attachment_id` and the WP Featured Image are updated in sync so the admin and front end always agree.

Directory cards and map popups show a placeholder avatar (`attorney-avatar.png`) when no photo is available. The single profile page shows no image when there is no photo.

### Claims and permissions

- Public imported profiles are read-only.
- Attorneys register, find their listing, and submit a claim with credential uploads.
- Admin approves or rejects the claim in **TX Law Advisor → Claims**.
- A valid active subscription (`subscription_status = active`) is required before editing or recategorization.
- Purchases are blocked until claim approval.
- Featured and ad purchases remain pending until an admin activates them.

### Tiered subscriptions

| Tier | Default price |
|---|---|
| Standard | $30 / month ($300 / year) |
| Pro Spotlight | $99 / month ($990 / year) |

Pro Spotlight includes permanent Featured placement, priority sort, and Board-Certified badge surface.

### Reviews

- WordPress comments with `comment_type=txla_review`
- 1–5 star ratings; one review per reviewer per attorney (enforced by hash)
- Caches `local_avg_rating` and `local_rating_count` on the post
- Keeps imported Google metrics separate as `seed_rating` and `seed_reviews`
- Optional auto-approve, moderation queue

### Stripe

- Official Stripe PHP SDK (via Composer)
- Stripe Checkout for subscriptions and one-time payments
- Webhook events handled:
  - `checkout.session.completed`
  - `customer.subscription.updated`
  - `customer.subscription.deleted`
  - `invoice.payment_succeeded`
  - `invoice.payment_failed`

---

## Admin Areas

**TX Law Advisor** adds the following menu items:

| Page | Purpose |
|---|---|
| Dashboard | At-a-glance stats |
| Attorneys | Browse, filter, and manage all attorney posts |
| Claims | Review and approve / reject attorney claims |
| Inquiries | Browse contact-form submissions from prospective clients |
| Review Reports | Triage queue for visitor-reported reviews (mark reviewed / dismiss / unapprove the underlying comment) |
| Import | Upload and run the Outscraper CSV importer |
| Settings | All plugin options (Stripe, Turnstile, email verification, review moderation, email templates, SEO defaults, maps key, pricing) |

---

## Frontend

### Shortcodes

**Directory:**

```
[txla_directory]
[txla_directory practice_area="criminal-defense" title="Criminal Defense Attorneys"]
[txla_featured_attorneys limit="6"]
```

**Account & onboarding:**

```
[txla_login]
[txla_register]
[txla_account_dashboard]
[txla_claim_search]
```

**Q&A and messaging:**

```
[txla_qa_index]      Legal Topics & Q&A landing — auto-provisioned at /legal-questions/
[txla_qa_ask]        Anonymous "ask a question" form — auto-provisioned at /ask-a-lawyer/
[txla_messages]      Per-user inbox + thread reader — auto-provisioned at /messages/
```

### Required pages

After activating, create four pages and assign them in **TX Law Advisor → Settings → General**:

| Page | Shortcode |
|---|---|
| Account | `[txla_account_dashboard]` |
| Login | `[txla_login]` |
| Register | `[txla_register]` |
| Claim | `[txla_claim_search]` (optional — defaults to account page) |

The Q&A landing, ask-a-question, and messaging inbox pages are **auto-provisioned** on activation/upgrade and pinned in `Settings.qa_index_page_id`, `qa_ask_page_id`, and `messages_page_id`.

### Onboarding flow

The registration page presents two account types:

- **Normal account** — given the new `txla_member` role; can ask questions, leave reviews, and message subscribed attorneys.
- **Attorney account** — keeps the existing claim → verify → subscribe flow.

City and state are mandatory at registration for both account types and stored under `txla_city` / `txla_state` user meta. State defaults to **TX** to match the directory's primary audience.

For attorneys:

1. Visitor self-registers via `[txla_register]` (free). The form is gated by **Cloudflare Turnstile** before any account is created.
2. A confirmation email goes out with a one-time `?txla_verify_email=…&txla_uid=…` link. The new user can't sign in until they click it.
3. After confirming, they land on `[txla_account_dashboard]` where the next-step wizard prompts them to find their firm.
4. They search via the embedded claim widget and submit credentials on the firm profile.
5. Admin approves the claim in **TX Law Advisor → Claims**. User is promoted to the `txla_attorney_owner` role.
6. Dashboard now prompts them to start a subscription via Stripe Checkout.
7. Once `subscription_status === 'active'` and the claim is approved, profile editing unlocks (`TXLA_Utils::user_can_manage_profile()`).
8. Subscribers get a **Manage Billing in Stripe** button that opens the Stripe Customer Portal.

### Auth security

- **Cloudflare Turnstile** widget is rendered into both `[txla_login]` and `[txla_register]`. Tokens are server-verified against Cloudflare before any account is created or signed in. Configurable in **Settings → Security & Verification**.
- **Email verification** can be required for new self-serve registrants. Users get a tokenized link (hashed at rest, 48h TTL, single-use). Sign-in attempts on unverified accounts return a recoverable `txla_email_unverified` error so the front-end can offer "resend verification email".
- Legacy / wp-admin-created accounts are grandfathered in (treated as verified) so the gate only affects accounts that came through `[txla_register]`.

### Front-end profile editing

Claimed + subscribed attorneys can edit from their public profile page (`single-txla_attorney.php`):

- **Bio** — TinyMCE rich-text editor (teeny toolbar: paragraphs, bold/italic, lists, links)
- **Profile photo** — file input; uploads via multipart `FormData` to `POST /txla/v1/profile`. On success, both `logo_attachment_id` meta and the WP Featured Image are updated
- **Phone, website, practice areas** — standard fields saved via the same endpoint
- **Claim & Billing card** — only visible on the public profile to the verified claimant or a WP admin. Other visitors see either a "Claim This Profile" call-to-action (when the listing is unclaimed/rejected) or nothing at all.

### Reviews & moderation

- Visitors leave star-rated reviews via the form on the profile page (logged-in or guest).
- Approved attorneys with an **active subscription or Featured purchase** can post a single verified response under each review (`POST /reviews/{id}/reply`). Responses render with a "Verified firm response" badge.
- Anyone — signed in or not — can **report** a review with a structured reason (Spam, Fake, Inappropriate language, Harassment, Hate speech, Misinformation, Conflict of interest, Privacy violation, Off-topic, Other) plus optional context. Reports are throttled per IP and queued for moderation in **TX Law Advisor → Review Reports**, which also offers a one-click "Remove Review" action that unapproves the comment and rebuilds the firm's review aggregates.

---

## Q&A System

Avvo-style legal Q&A with anonymous question authoring and subscriber-only attorney answers.

### Topics

- Hierarchical taxonomy `txla_legal_topic` seeded on activation from `TXLA_Utils::legal_topic_seed()` (Family Law → Divorce / Custody / etc., Criminal Defense, Personal Injury, Business, Real Estate, Employment, Bankruptcy, Immigration, Wills & Estates, Tax, Civil Rights, IP, Internet, Education, General).
- Each topic carries a keyword bag used by `TXLA_Utils::autocategorize_question()` for keyword-score-based auto-categorization when the asker doesn't pick one manually. Manual selections always win.

### Ask flow

1. Visitor (logged in or not) submits via `[txla_qa_ask]` → `POST /txla/v1/qa/questions`. Email is required for anonymous askers; logged-in users default to their account email.
2. Question is published as a `txla_question` post with `post_author=0` so theme code can never accidentally surface the asker's identity.
3. The asker receives a confirmation email; if they were anonymous, the success state shows a "Create an account to manage your questions" CTA pointing at `[txla_register]`.
4. Subscribed attorneys can post answers from the single-question template via `POST /txla/v1/qa/questions/{id}/answer`. Answers store `txla_attorney_id` comment meta so the public profile card (headshot, firm, practice areas, address, phone) can be hydrated from the linked attorney post.
5. The asker receives a second email when the first attorney response lands.

### Eligibility

`TXLA_Utils::attorney_has_active_engagement($post_id, $user_id)` is the single gate for all premium engagement features (review replies, Q&A answers, messaging replies, endorsements). It returns true when the attorney profile is approved and the subscription is active OR they hold an active Featured purchase.

---

## Direct Messaging

Consumer ↔ attorney messaging stored in `wp_txla_messages`. Threads are deterministic per `(consumer_user_id, attorney_post_id)` pair via SHA-256 hash.

- **Send Message** button is rendered on attorney profiles only when messaging is enabled, the attorney passes the engagement gate, and the viewer is not the attorney themselves.
- Unauthenticated users clicking the CTA bounce to `[txla_login]`.
- **Lapsed subscription**: when an attorney with no active subscription tries to reply, `POST /txla/v1/messages` returns `402 txla_msg_subscription_lapsed` with a `subscribe_url` payload; the front-end renders a "Resubscribe to reply" inline link.
- New messages send an email to the recipient via the configurable `messaging_email_*` templates.

The `[txla_messages]` shortcode renders a two-pane inbox + thread reader, served at `/messages/` by default. Threads can be deep-linked via `?thread=…`.

---

## Attorney Profile Resume + Endorsements

Subscribed attorneys can enrich their profile with five repeating sections (stored as JSON post meta):

- `txla_work_experience`
- `txla_honors`
- `txla_associations`
- `txla_education`
- `txla_publications`

Each is edited via `POST /txla/v1/profile/resume` (JSON body: `{attorney_id, section, rows: [{...}]}`). Schemas live in `TXLA_Utils::attorney_resume_sections()`.

A new `firm_name` post-meta field appears in the front-end edit form (saved via `POST /txla/v1/profile`); it's surfaced anywhere we attribute the attorney (Q&A answer cards, message threads, endorsements).

**Endorsements** live in `wp_txla_endorsements` and are unique per `(attorney_post_id, endorser_user_id)`. Only other subscribed attorneys can endorse via `POST /txla/v1/endorse`. The endorsed attorney receives an email notification.

---

## REST API

Namespace: `txla/v1`

| Method | Path | Auth | Purpose |
|---|---|---|---|
| `GET` | `/pins` | public | Map pin data for filtered attorney set |
| `GET` | `/list` | public | Paginated attorney card data |
| `POST` | `/claim` | logged-in | Submit a profile claim with credentials |
| `GET` | `/reviews` | public | Load published reviews for an attorney |
| `POST` | `/reviews` | public | Submit a new review |
| `POST` | `/checkout` | logged-in | Create a Stripe Checkout session |
| `POST` | `/profile` | logged-in | Save bio, phone, site, practice areas, logo upload |
| `POST` | `/webhook` | public (signed) | Handle Stripe webhook events |
| `POST` | `/register` | public | Self-serve attorney registration (Turnstile-gated; sends email-verification link) |
| `POST` | `/login` | public | Front-end login (Turnstile-gated; blocks unverified accounts) |
| `POST` | `/resend-verification` | public | Resend the email-verification link to an unverified user |
| `POST` | `/reviews/{id}/reply` | claimant + active sub | Owner publishes a verified response under a review |
| `POST` | `/reviews/{id}/report` | public | Anyone can flag an abusive/off-topic review for moderation |
| `POST` | `/billing-portal` | logged-in | Open Stripe Customer Portal session |
| `GET` | `/search-claim` | public | Search attorneys for the claim widget |
| `GET` | `/qa/topics` | public | List of legal topics + subtopics (used by the mega-menu and Ask form) |
| `GET` | `/qa/questions` | public | Paginated questions, optionally filtered by `topic` |
| `POST` | `/qa/questions` | public | Submit a new question (anonymous-safe, Turnstile-gated) |
| `POST` | `/qa/questions/{id}/answer` | active sub | Subscribed attorney posts an answer |
| `GET` | `/messages` | logged-in | List threads visible to current user |
| `GET` | `/messages/thread?thread=…` | logged-in | Hydrate a single thread + mark messages as read |
| `POST` | `/messages` | logged-in | Send / reply to a message (subscriber gate) |
| `POST` | `/endorse` | active sub | Endorse another attorney (peer endorsement) |
| `POST` | `/profile/firm` | claimant | Save firm/law-office name |
| `POST` | `/profile/resume` | active sub | Save one of the resume sections (work, honors, etc.) |

---

## Maps

The directory map and single-attorney profile map both use **Google Maps JS API** (weekly channel).

- **API key**: stored in plugin settings under `google_maps_api_key` (default provided; replaceable in TX Law Advisor → Settings).
- **Styles**: a custom pastel palette (green landscapes, yellow highways, blue water, no POI labels) applied via `styles` at map initialization.
- **Markers**: practice-area-specific pin images from `assets/img/pins/`. Clustered groups display a `map-pin.png` icon with a white numeric label drawn by the `@googlemaps/markerclusterer` renderer.
- **Gesture handling**: `cooperative` — single-finger scroll passes through to the page; two-finger / scroll-wheel zooms the map.

---

## SEO

Managed by `includes/class-txla-seo.php`:

- **Per-attorney**: configurable title pattern (`{firm_name} — {practice_area} Attorney in {city}, TX`), meta description from bio, Open Graph + Twitter Card, BreadcrumbList JSON-LD.
- **Taxonomy**: configurable title pattern, description from term, OG image from term icon.
- **Directory page**: custom title / description from settings.
- **Sitemap**: filters `wp_sitemaps_posts_query_args` to weight Pro > Featured > Standard, sets `lastmod` from modified date, excludes functional pages (login, register, claim, account).
- **OG image**: resolution order is `logo_attachment_id` → WP Featured Image → seed `logo` URL → default share image (set in Settings).

---

## Theme (`tx-law-advisor-theme`)

A standalone WordPress theme that wraps the plugin's shortcodes in editorial chrome.

### Key files

| File | Purpose |
|---|---|
| `front-page.php` | Hero (autoplaying video), How It Works, directory section, stat band, CTA |
| `header.php` | Sticky nav with Primary Navigation menu, Sign In / List Your Firm CTAs |
| `footer.php` | Four-column footer grid, legal links with bullet dividers, inline disclaimer |
| `assets/css/theme.css` | Brand tokens, typography, hero video, nav, footer, responsive layout |
| `assets/js/theme.js` | Mobile nav toggle, scroll-compact header, hero video autoplay enforcer |
| `inc/template-tags.php` | `txla_render_primary_menu()`, `txla_primary_menu_links_to()`, helper functions |
| `inc/class-txla-theme.php` | Theme bootstrap — registers nav locations, image sizes, editor styles |

### Hero video

The home page hero column shows an autoplaying, muted, looping, controls-free video (`tx-capitol-home.mp4` / `.webm`):

- **Desktop**: `9:16` portrait aspect ratio, `object-fit: contain`, max height `72vh`.
- **Mobile**: square-ish crop (`16:10`, `object-fit: cover`, max height `240px`).
- `theme.js` enforces `muted = true` + calls `video.play()` on `loadeddata` / `canplay`, retrying on first user interaction to work around strict mobile autoplay policies (iOS Low Power Mode, Chrome on Android).
- MP4 source is listed first so iOS Safari picks it up immediately (Safari does not support WebM).

### Navigation

- Primary Navigation location is registered as `primary`. Assign your menu in **Appearance → Menus**.
- On desktop, Sign In and List Your Firm links from the menu are hidden via CSS (`.tx-nav-item--login-cta`, `.tx-nav-item--register-cta`) since the header renders those as action buttons.
- On mobile (≤960px), the header CTA button is hidden and a List Your Firm link is injected into the collapsible drawer when it does not already appear in the assigned menu.
- The `wp_nav_menu_objects` and `nav_menu_css_class` filters are removed immediately after `wp_nav_menu()` to prevent stacking across multiple renders.

### Mega-menus

Two Avvo-style dropdowns are appended to the primary nav by `txla_render_megamenus()` in `inc/template-tags.php`:

1. **Legal Topics & Q&A** — populated from the seeded `txla_legal_topic` taxonomy. Includes a featured "Ask a Free Question" CTA column.
2. **Legal Insights** — populated from core blog categories (seeded with the Texas-tailored set: Texas Law Updates, Court & Bar News, Practice Spotlights, Client Guides, Case Studies, Tips for Attorneys, Legal Marketing, Practice Management, Ethics, Tech & Legal Ops, Pro Bono).

Mega-menus open on hover (desktop) or tap (mobile), with full keyboard support (Escape closes, arrow-keys traverse).

### Header inbox

- For logged-in users, the site header renders an `Inbox` link with a red unread-count badge while messaging is enabled (`enable_messaging`).
- The badge caps at `99`; the screen-reader text always announces the actual unread count.
- Markup lives in `tx-law-advisor-theme/header.php`; styles in `tx-law-advisor-theme/assets/css/theme.css` (search for `.tx-header-inbox`).

### Account dashboard surfaces

`[txla_account_dashboard]` works for both `txla_attorney_owner` (attorneys) **and** `txla_member` (normal users). Beyond the existing claim/billing wizard, the dashboard renders:

- **Messages** card listing the user's recent threads with an unread pill, sourced from `TXLA_Messaging::list_threads_for_user()` + `TXLA_Messaging::unread_count()`.
- **My Questions** card listing the user's authored questions with answer counts and topic chips, sourced from `TXLA_QA::questions_for_user()`.
- Both sections respect the `enable_qa` / `enable_messaging` settings — disabling either hides the corresponding card globally.

### Q&A admin moderation

- `txla_question` registers with `show_ui=true` so admins can edit, trash, or delete questions via the Posts UI.
- A submenu "Legal Questions" and "Legal Topics" entry are mounted under the **TX Law Advisor** menu in wp-admin (`includes/class-txla-plugin.php::register_admin_menu()`).
- The Legal Questions list table adds three custom columns: **Topic**, **Answers** (live count via `TXLA_QA::answer_count()`), and **Location** (asker city/state).

### Mobile

- `html` and `body` both carry `overflow-x: hidden` to eliminate horizontal scroll.
- All TXLA shell containers (`txla-directory-shell`, `txla-profile-shell`, etc.) also carry `overflow-x: hidden`.

---

## Import Workflow

The importer (`includes/class-txla-importer.php`):

- Auto-detects the supported 104-column Outscraper schema by exact header names
- Uses `place_id` as the primary dedupe key; falls back to `cid`, normalized address + name, then normalized phone + name
- Defaults to Texas-only rows unless overridden in settings
- Assigns every record to `General Litigation` (original `seed_category` / `seed_subtypes` are preserved as meta)
- Creates import logs and an error CSV for failed rows
- Optionally queues logo / photo downloads via WP-Cron

See `docs/import-guide.md` for the exact supported schema and column mapping.

---

## Deployment

`vendor/` is gitignored. Build a deployable artifact with:

```bash
composer install --no-dev --optimize-autoloader --classmap-authoritative
zip -r tx-law-advisor.zip . \
  -x ".git/*" ".github/*" ".idea/*" ".vscode/*" "*.DS_Store" "node_modules/*" "build/*" "dist/*" "*.zip"
```

Upload `tx-law-advisor.zip` via **Plugins → Add New → Upload Plugin**, or extract into `wp-content/plugins/tx-law-advisor/` on the server.

`composer.lock` is committed so production always installs the same `stripe/stripe-php` version tested locally. If your host runs Composer at deploy time, skip bundling `vendor/` and run `composer install --no-dev --optimize-autoloader` on the server instead.

---

## Notes

- This build is intentionally import-only — it does not scrape attorney data.
- Credential uploads are stored in a private upload directory (`wp-content/uploads/txla-credentials/`) and streamed to admins through a secured, nonce-verified endpoint.
- Rewrite rules are flushed on plugin activation and deactivation. If you change the rewrite base in settings, resave permalinks after.
- All TXLA-registered transients are cleared whenever attorney posts, terms, or reviews change, and are prefixed `txla_` so they can be targeted selectively with any caching plugin.
