# Theme Guru

A no-code theme builder for **WordPress 7.0 and 7.1**. It is aimed at people who can
use WordPress (write posts, create pages) but have never touched code.

It ships as **one plugin zip**. That zip contains:

| Part | What it does |
| --- | --- |
| **Theme Guru** (plugin) | Adds a **Design** menu to wp-admin with a step-by-step wizard and a live preview. Covers starter sites, colours, fonts, look and feel, header and footer, and your details. Also includes History (undo), export/import, and download-as-theme. |
| **Guru Base** (block theme, bundled) | A flexible block theme. It has 9 templates, 31 patterns, 4 header layouts, 3 footer layouts, 14 self-hosted fonts and 3 style variations. The plugin installs and activates it with one click. |

## For site owners: how to use it

1. **Install.** Go to *Plugins → Add New → Upload Plugin*, choose `theme-guru.zip`, then click *Install* and *Activate*.
2. You land in the **Design** wizard. If asked, click **Install Guru Base and start**. Your pages, posts and pictures are not touched.
3. Follow the 7 steps. Every step shows your real site on the right as you make choices.
   1. **Start**: pick a starter site (Business, Blog, Portfolio, Restaurant & café, Shop-front).
      - *Use this starter* adds sample pages, a menu and a home page. It never overwrites existing pages.
      - *Just the look* only borrows the colours and fonts.
   2. **Colours**: pick a scheme, or click *Match my logo*. A built-in checker warns you, in plain words, if text would be hard to read.
   3. **Fonts**: pick from 10 pairings and a text size.
   4. **Look & feel**: choose corners, button style, spacing and page width.
   5. **Header & footer**: pick a layout. You can add an optional header button (such as "Book now") and a sticky header.
   6. **Your details**: add your name, tagline, logo, contact details and social links.
   7. **Publish**.
4. Later, go to **Design** in the admin menu to change anything. Changes stay a preview until you click **Publish**.

### Safety nets

- **History.** A backup is saved every time you publish, restore, import or reset. *Restore* is one click and can itself be undone. *Reset design to default* is also available.
- **Remove sample pages.** This moves starter-site pages and menus to the trash, where they stay restorable for 30 days.
- **Site Editor detection.** You might change the header, footer or styles in WordPress's Site Editor. If those edits hide your Theme Guru choices, the wizard explains this and offers to undo them (with a backup first).

### Moving or keeping your design

- **Download design file (.json).** Import it on any other site that runs Theme Guru.
- **Download theme (.zip).** This builds a standalone theme with your design baked in, and it works without the plugin. It includes only the fonts you use, plus any Site Editor template changes.

## For developers

### Repository layout

```
theme/guru-base/          Block theme source (theme.json v3, templates, parts, patterns, fonts)
plugin/theme-guru/        Plugin
  includes/               PHP (namespace ThemeGuru)
  src/                    React wizard (@wordpress/scripts) -> build/
  presets/                Palettes, font pairings, font catalogue (generated)
  starters/*/starter.json Starter sites (pattern sections + text replacements)
  assets/preview.js       Runs inside the live-preview iframe
  tests/phpunit/          PHPUnit (runs in wp-env)
tests/e2e/                Playwright end-to-end tests
bin/                      Font copier, pattern generator, release packager
```

### How it works

- **Settings → theme.json.** All user choices live in one option, `theme_guru_settings`. It is validated by a single schema (`Settings::schema()`). `Theme_Json` feeds the choices into the **theme layer** through the `wp_theme_json_data_theme` filter. Nothing is written to disk, and Site Editor (user-layer) changes still take priority.
- **Header/footer layouts.** `parts/header.html` contains a single `core/pattern` block (`guru-base/header`). That pattern `require`s the variant chosen through the `guru_base_header_variant` filter. Business details reach the patterns through `guru_base_site_details`.
- **Live preview.** The wizard stores a per-user draft in a transient. It then loads the front end in an iframe with `?theme_guru_preview=1&tg_nonce=…`. Only that user, with that nonce and the `edit_theme_options` capability, sees the draft. Colour and font changes are also pushed instantly through `postMessage` as CSS variables.
- **Starters.** Pattern sections are expanded into real blocks at import time, and placeholder images are copied into the Media Library. Created content is tagged with `_theme_guru_starter` meta so it can be cleanly removed.
- **Export.** The exporter copies Guru Base and renames its slug, prefix and name. It bakes the design into `theme.json` (merged with any user global styles). It also writes `inc/baked-settings.php` for header/footer choices and details, and adds customised templates from the database.

### Develop

```bash
npm install
npm run build              # or: npm start (watch)
npm run env:start          # WordPress 7.0.9 at http://localhost:8888 (admin / password)
```

Theme Guru only boots while the **License Guru** plugin is active and unlocks it (otherwise it shows only an admin notice). `.wp-env.json` mounts it from the sibling folder `../license-guru`. On a real site, install License Guru first.

Test against 7.1 by creating `.wp-env.override.json`:

```json
{ "core": "https://wordpress.org/wordpress-7.1.5.zip" }
```

Useful commands:

```bash
npm run lint:js
(cd plugin/theme-guru && composer install && vendor/bin/phpcs)   # WPCS + PHP 7.4 compatibility
npm run test:php           # PHPUnit inside wp-env
npm run test:e2e           # Playwright (wizard journey, history, block validity of every pattern/template)
npm run package            # dist/theme-guru.zip (plugin + bundled theme) and dist/guru-base.zip
```

Regenerate the generated assets:

```bash
npm run fonts                      # copies fonts from @fontsource-variable/* and writes presets/fonts.json
python3 bin/build-patterns.py      # regenerates content patterns in theme/guru-base/patterns
```

### Extending

- **Add a palette or font pairing.** Edit `plugin/theme-guru/presets/*.json`. For a new font, add it in `bin/copy-fonts.mjs` and run `npm run fonts`.
- **Add a starter.** Create `plugin/theme-guru/starters/<id>/starter.json`. The PHPUnit suite checks that every referenced pattern, replacement string and menu entry exists.
- **Change the generated theme.json fragment.** Use the `theme_guru_theme_json` filter.
- **React to a publish.** Use the `theme_guru_settings_updated` action.

## Requirements

- WordPress 7.0 or newer (tested with 7.0.9 and 7.1.5)
- PHP 7.4 or newer
- The PHP Zip extension, only for "Download theme (.zip)"

## Licence

GPL-2.0-or-later. Bundled fonts are under the SIL Open Font License 1.1 (from Fontsource).
