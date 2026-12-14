# DJ Links — Bio Link & Audio Portfolio Platform for DJs

![DJ Links Hero](wp-content/themes/dj-links-theme/assets/img/hero-djlinks-sources-2.webp)

> **Live Interactive Demo:** [Launch DJ Links in WordPress Playground](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/juanfalibene/dj-links/main/blueprint.json) (runs 100% in your browser via WebAssembly + SQLite, pre-seeded with demo DJs, shows, and gigs).

**DJ Links** is a functional **WordPress Full Site Editing (FSE)** demo and portfolio platform designed for electronic music DJs, selectors, and radio hosts. It centralizes mixes, live sets, upcoming/past gigs, social links, and customizable artist branding into a fast, SPA-like experience with a persistent global audio player.

---

## Key Features

- **Persistent Global Audio Player (`<global-player>`):** Continuous playback across page transitions via custom SPA AJAX navigation (`ajax-navigation.js`), supporting SoundCloud, Mixcloud, YouTube, and direct audio streams with `sessionStorage` state persistence.
- **Custom DJ Profiles & Dynamic Theme Palettes:** Each `dj_artist` profile (`/author/<username>/`) supports custom color presets, bio, city, social/streaming links, booking button, and front-end profile editing.
- **Shows & Gig Manager (`dj-shows-manager` plugin):** Custom post types (`show`, `dj_gig`) and taxonomies (`show_category`, `show_genre`) with dual Upcoming/Past gig tabs and venue links.
- **Global Discovery & Filtering (`/explore/`):** Live AJAX search by artist, show title, location, genre, and category.
- **Technical SEO & Structured Data:** Dynamic `document_title_parts`, OpenGraph & Twitter Cards, canonical URLs, `robots.txt` / sitemap filters, and JSON-LD `@graph` (`WebSite`, `Person`/`MusicGroup`, `MusicEvent`, `AudioObject`).
- **WCAG 2.1 AA Accessibility & Security:** Skip links, semantic landmarks, `:focus-visible` outlines, nonce/capability hardening, strict upload MIME/size limits, and isolated media library access for `dj_artist` users.
- **Idempotent Demo Seeder:** Includes a WP-CLI (`wp djsm seed-demo`) and admin seeder (`includes/demo-seeder.php`) plus `blueprint.json` for instant WordPress Playground provisioning.

---

## Project Structure

```text
├── blueprint.json                                 # WordPress Playground instant demo blueprint
├── tests/e2e/                                     # Playwright E2E test suite
├── wp-content/
│   ├── plugins/dj-shows-manager/
│   │   ├── dj-shows-manager.php                   # CPTs, search AJAX, gig manager, signup & security
│   │   ├── includes/demo-seeder.php               # Idempotent DJ/shows/gigs/media seeder
│   │   └── js/                                    # Search, meta & UI utilities
│   └── themes/dj-links-theme/
│       ├── functions.php                          # Theme setup, artist grid, custom author palettes
│       ├── inc/seo-metadata.php                   # OpenGraph, canonicals & JSON-LD schema
│       ├── assets/js/                             # global-player.js & ajax-navigation.js
│       ├── templates/                             # FSE block templates (front-page, explore, author, signup)
│       ├── parts/                                 # Header & footer template parts
│       ├── theme.json                             # FSE design tokens & Fraunces typography
│       └── style.css                              # Theme & component styles
```

---

## Local Development & E2E Tests

1. Clone the repository into a local WordPress environment (e.g. XAMPP, Local, or Docker) and activate **DJ Shows Manager** and **DJ Links Theme**.
2. Run the demo seeder (optional):
   ```bash
   wp djsm seed-demo
   ```
3. Run the Playwright E2E test suite against `http://localhost/dj-links/`:
   ```bash
   npm install
   npx playwright test tests/e2e/
   ```

---

## About This Demo

This repository hosts the **functional WordPress FSE demo** of DJ Links. A next-generation standalone product is currently in development.

- **Author & Portfolio:** [juanfalibene.com](https://juanfalibene.com)

