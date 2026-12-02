# Lunara Film IMDb Guard

Private WordPress plugin source for Lunara Film IMDb validation and editorial audit tooling.

## Role

This plugin validates Review IMDb IDs against title/year data, helps fill clear matches, and provides an editorial audit surface in WordPress.

## Requirements

The plugin header in `lunara-imdb-guard.php` holds these fields. Change them there.

- Requires at least: WordPress 6.4
- Requires PHP: 7.4
- Tested up to: WordPress 7.1

The plugin needs no other plugin. It does not use Advanced Custom Fields.

## How Review data is read

The Guard reads the Review year (`_lunara_year`) and IMDb id
(`_lunara_imdb_title_id`) through one helper.

- When Lunara Film Core is active, the helper asks `Lunara_Review_Metadata::read()`.
- When Core is not active, the helper reads post meta.

An older Review can hold a field reference such as `field_lunara_year` in the
value key. The Guard never uses that text as data. It reads the value stored
under the name without the leading underscore, or treats the value as missing.

There is no bulk migration. The Guard makes one repair, on one Review at a
time. When OMDb confirms an IMDb id and `_lunara_imdb_title_id` holds no id,
the Guard saves the confirmed id to that key. The theme reads that key as it
is, so the key must hold the id. The stored year is never changed.

A year must be exactly four digits. Any other year is treated as missing: the
Guard does not ask OMDb, and the manifest line carries no year. The Review
meta box and the audit table show the stored value with the note
"not a four-digit year", so the editor can see what to correct.

## Source Locations

- Source: this repository.
- Live plugin: `/home/151589083/htdocs/wp-content/plugins/lunara-imdb-guard`
- Local batch tools: `tools/` (see `tools/README.md`). They run from a checkout and are not deployed.

## Version

The version lives in one file: the plugin header and
`LUNARA_IMDB_GUARD_VERSION` in `lunara-imdb-guard.php`.

## Secrets

The Git baseline intentionally does not include a default OMDb API key. Configure runtime access through the WordPress setting `lunara_imdb_guard_omdb_api_key` or a server-side `LUNARA_IMDB_GUARD_OMDB_API_KEY` constant.

## Verification

- Run PHP lint on `lunara-imdb-guard.php` after edits.
- Run every test after edits: `for t in tests/*.php; do php "$t"; done`. CI runs the same list.
- Confirm the admin audit/settings screen loads.
- Confirm Review edit screens still show IMDb Guard status/actions.

## Changes

### 0.4.4

- The Review year and IMDb id are read through one helper. It uses the Core reader when Core is active and post meta otherwise.
- A stored field reference such as `field_lunara_year` is no longer sent to OMDb or added to a manifest title.
- A year that is not four digits is refused before any OMDb request. The Review shows a message that names the fix, and the stored value with a note.
- When OMDb confirms an IMDb id that was read from an older storage shape, the Guard saves the id to `_lunara_imdb_title_id`. A key that already holds an id is not rewritten.
- The plugin header now states the WordPress and PHP requirements.
- `tools/` is no longer deployed to the live plugin folder.
- CI runs every `tests/*.php` file, not a named list.

### Known gap

The Guard still writes verified title, year and id pairs into the active
theme's `assets/data/imdb-title-map.json`. A theme deploy replaces that file.
Moving the map out of the theme folder needs a matching theme change and is
not part of 0.4.4.
