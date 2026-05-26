# TX Law Advisor Import Guide

This plugin imports the offline attorney dataset only. It does **not** scrape data.

Primary import targets:

- Outscraper attorney listing export (`Outscraper_attorney_cleaned.csv`)
- TBLS directory scrape CSV (must include required columns listed below)

The admin importer auto-detects which schema matches your headers.

## WP-CLI (recommended for large files)

For multi-thousand-row CSVs (the typical TBLS dataset is 6k+ rows), prefer the CLI — it bypasses browser/PHP-FPM timeouts, gives live row-by-row progress, and disables object-cache + term-count churn during the run:

```bash
# Dry-run preview, no changes written
wp txla import-preview /path/to/tbls_attorneys.csv

# Import (Texas only by default)
wp txla import /path/to/tbls_attorneys.csv --yes

# Include non-Texas rows + queue logo/photo downloads (Outscraper schema)
wp txla import /path/to/outscraper.csv --allow-non-texas --download-media --yes

# Quiet mode — only print the final summary
wp txla import /path/to/tbls_attorneys.csv --quiet --yes
```

Output: a progress bar plus per-row `CREATED` / `UPDATED` / `SKIPPED` lines (throttled to ~2/sec), with all errors and invalid rows surfaced as warnings. The same import-log row and error CSV the admin screen produces are also written here, so the **TX Law Advisor → Imports** history reflects CLI runs.

## TBLS scrape CSV

Required columns (others may be present and are preserved in raw JSON):

- `mid`
- `bar_id`
- `full_name`
- `certifications`

The current v2 export (`tbls_attorneys_one_line_clean_*.csv`) ships these 29 columns and is fully supported:

```text
mid,bar_id,full_name,first_name,last_name,firm_name,address_1,address_2,city,state,zip,county,phone,fax,website,law_school,licensed_date,primary_area_id,primary_certification_year,primary_specialty,certifications,specialty_areas,contact_id,texas_bar_profile_url,tbls_profile_url,latitude,longitude,source_url,selected_email
```

Matching order **before** creating a TBLS-specific `place_id`:

1. Post meta `tbls_mid`
2. Post meta `texas_bar_number` (digits from `bar_id`)
3. Same geographic/name matching as Outscraper (`full_address + name`, then `phone + name`)

TBLS imports:

- Leave profiles **unclaimed** unless already claimed (`claim_status` is only set when missing).
- Populate **`board_certifications`** using TBLS specialty text mapped to the directory’s TBLS checkbox labels (unknown specialties are stored verbatim).
- Assign the **`txla_practice_area`** taxonomy term derived from `primary_area_id` (e.g. `FM` → Family Law, `OG` → Oil, Gas & Energy Law, `PI` → Personal Injury) instead of the default "General Litigation". Codes without a 1:1 directory analogue fall back to the closest fit (Aviation → General Litigation, Workers' Compensation → Personal Injury).
- Save the cleaned **`selected_email`** column (when present and a valid address) as `email_1`. Empty cells never wipe an existing email.
- Store reference meta the public profile renders as buttons: `tbls_profile_url`, `texas_bar_profile_url`, `texas_bar_contact_id`.
- Skip overwriting firm name, profile URLs, board certifications, and the public email once a profile is **owner-managed** (approved claim + active subscription), matching other importer safeguards.

Non-Texas rows follow the same **Allow non-Texas rows** checkbox behavior as Outscraper imports.

### TBLS `primary_area_id` → practice-area term map

| TBLS code | Specialty                          | Directory term slug    |
| :-------- | :--------------------------------- | :--------------------- |
| `AD`      | Administrative Law                 | `government-law`       |
| `AP`      | Civil Appellate Law                | `appellate`            |
| `AV`      | Aviation Law                       | `general-litigation`   |
| `BB`      | Bankruptcy — Business              | `bankruptcy-law`       |
| `CA`      | Criminal Appellate Law             | `appellate`            |
| `CB`      | Bankruptcy — Consumer              | `bankruptcy-law`       |
| `CO`      | Construction Law                   | `construction-law`     |
| `CR`      | Criminal Law                       | `criminal-defense`     |
| `CS`      | Consumer & Commercial Law          | `business-law`         |
| `CT`      | Civil Trial Law                    | `civil-litigation`     |
| `CW`      | Child Welfare Law                  | `family-law`           |
| `EP`      | Estate Planning & Probate Law      | `estate-planning`      |
| `FM`      | Family Law                         | `family-law`           |
| `HE`      | Health Law                         | `healthcare-law`       |
| `IL`      | Insurance Law                      | `insurance-law`        |
| `IM`      | Immigration & Nationality Law      | `immigration-law`      |
| `JA`      | Judicial Administration            | `government-law`       |
| `JV`      | Juvenile Law                       | `criminal-defense`     |
| `LB`      | Labor & Employment Law             | `employment-law`       |
| `LC`      | Legislative & Campaign Law         | `government-law`       |
| `OG`      | Oil, Gas & Mineral Law             | `oil-gas-energy-law`   |
| `PI`      | Personal Injury Trial Law          | `personal-injury`      |
| `RC`      | Real Estate — Commercial           | `real-estate-law`      |
| `RF`      | Real Estate — Farm & Ranch         | `real-estate-law`      |
| `RP`      | Property Owners Association Law    | `real-estate-law`      |
| `RR`      | Real Estate — Residential          | `real-estate-law`      |
| `TX`      | Tax Law                            | `tax-law`              |
| `WC`      | Workers' Compensation Law          | `personal-injury`      |

## Import Rules

- Matching order:
  1. `place_id`
  2. `cid`
  3. normalized `full_address + name`
  4. normalized `phone + name`
- Texas-only import is enabled by default.
- Every imported attorney is assigned to `General Litigation`.
- CSV category values are preserved as admin-only seed fields:
  - `seed_category`
  - `seed_subtypes`
- Imported Google ratings remain separate from site-native reviews.

## Exact Supported Header Schema

The current build auto-detects this exact 104-column schema by header name:

```text
query,name,name_for_emails,site,subtypes,category,type,phone,phone_1,phone_2,phone_3,full_address,borough,street,city,postal_code,state,us_state,country,country_code,latitude,longitude,h3,plus_code,time_zone,rating,reviews,reviews_link,reviews_per_score_1,reviews_per_score_2,reviews_per_score_3,reviews_per_score_4,reviews_per_score_5,photos_count,photo,street_view,located_in,working_hours,business_status,about,range,posts,logo,description,typical_time_spent,verified,owner_id,owner_title,booking_appointment_link,reservation_links,menu_link,order_links,location_link,location_reviews_link,place_id,google_id,cid,reviews_id,located_google_id,can_claim,owner,place_topics,emails,email_1,email_1_title,email_1_phone,email_2,email_2_title,email_2_phone,email_3,email_3_title,email_3_phone,facebook,instagram,linkedin,twitter,youtube,github,tiktok,pinterest,reddit,snapchat,telegram,whatsapp,website_title,website_generator,website_description,website_keywords,website_has_fb_pixel,website_has_google_tag,website_has_google_analytics,website_has_schema_org,website_mentions_free_consultation,website_mentions_spanish,website_mentions_board_certified,website_mentions_personal_injury,website_mentions_family_law,website_mentions_criminal_defense,website_mentions_business_law,website_mentions_estate_planning,website_has_chat,website_has_booking,primary_image_url,tags
```

## Header Groups

### Core identity and classification

- `query`
- `name`
- `name_for_emails`
- `site`
- `subtypes`
- `category`
- `type`

### Phones and address

- `phone`
- `phone_1`
- `phone_2`
- `phone_3`
- `full_address`
- `borough`
- `street`
- `city`
- `postal_code`
- `state`
- `us_state`
- `country`
- `country_code`

### Location and map

- `latitude`
- `longitude`
- `h3`
- `plus_code`
- `time_zone`

### Ratings and media

- `rating`
- `reviews`
- `reviews_link`
- `reviews_per_score_1`
- `reviews_per_score_2`
- `reviews_per_score_3`
- `reviews_per_score_4`
- `reviews_per_score_5`
- `photos_count`
- `photo`
- `street_view`
- `logo`
- `primary_image_url`

### Business metadata

- `located_in`
- `working_hours`
- `business_status`
- `about`
- `range`
- `posts`
- `description`
- `typical_time_spent`
- `verified`
- `owner_id`
- `owner_title`
- `booking_appointment_link`
- `reservation_links`
- `menu_link`
- `order_links`
- `location_link`
- `location_reviews_link`
- `place_id`
- `google_id`
- `cid`
- `reviews_id`
- `located_google_id`
- `can_claim`
- `owner`
- `place_topics`
- `emails`

### Contact enrichment

- `email_1`
- `email_1_title`
- `email_1_phone`
- `email_2`
- `email_2_title`
- `email_2_phone`
- `email_3`
- `email_3_title`
- `email_3_phone`

### Socials

- `facebook`
- `instagram`
- `linkedin`
- `twitter`
- `youtube`
- `github`
- `tiktok`
- `pinterest`
- `reddit`
- `snapchat`
- `telegram`
- `whatsapp`

### Website enrichment and flags

- `website_title`
- `website_generator`
- `website_description`
- `website_keywords`
- `website_has_fb_pixel`
- `website_has_google_tag`
- `website_has_google_analytics`
- `website_has_schema_org`
- `website_mentions_free_consultation`
- `website_mentions_spanish`
- `website_mentions_board_certified`
- `website_mentions_personal_injury`
- `website_mentions_family_law`
- `website_mentions_criminal_defense`
- `website_mentions_business_law`
- `website_mentions_estate_planning`
- `website_has_chat`
- `website_has_booking`
- `tags`

## Meta Mapping Highlights

### Stored as seed/reference fields

- `query -> seed_query`
- `name -> seed_name`
- `name_for_emails -> seed_name_for_emails`
- `site -> seed_site`
- `subtypes -> seed_subtypes`
- `category -> seed_category`
- `type -> seed_type`
- `rating -> seed_rating`
- `reviews -> seed_reviews`

### Stored as public imported profile data

- address, phone, website, geo, description, socials, IDs, and links are stored on the `txla_attorney` post as post meta
- the raw imported row is also stored in `txla_import_raw`

## Dry Run Preview

The import screen supports dry run preview before write operations:

- total rows
- rows to create
- rows to update
- invalid rows
- skipped non-Texas rows

## Media Download Toggle

When `Download logo/photo URLs into Media Library` is enabled:

- logo and photo URLs are queued into WP-Cron jobs
- files are sideloaded into the Media Library
- attachment IDs are stored back onto the attorney profile

## Recommended Operator Workflow

1. Go to `TX Law Advisor -> Import`
2. Upload `Outscraper_attorney_cleaned.csv`
3. Run `Dry Run Preview`
4. Review create/update/error counts
5. Run full import
6. Review the generated import log and error CSV
7. Spot-check `General Litigation` assignments and map pins
