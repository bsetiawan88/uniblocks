# Uniblocks

**Uniblocks** is the component layer of the plugin: 144 builder-agnostic components that work in the
**Gutenberg** block editor, the **Elementor** editor and the **Beaver Builder** editor, from one set of definitions.

This repository is an extract of an earlier builder plugin that keeps only what the components need. It has **no admin screen and no settings**: the Components, Templates, Design System, Export/Import, Settings and License pages of the original plugin are gone, and so is the shared `uniblocks/uniblocks-admin` library they were built on. Every component and feature is always on; there is nothing to configure.

- Plugin name: **Uniblocks** (main file `src/uniblocks.php`, text domain `uniblocks`, version 0.1.0)
- Licence: GPL-2.0-or-later

## Contents

- [What is included](#what-is-included)
- [Names](#names)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Using the components](#using-the-components)
- [Component anatomy](#component-anatomy)
- [Property types](#property-types)
- [How the plugin works](#how-the-plugin-works)
- [Architecture](#architecture)
- [REST API](#rest-api)
- [Development](#development)
- [Tests](#tests)
- [Repository layout](#repository-layout)

## What is included

| Part | Location | Purpose |
| --- | --- | --- |
| Components (144) | `src/components/<name>/` | Each folder holds a `component.json` definition, a `render.php` template and optional `style.css` and `script.js`. |
| Engine | `src/includes/engine/` | Builder-agnostic core: registry, property schema and normaliser, renderer, HTML helpers, responsive values, icons, fonts, post and product sources, query, layouts, the canvas page template, feature wrappers (link, entrance, tooltip, sticky, visibility). It never calls a builder API. |
| Adapters | `src/includes/adapters/` | One class per builder: `Gutenberg` (block type per component, editor data, token sync), `Elementor` (widget per component, nested slot widget, layouts panel) and `Beaver` (module per component, layout writer, audio field). |
| REST routes | `src/includes/api/` | Layout listing for the builders' template-import dialogs (`uniblocks/v1`). |
| Frontend helpers | `src/assets/helpers/` | Shared, optional scripts and styles: `carousel`, `dialog`, `in-view`, `library`, `lightbox`, `sticky`, `tooltip`, plus CSS for motion, links and visibility. Loaded only when a component uses them. |
| Editor bundle | `editor/` | Gutenberg editor source (field controls, icon picker, layouts panel), compiled with `@wordpress/scripts`. |
| Icons | `src/assets/icons/icons.json`, `tools/build-icons.mjs` | The plugin's own icon set and the script that regenerates it. |

Each component declares its category in `component.json`. Examples: `heading`, `button`, `pricing-table`, `testimonial`,
`timeline` and `accordion`. The WooCommerce store components (product, cart, checkout and similar) register only while
WooCommerce is active.

## Names

Everything is called Uniblocks. The PHP namespace is `Uniblocks`, the main file is `src/uniblocks.php`, and the classes are in `class-uniblocks-*.php` files. The text domain is `uniblocks`, the constants are `UNIBLOCKS_*`, and the stored version is the option `uniblocks_version`. Block names are `uniblocks/<component>`, Elementor widgets and Beaver Builder modules are `uniblocks-<component>`, the builder category slug is `uniblocks`, and the Beaver Builder setting prefix is `uniblocks_`.

This is a pilot that has not been released, so these names may still change before a release. Content saved with the block names of the earlier plugin does not render here.

## Requirements

| Software | Version | Notes |
| --- | --- | --- |
| WordPress | 6.6 or newer | Gutenberg is part of WordPress core. |
| PHP | 8.0 or newer | The plugin checks the version on load and shows a notice below it. |
| Elementor | 3.24.0 or newer | Optional. Needed only to use the Elementor integration. The nested slot components also need Elementor's Container and Nested Elements features. |
| Beaver Builder | 2.11 or newer | Optional. Beaver Builder Lite is supported. |
| WooCommerce | any current | Optional. Store components are registered only when WooCommerce is active. |
| Node.js and npm | current LTS | Only to build from source. |
| Composer | 2.x | Only to build from source. The plugin has no third-party PHP packages. |

## Installation

### From a checkout

```bash
git clone git@github.com:bsetiawan88/uniblocks.git
cd uniblocks
composer install        # writes vendor/autoload.php (no packages)
npm install             # build tools (@wordpress/scripts, gulp)
npm run zip            # writes a plugin zip to the project root
```

The zip contains one top-level folder named after the checkout directory (`uniblocks` when cloned as above). Upload it under
**Plugins > Add New > Upload Plugin**, or unzip it into `wp-content/plugins/`, then activate **Block**.

To build the folder without zipping, run `npm run build`. The result is in `dist/<checkout directory>/`.

### Requirements of a running site

Activate the plugin with the builders you use. Each builder integration starts on its own; a missing builder only leaves a
notice in the admin, and the others keep working.

## Configuration

There is nothing to configure. Every component is registered in each active builder, every engine feature (`link`, `entrance`, `tooltip`, `sticky`, `visibility`) is available, and the Elementor and Beaver Builder promotions and Pro addons stay visible. The plugin keeps one option of its own, `uniblocks_version`, which records the installed version. The uninstall handler removes that option, and the `uniblocks_settings` option that earlier builds could have stored.

## Using the components

| Builder | Where | Name |
| --- | --- | --- |
| Gutenberg | Block inserter, category **Uniblocks** | `uniblocks/<component>` |
| Elementor | Elements panel, category **Uniblocks** | widget `uniblocks-<component>` |
| Beaver Builder | Modules panel, group **Uniblocks** | module `uniblocks-<component>` |

`<component>` is the name of the folder under `src/components/`, for example `info-box` or `star-rating`.

Every component that declares engine features shows them in one place: the **Link & effects** panel in Gutenberg, the
**Uniblocks Effects** section of the Advanced tab in Elementor, and the **Effects** tab in Beaver Builder.

## Component anatomy

A component is a folder with a definition and a template:

```
src/components/badge/
├── component.json   # name, title, icon, builders, features, properties
├── render.php       # the markup; receives $props, the normalised values
├── style.css        # optional; reads the CSS custom properties of cssVar properties
└── script.js        # optional; only when the component needs client code
```

A minimal `component.json` (from `badge`):

```json
{
	"name": "badge",
	"title": "Badge",
	"description": "Short label that marks a status or a category.",
	"category": "content",
	"icon": "badge-check",
	"schemaVersion": 1,
	"version": "1.0.0",
	"builders": ["gutenberg", "elementor", "beaver"],
	"features": ["entrance", "tooltip", "sticky", "visibility"],
	"properties": {
		"label": { "type": "text", "label": "Label", "default": "New" },
		"variant": {
			"type": "select",
			"label": "Variant",
			"options": { "neutral": "Neutral", "info": "Info", "success": "Success" },
			"default": "neutral"
		}
	}
}
```

Key rules, all enforced by the engine or by the test suite:

- **Names**: property names are plain camelCase identifiers. `className`, `style`, `anchor`, `align`, `lock` and `metadata` are reserved. A repeater cannot contain a repeater.
- **Builders**: `builders` lists the builders that get the component (for example `["gutenberg", "elementor", "beaver"]`).
- **Features**: `features` names engine features (`link`, `entrance`, `tooltip`, `sticky`, `visibility`). Without the key the defaults apply (`entrance`, `sticky`, `visibility`); `[]` turns them all off.
- **Helpers**: `helpers` names frontend helpers the component uses (`in-view`, `carousel`, `lightbox`, `library`, `dialog`). They load only where the component is printed.
- **Requires**: `requires` names another component that this one prints inside itself, so its style and script load with it.
- **Slot**: `"slot": true` holds any blocks, widgets or modules of the builder in one slot; the template prints `$content`.
- **Query**: `"query": true` adds the post-query properties (post type, terms, count, order, pagination).
- **Plugin**: `"plugin": "woocommerce"` makes the component register only while that plugin is active.
- **Style**: a top-level `color` or `number` property with `cssVar` feeds a CSS custom property on the root. Templates never print style variables themselves.
- **Versions**: changing the `default` of a released component requires a `schemaVersion` bump, so saved content keeps its meaning.

The engine owns the root attributes: templates print the root through `Html::attrs()` and use `Html::link()`, `Html::image()`,
`Html::gallery()`, `Html::library()` and `Icons::svg()` for their parts.

## Property types

| Type | Value |
| --- | --- |
| `text`, `richtext` | Plain or limited-HTML text. |
| `code` | Code or markup; `"sanitize": "plain"` prints escaped text, `"svg"` allows a strict SVG list. |
| `boolean` | `true` or `false`. |
| `select` | One key of `options`. |
| `color` | A hex colour or empty. |
| `number` | A number, optionally with `min`, `max` and `presets`. |
| `link` | `{ url, newTab, ... }`. |
| `image` | `{ id, url, alt }`. |
| `gallery` | A list of images. |
| `media` | A video or audio file of the media library (`"mime": "video"` or `"audio"`). |
| `icon` | A name from the plugin icon set. |
| `date-time` | Site-local time, `Y-m-d H:i`, or empty. |
| `product` | A WooCommerce product id, `0` for the current product. |
| `pick` | A site object: menu, sidebar, post type, taxonomy, term or form. |
| `repeater` | A list of rows, each with the same kinds of fields. |

The set of types is one list (`Registry::TYPES`). A new type needs an entry in the normaliser (`Schema`), the Gutenberg control
map (`editor/fields.js`), the Elementor control map and the Beaver Builder field map.

## How the plugin works

Each component is written once, as a folder with a definition and a template. Three builder adapters turn every active component into that builder's own element: a Gutenberg block, an Elementor widget or a Beaver Builder module. The same component therefore looks the same in each builder and saves its content in that builder's own data.

### Components

A component folder under `src/components/` holds:

- `component.json`: name, category, the builders it appears in, its engine `features`, and its `properties`. Each property has a type (see [Property types](#property-types)), a label and a default.
- `render.php`: prints the HTML from the normalized values.
- `style.css` and `script.js` (optional): the component's own styles and client code.

The registry (`Engine\Registry`) finds and validates every definition on `init`. A new component needs no other wiring.

### Startup

1. `src/uniblocks.php` loads the autoloader and starts `Plugin::instance()`.
2. The engine hooks up its assets, the canvas template, the fonts and the REST routes.
3. On `plugins_loaded`, each adapter (Gutenberg, Elementor, Beaver Builder) checks whether its builder is active. An active adapter registers every component for its builder. An inactive one does nothing except show an admin notice to users who can update plugins.
4. When the stored version changes, `uniblocks_upgraded` fires once, so each builder can drop anything it cached from the older version.

### Rendering

Every component on a page is printed by `Renderer::render()`, the single entry point used by all three builders. It normalizes the saved values, runs `render.php` and returns escaped HTML. Properties with a `cssVar` become CSS custom properties on the component's root element, which is how a color or size set in the builder reaches the CSS. When a builder writes those styles itself, the adapter leaves the variables to it.

### Assets and features

- A component's `style.css` and `script.js` load only on pages where the component appears.
- Frontend helpers (carousel, dialog, lightbox, tooltip, sticky, in-view and others under `src/assets/helpers/`) load only when a component or feature uses them.
- Features are engine behaviours a component opts into with `features`: `link`, `entrance`, `tooltip`, `sticky`, `visibility`. Without the key, `entrance`, `sticky` and `visibility` apply; `[]` turns them all off.

### Saved content and layouts

- **Storage.** Gutenberg saves a block named `uniblocks/<component>`, Elementor saves widget settings, and Beaver Builder saves module settings under the `uniblocks_` prefix. These names are part of the saved data, so they must not change.
- **Layout adapters.** `*-layout.php` in `src/includes/adapters/` convert a page's sections and columns to and from each builder's own data. This is what the editor's import dialog and the REST layout routes rely on.
- **Shipped layouts.** Layouts are JSON files in `layouts/` at the plugin root. The repository ships none.
- **Remote catalog.** Off by default. A site can enable a remote pack of layouts by setting the `uniblocks_catalog_base` filter to its base URL. An empty value keeps it off, and nothing is requested.
- **Blank canvas.** The `Blank canvas` page template shows only the page content. On block themes it is a block template; on other themes it is a page template.

## Architecture

Boot order, from the main file:

1. `src/uniblocks.php` loads the autoloader and calls `Plugin::instance()`.
2. `Plugin` starts `Engine::boot()` and `Api\Layout_Rest::init()`.
3. `Engine::start()` runs each adapter in `Engine::ADAPTERS` (Gutenberg, Elementor, Beaver Builder). An adapter whose builder is not
   active is skipped and reports a notice.
4. Each active adapter registers its components with its builder and loads the shared assets only where they are used.

Rules that keep the code maintainable:

- **Core stays builder-free.** Code in `src/includes/engine/` never calls a builder API; only adapters do.
- **A new builder is one adapter class** implementing `Adapter` plus one entry in `Engine::ADAPTERS`.
- **Saved data is a contract.** The Beaver Builder setting prefix `uniblocks_` and the Gutenberg and Elementor attribute names are read by saved pages, so renaming them breaks existing pages.
- **Files stay under 700 lines**; the test suite enforces it.
- **English only** in code, comments and documentation.

## REST API

Namespace `uniblocks/v1`:

| Method | Route | Permission | Purpose |
| --- | --- | --- | --- |
| GET | `/layouts` | `edit_posts` | List the layouts a builder can write. The `builder` argument selects the writer. |
| GET | `/layouts/{name}` | `edit_post` on `post` | One layout as a fragment of the chosen builder, for the editor's import dialog. |

The layouts are JSON files in `layouts/` at the plugin root. This repository ships none, so the routes return an empty list until
layouts are added.

## Development

```bash
composer install     # autoloader only
npm install          # @wordpress/scripts, gulp, gulp-zip
npm run build        # gulp build: compiles editor/ and assembles dist/<checkout directory>/
npm run zip          # gulp: the same build, zipped into the project root
npm test             # php run-tests.php
```

Editing rules:

- Tabs for indentation in PHP, JavaScript, CSS and JSON.
- Add a test with every engine change (`tests/*.php`, run by `run-tests.php`).
- A new component is a folder under `src/components/` with `component.json` and `render.php`; the registry finds it without further wiring.
- The Gutenberg editor source is `editor/`; rebuild with `npm run build` after changing it.

## Tests

`php run-tests.php` runs without a WordPress installation. It uses stand-ins in `tests/stand-ins/` for the WordPress functions,
Elementor and Beaver Builder that the code calls, and every `tests/*.php` file is one group of checks.

The suite is not a substitute for testing in each builder. Before a release, open a page in the Gutenberg, Elementor and Beaver
Builder editors and check the components you changed on the front end as well.

**Known failing checks.** The suite currently reports 61 failing checks. Every one of them also fails on the original
earlier plugin snapshot this repository was taken from, so the removal did not cause them. They cover the icon set (count and
markup), the definitions and markup of several components (for example star rating, pricing table, how-to, icon list and social
icons), the Gutenberg and Elementor editor data, and a few render-baseline comparisons. They need their own pass before the suite
can be trusted; until then, treat a failure there as a question to look at, not as a verdict.

## Repository layout

```
.
├── composer.json          # autoloader only (PSR-4 Uniblocks\ => src/, classmap src/includes/)
├── package.json           # npm scripts: build, zip, test
├── package-lock.json
├── gulpfile.js            # build, dist and zip tasks
├── run-tests.php          # test runner, no WordPress needed
├── editor/                # Gutenberg editor source: index.js, fields.js, icon.js, layouts.js
├── src/                   # the plugin itself; this folder is what ships
│   ├── uniblocks.php      # main file: plugin header and bootstrap
│   ├── readme.txt         # WordPress.org readme
│   ├── uninstall.php      # removes the stored options
│   ├── components/        # 144 component folders
│   ├── includes/
│   │   ├── class-uniblocks-plugin.php   # singleton: boots the engine and the REST routes
│   │   ├── engine/        # builder-agnostic core: registry, renderer, features, layouts, assets
│   │   ├── adapters/      # one class per builder (Gutenberg, Elementor, Beaver Builder)
│   │   └── api/           # layout REST routes
│   ├── assets/            # css/, js/ (builder scripts), helpers/ (frontend helpers), icons/, fonts/, placeholder.svg
│   └── templates/canvas.php   # blank canvas page template
├── tests/                 # test groups (*.php), stand-ins/ (WordPress fakes), fixtures/
└── tools/                 # icon generator (build-icons.mjs) and its source lists
```

Generated and not committed (see `.gitignore`): `vendor/`, `node_modules/`, `dist/` and the ZIP built by `npm run zip`.

## Licence

GPL-2.0-or-later. See the plugin header in `src/uniblocks.php`.
