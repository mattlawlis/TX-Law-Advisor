# TX Law Advisor — Theme

Editorial, upscale WordPress theme purpose-built for the TX Law Advisor directory plugin. Built around the DeLaPaz typeface and the official navy + red brand palette.

## Brand system

- **Type**: DeLaPaz family. Body copy uses Light / ExtraLight at normal case with no extra letter-spacing. Headings use Regular or SemiBold in ALL CAPS with 1px letter-spacing per the brand rules.
- **Color**: Primary Navy `#243164` for trust + structure. Primary Red `#BF2336` for action, urgency, and the brand-defining accent. Full token list mirrored in `theme.json` and `assets/css/theme.css`.
- **Logos**: six variants ship in `assets/images/` — `logo-horizontal-color`, `logo-horizontal-white`, `logo-stacked-color`, `logo-stacked-white`, `logo-mark-color`, `logo-mark-white`. Use `txla_render_logo($variant)` in templates.

## What ships

- `style.css` — theme metadata
- `theme.json` — design tokens (palette, typography, fluid font sizes, spacing scale) for the block editor
- `functions.php` — bootstrap; loads `inc/` classes
- `inc/class-txla-theme.php` — supports, menus, asset enqueue, body classes, admin-bar visibility, font preload
- `inc/class-txla-theme-pages.php` — auto-creates the four required customer pages (Directory, Account, Login, Register, Claim) on activation, sets the front page, wires plugin settings, and seeds a starter Primary nav menu
- `inc/template-tags.php` — `txla_render_logo()`, `txla_account_url()`, `txla_directory_url()`, etc.
- Templates: `front-page.php`, `page.php`, `single.php`, `index.php`, `archive.php`, `search.php`, `searchform.php`, `404.php`, `comments.php`, `header.php`, `footer.php`
- `assets/css/theme.css` — typography, header, footer, hero, value props, stat band, CTA module, page chrome, post grid, 404, search form
- `assets/css/plugin-bridge.css` — re-binds the plugin's CSS variables to the brand palette so the directory map, account dashboard, login form, and profile pages inherit the new look
- `assets/css/editor.css` — block-editor stylesheet
- `assets/js/theme.js` — mobile-nav toggle, sticky-header scroll state, smooth in-page scrolling
- `assets/fonts/` — five DeLaPaz cuts (ExtraLight, Light, Regular, SemiBold, Caps Regular)

## Activation flow

When the theme is activated:

1. Required pages are created if they don't exist:
   - **Directory** (`/directory/`) → `[txla_directory]` — also set as the static front page
   - **Account** (`/account/`) → `[txla_account_dashboard]`
   - **Login** (`/login/`) → `[txla_login]`
   - **Register Your Firm** (`/register-your-firm/`) → `[txla_register]`
   - **Claim Your Profile** (`/claim-your-profile/`) → `[txla_claim_search]`
2. Each page ID is written into the plugin's matching settings field (`account_page_id`, `login_page_id`, `register_page_id`, `claim_page_id`) so the plugin's URL resolvers find them.
3. A starter **Primary** nav menu is created with directory + account + register items and assigned to the `primary` location.
4. Rewrite rules are flushed.

The activation routine is idempotent — re-activating the theme won't duplicate pages or menus.

## Asset load order

The theme stylesheet is enqueued at priority 50, after the plugin's stylesheet (which loads at priority 99 from the plugin side now — but that's fine because the plugin sets a higher priority for its OWN cascading purposes; this theme's bridge CSS depends explicitly on the plugin handle so dependency resolution puts it last regardless of priority).

The bridge stylesheet declares `array('txla-frontend')` as a dependency, so WordPress always loads it after the plugin styles. If the plugin isn't active, the bridge still loads and just tunes design tokens harmlessly.

## File structure

```
tx-law-advisor-theme/
├── style.css
├── theme.json
├── functions.php
├── header.php
├── footer.php
├── front-page.php
├── page.php
├── single.php
├── index.php
├── archive.php
├── search.php
├── searchform.php
├── 404.php
├── comments.php
├── inc/
│   ├── class-txla-theme.php
│   ├── class-txla-theme-pages.php
│   └── template-tags.php
├── assets/
│   ├── css/
│   │   ├── theme.css
│   │   ├── plugin-bridge.css
│   │   └── editor.css
│   ├── js/
│   │   └── theme.js
│   ├── fonts/
│   │   ├── DeLaPaz-ExtraLight.otf
│   │   ├── DeLaPaz-Light.otf
│   │   ├── DeLaPaz-Regular.otf
│   │   ├── DeLaPaz-SemiBold.otf
│   │   └── DeLaPaz-Caps-Regular.otf
│   └── images/
│       ├── logo-horizontal-color.png
│       ├── logo-horizontal-white.png
│       ├── logo-stacked-color.png
│       ├── logo-stacked-white.png
│       ├── logo-mark-color.png
│       └── logo-mark-white.png
└── README.md
```

## Recommended next steps

1. Generate `screenshot.png` (1200×900) from a homepage render and drop it in the theme root.
2. Convert the OTF fonts to WOFF2 for ~40% smaller transfer (`woff2_compress` or `fonttools`). The theme picks them up automatically once placed in `assets/fonts/` with matching filenames.
3. Build the About, Contact, Privacy, Terms, and Disclaimer pages — the footer already links to them.
4. Add posts to populate the Insights blog (drives organic search traffic for the directory).
