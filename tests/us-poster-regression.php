<?php
/**
 * A review gets the English-language poster for the U.S., and a save keeps it.
 *
 * Before 0.4.5 the Guard took the most popular poster of every country, and it
 * did that again on each save. The Dog Stars showed "La guerra de los últimos".
 *
 * A small TMDB answers the requests below. It holds the same film with a more
 * popular Spanish poster, so a request that does not ask for the U.S. shows it.
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );

final class WP_Error {
	public function get_error_message(): string {
		return 'offline';
	}
}

final class Redirected extends Exception {
}

$GLOBALS['meta']     = array();
$GLOBALS['titles']   = array();
$GLOBALS['omdb']     = array();
$GLOBALS['tmdb']     = 'online';
$GLOBALS['requests'] = 0;

function plugin_dir_path( string $file ): string {
	return dirname( $file ) . '/';
}

function add_action(): void {
}

function absint( $value ): int {
	return abs( (int) $value );
}

function get_post_field(): string {
	return '';
}

function get_the_title( int $post_id ): string {
	return $GLOBALS['titles'][ $post_id ] ?? '';
}

function get_post_meta( int $post_id, string $key, bool $single = false ) {
	return $GLOBALS['meta'][ $post_id ][ $key ] ?? '';
}

function update_post_meta( int $post_id, string $key, $value ): void {
	$GLOBALS['meta'][ $post_id ][ $key ] = $value;
}

function delete_post_meta( int $post_id, string $key ): void {
	unset( $GLOBALS['meta'][ $post_id ][ $key ] );
}

function wp_strip_all_tags( string $text ): string {
	return strip_tags( $text );
}

function sanitize_text_field( $value ): string {
	return trim( strip_tags( (string) $value ) );
}

function esc_url_raw( string $url ): string {
	return $url;
}

function __( string $text ): string {
	return $text;
}

function current_time(): string {
	return '2026-12-24 12:00:00';
}

function trailingslashit( string $path ): string {
	return rtrim( $path, '/' ) . '/';
}

function get_stylesheet_directory(): string {
	return __DIR__ . '/no-theme-here';
}

function get_option( string $option, $default = false ) {
	return 'lunara_imdb_guard_tmdb_api_key' === $option ? 'test-key' : $default;
}

// The OMDb answer for the film of each review comes from its cache.
function get_transient( string $key ) {
	return $GLOBALS['omdb'][ $key ] ?? false;
}

function add_query_arg( array $args, string $url ): string {
	return $url . '?' . http_build_query( $args );
}

function is_wp_error( $value ): bool {
	return $value instanceof WP_Error;
}

function wp_remote_retrieve_response_code( array $response ): int {
	return $response['code'];
}

function wp_remote_retrieve_body( array $response ): string {
	return $response['body'];
}

function wp_remote_get( string $url ) {
	$GLOBALS['requests']++;

	if ( 'offline' === $GLOBALS['tmdb'] ) {
		return new WP_Error();
	}
	if ( 'busy' === $GLOBALS['tmdb'] ) {
		return array(
			'code' => 429,
			'body' => '{"status_code":25,"status_message":"Your request count is over the allowed limit."}',
		);
	}

	$films = array(
		// Most popular first, as TMDB orders them.
		'tt1000001' => array(
			'id'        => 101,
			'original'  => 'en',
			'posters'   => array( 'es' => '/la-guerra-de-los-ultimos.jpg', 'en' => '/the-dog-stars.jpg' ),
			'backdrops' => array( 'es' => '/la-guerra-wide.jpg', 'en' => '/dog-stars-wide.jpg' ),
		),
		'tt1000002' => array(
			'id'        => 102,
			'original'  => 'en',
			'posters'   => array( 'uk' => '/potyag-u-snah.jpg', 'en' => '/train-dreams.jpg' ),
			'backdrops' => array( 'en' => '/train-dreams-wide.jpg' ),
		),
		'tt1000003' => array(
			'id'        => 103,
			'original'  => 'ja',
			'posters'   => array( 'fr' => '/affiche.jpg', 'ja' => '/original.jpg' ),
			'backdrops' => array(),
		),
	);

	$path = (string) parse_url( $url, PHP_URL_PATH );
	parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $query );

	$body = array( 'movie_results' => array() );
	foreach ( $films as $imdb_id => $film ) {
		if ( '/3/find/' . $imdb_id === $path ) {
			$body = array( 'movie_results' => array( array( 'id' => $film['id'] ) ) );
		}
		if ( '/3/movie/' . $film['id'] === $path ) {
			$language = substr( $query['language'] ?? 'en-US', 0, 2 );
			$body     = array( 'id' => $film['id'] );
			foreach ( array( 'poster_path' => 'posters', 'backdrop_path' => 'backdrops' ) as $field => $kind ) {
				$body[ $field ] = $film[ $kind ][ $language ] ?? $film[ $kind ][ $film['original'] ] ?? null;
			}
		}
		if ( '/3/movie/' . $film['id'] . '/images' === $path ) {
			$body = array( 'id' => $film['id'] );
			foreach ( array( 'posters', 'backdrops' ) as $kind ) {
				$body[ $kind ] = array();
				foreach ( $film[ $kind ] as $language => $file ) {
					$body[ $kind ][] = array( 'iso_639_1' => $language, 'file_path' => $file );
				}
			}
		}
	}

	return array( 'code' => 200, 'body' => json_encode( $body ) );
}

function check_admin_referer(): void {
}

function current_user_can(): bool {
	return true;
}

function wp_get_referer(): string {
	return 'https://example.test/wp-admin/';
}

function wp_safe_redirect(): void {
	throw new Redirected();
}

require dirname( __DIR__ ) . '/lunara-imdb-guard.php';

const POSTER   = '_lunara_tmdb_poster_url';
const BACKDROP = '_lunara_tmdb_backdrop_url';
const IMDB     = '_lunara_imdb_title_id';
const TMDB     = 'https://image.tmdb.org/t/p/original';

function review( int $post_id, string $title, string $imdb_id, string $omdb_id, array $meta = array() ): void {
	$GLOBALS['titles'][ $post_id ] = $title;
	$GLOBALS['meta'][ $post_id ]   = array_merge( array( '_lunara_year' => '2026', IMDB => $imdb_id ), $meta );
	$GLOBALS['omdb'][ 'lunara_imdb_guard_v2_' . md5( strtolower( $title . '|2026' ) ) ] = array(
		'status'  => 'ok',
		'title'   => $title,
		'year'    => '2026',
		'imdb_id' => $omdb_id,
	);
}

/** Save the review in the editor. */
function save( int $post_id ): string {
	$guard  = Lunara_IMDb_Guard::instance();
	$method = new ReflectionMethod( $guard, 'validate_review' );
	$method->setAccessible( true );

	return $method->invoke( $guard, $post_id, true )['status'];
}

function same( $expected, $actual, string $message ): void {
	if ( $expected !== $actual ) {
		fwrite( STDERR, sprintf( "FAIL: %s\nExpected: %s\nActual:   %s\n", $message, var_export( $expected, true ), var_export( $actual, true ) ) );
		exit( 1 );
	}
}

// 1. A new review gets the English poster, not the more popular Spanish one.
review( 1, 'The Dog Stars', 'tt1000001', 'tt1000001' );
same( 'verified', save( 1 ), 'the review is checked' );
same( TMDB . '/the-dog-stars.jpg', get_post_meta( 1, POSTER ), 'a new review gets the English poster' );
same( TMDB . '/dog-stars-wide.jpg', get_post_meta( 1, BACKDROP ), 'a new review gets the backdrop without Spanish words' );

// 2. The Guard finds the IMDb id itself. The poster is still the English one.
review( 2, 'The Dog Stars', '', 'tt1000001' );
same( 'autofilled', save( 2 ), 'the id is filled in' );
same( TMDB . '/the-dog-stars.jpg', get_post_meta( 2, POSTER ), 'a review with a found id gets the English poster' );

// 3. A film without an English poster gets the original one, not the French one.
review( 3, 'A Film from Japan', 'tt1000003', 'tt1000003' );
save( 3 );
same( TMDB . '/original.jpg', get_post_meta( 3, POSTER ), 'no English poster: the original poster' );
same( '', get_post_meta( 3, BACKDROP ), 'no backdrop on TMDB: the place stays empty' );

// 4. A save keeps the poster of the review, whoever chose it, and asks TMDB nothing.
foreach ( array(
	'checked before 0.4.5' => array( '_lunara_imdb_guard_status' => 'verified', '_lunara_imdb_guard_expected_id' => 'tt1000001' ),
	'never checked'        => array(),
) as $label => $history ) {
	review( 4, 'The Dog Stars', 'tt1000001', 'tt1000001', $history + array( POSTER => 'https://example.test/chosen.jpg', BACKDROP => 'https://example.test/chosen-wide.jpg' ) );
	$GLOBALS['requests'] = 0;
	save( 4 );
	save( 4 );
	same( 'https://example.test/chosen.jpg', get_post_meta( 4, POSTER ), $label . ': the chosen poster stays' );
	same( 'https://example.test/chosen-wide.jpg', get_post_meta( 4, BACKDROP ), $label . ': the chosen backdrop stays' );
	same( 0, $GLOBALS['requests'], $label . ': a save with complete artwork asks TMDB nothing' );
}

// 5. Only the empty place is filled.
review( 5, 'The Dog Stars', 'tt1000001', 'tt1000001', array( POSTER => 'https://example.test/chosen.jpg' ) );
save( 5 );
same( 'https://example.test/chosen.jpg', get_post_meta( 5, POSTER ), 'the chosen poster stays when the backdrop is missing' );
same( TMDB . '/dog-stars-wide.jpg', get_post_meta( 5, BACKDROP ), 'the missing backdrop is filled' );

// 6. A corrected IMDb id brings the artwork of the right film.
foreach ( array(
	'checked before 0.4.5' => array( '_lunara_imdb_guard_status' => 'verified', '_lunara_imdb_guard_expected_id' => 'tt1000002' ),
	'checked by 0.4.5'     => array( '_lunara_imdb_guard_images_imdb_id' => 'tt1000002' ),
) as $label => $history ) {
	review( 6, 'The Dog Stars', 'tt1000001', 'tt1000001', $history + array( POSTER => TMDB . '/train-dreams.jpg', BACKDROP => TMDB . '/train-dreams-wide.jpg' ) );

	// TMDB gives no answer: nothing is lost, and the next save tries again.
	foreach ( array( 'offline', 'busy' ) as $trouble ) {
		$GLOBALS['tmdb'] = $trouble;
		save( 6 );
		same( TMDB . '/train-dreams.jpg', get_post_meta( 6, POSTER ), $label . ', TMDB ' . $trouble . ': no artwork is lost' );
	}

	$GLOBALS['tmdb'] = 'online';
	save( 6 );
	same( TMDB . '/the-dog-stars.jpg', get_post_meta( 6, POSTER ), $label . ': the poster of the right film' );
	same( TMDB . '/dog-stars-wide.jpg', get_post_meta( 6, BACKDROP ), $label . ': the backdrop of the right film' );
}

// 7. A check without a result in between changes nothing about that.
review( 9, 'Train Dreams', 'tt1000002', 'tt1000002' );
save( 9 );
same( TMDB . '/train-dreams.jpg', get_post_meta( 9, POSTER ), 'the review starts with its own film' );
$GLOBALS['titles'][9] = 'The Dog Stars';
$GLOBALS['omdb'][ 'lunara_imdb_guard_v2_' . md5( 'the dog stars|2026' ) ] = array( 'status' => 'not_found' );
same( 'no_match', save( 9 ), 'OMDb finds nothing' );
review( 9, 'The Dog Stars', 'tt1000001', 'tt1000001', array_diff_key( $GLOBALS['meta'][9], array( IMDB => '' ) ) );
save( 9 );
same( TMDB . '/the-dog-stars.jpg', get_post_meta( 9, POSTER ), 'the review changes to another film after a check without a result' );

// 8. The same after the id did not match first: by hand, and with "Apply Match".
$wrong_film = array( POSTER => TMDB . '/train-dreams.jpg', BACKDROP => TMDB . '/train-dreams-wide.jpg' );

review( 7, 'The Dog Stars', 'tt1000002', 'tt1000001', $wrong_film );
same( 'mismatch', save( 7 ), 'the wrong id is reported' );
same( TMDB . '/train-dreams.jpg', get_post_meta( 7, POSTER ), 'a report changes no artwork' );
update_post_meta( 7, IMDB, 'tt1000001' );
save( 7 );
same( TMDB . '/the-dog-stars.jpg', get_post_meta( 7, POSTER ), 'the id corrected by hand brings the right poster' );

review( 8, 'The Dog Stars', 'tt1000002', 'tt1000001', $wrong_film + array( '_lunara_imdb_guard_status' => 'mismatch', '_lunara_imdb_guard_expected_id' => 'tt1000001' ) );
$_GET['post_id'] = '8';
try {
	Lunara_IMDb_Guard::instance()->handle_apply_request();
} catch ( Redirected $done ) {
	unset( $done );
}
same( 'tt1000001', get_post_meta( 8, IMDB ), '"Apply Match" stores the right id' );
same( TMDB . '/the-dog-stars.jpg', get_post_meta( 8, POSTER ), '"Apply Match" brings the right poster' );

echo "U.S. poster regression passed.\n";
