# Proto-theme Child

Starter child theme for sites built on [Proto-theme](https://github.com/GustavoGomez092/proto-blocks-theme). Everything that makes the site its own goes here. The parent is never edited, so it can update itself from GitHub.

## Start a site

1. Install the parent: `proto-theme-<version>.zip` from the [latest release](https://github.com/GustavoGomez092/proto-blocks-theme/releases/latest). Its folder must stay named `proto-theme`.
2. Install this theme and rename its folder to the client slug, e.g. `acme`. Do it before activating: WordPress stores menus, template edits and theme settings against the folder name.
3. In `style.css` change `Theme Name`, `Description` and `Text Domain`. Leave `Template: proto-theme` and `Update URI: false` alone.
4. Activate it, then turn on auto-updates for **Proto-theme** in Appearance > Themes > Proto-theme.
5. Make this folder the site's git repository. For WP Engine, set `WPE_ENV` and `REMOTE_PATH` in `.github/workflows/`. Those workflows deploy this theme only; the parent is installed and updated on the server.

## What goes where

| To change | Do this here |
|---|---|
| Blocks | Add folders to `proto-blocks/`. A block with the same name as a parent block replaces it. |
| Colors, fonts, type scale | Edit `tailwind-theme.css`. This file is used **instead of** the parent's, not merged with it. |
| Layout widths, editor settings | Add them to `theme.json`. It is merged over the parent's; a list such as `fontFamilies` replaces the parent's list. |
| CSS | Add it to `style.css`, which loads after the parent's. |
| Header, footer, templates | Copy the file from the parent to the same path (`parts/header.html`, `templates/page.html`) and edit the copy. Keep the `data-taxi` wrapper in templates. |
| Favicon | Add `assets/img/favicon.svg` |
| Intro animation | Add `assets/lottie/intro.json`, or turn it off with `proto_intro_enabled` in `functions.php` |
| A parent script | Copy it to the same path under `scripts/` or `assets/`. It then stops receiving parent updates, so prefer a filter. |
| Content types, fields, options pages | Add `proto-types/`, `proto-fields/`, `proto-options/` |
| PHP behaviour | Add filters to `functions.php` |

Copy only the files you change. Every file here that has a twin in the parent hides the parent's version, including its future fixes.
