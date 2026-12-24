# Lunara Film IMDb Guard

Private WordPress plugin source for Lunara Film IMDb validation and editorial audit tooling.

## Role

This plugin validates Review IMDb IDs against title/year data, helps fill clear matches, and provides an editorial audit surface in WordPress.

## Posters

- A new review gets the English-language poster that TMDB shows to a reader in
  the U.S. A film with no English poster gets the one in its original language.
- A save fills an empty poster or backdrop. It never replaces one, so a poster
  that an editor chose stays.
- The artwork changes only when the review gets the IMDb ID of another film.

## Source Locations

- Local source: `G:\lunara-backups\work\lunara-imdb-guard`
- Live plugin: `/home/151589083/htdocs/wp-content/plugins/lunara-imdb-guard`
- Continuity workspace: `C:\Users\silve_i21do49\OneDrive\Desktop\New folder`

## Version

The version lives in one file: the plugin header and
`LUNARA_IMDB_GUARD_VERSION` in `lunara-imdb-guard.php`.

## Secrets

The Git baseline intentionally does not include a default OMDb API key. Configure runtime access through the WordPress setting `lunara_imdb_guard_omdb_api_key` or a server-side `LUNARA_IMDB_GUARD_OMDB_API_KEY` constant.

## Verification

- Run PHP lint on `lunara-imdb-guard.php` after edits.
- Run each `tests/*.php` after edits.
- Confirm the admin audit/settings screen loads.
- Confirm Review edit screens still show IMDb Guard status/actions.
