<?php
/**
 * Review year and IMDb id: an old field reference is never used as data.
 *
 * Older Reviews can hold "field_lunara_year" in the "_lunara_year" value
 * key. The Guard used to send that text to OMDb as the year and add it to
 * manifest titles. This test stores that shape and checks what the Guard
 * asks OMDb, what it stores, what the editor sees and what the manifest
 * holds. It runs first with Core absent (plain post meta) and then with a
 * Core reader loaded.
 *
 * Run: php tests/review-year-reference-regression.php
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );
define( 'DAY_IN_SECONDS', 86400 );
define( 'HOUR_IN_SECONDS', 3600 );

$GLOBALS['lunara_test_content']   = array();
$GLOBALS['lunara_test_meta']      = array();
$GLOBALS['lunara_test_titles']    = array();
$GLOBALS['lunara_test_reviews']   = array();
$GLOBALS['lunara_test_requests']  = array();
$GLOBALS['lunara_test_omdb']      = array();
$GLOBALS['lunara_test_core']      = array();
$GLOBALS['lunara_test_core_read'] = array();
$GLOBALS['lunara_test_writes']    = array();

class WP_Error {
	/** @var string */
	private $message;

	public function __construct( string $code = '', string $message = '' ) {
		$this->message = $message;
	}

	public function get_error_message(): string {
		return $this->message;
	}
}

function plugin_dir_path( string $file ): string {
	return trailingslashit( dirname( $file ) );
}

function trailingslashit( string $path ): string {
	return rtrim( $path, '/\\' ) . '/';
}

function add_action(): void {
}

function __( string $text ): string {
	return $text;
}

function absint( $value ): int {
	return abs( (int) $value );
}

function get_post_field( string $field, int $post_id ) {
	return 'post_content' === $field ? ( $GLOBALS['lunara_test_content'][ $post_id ] ?? '' ) : '';
}

function get_post_meta( int $post_id, string $key, bool $single = false ) {
	return $GLOBALS['lunara_test_meta'][ $post_id ][ $key ] ?? '';
}

function update_post_meta( int $post_id, string $key, $value ): void {
	$GLOBALS['lunara_test_meta'][ $post_id ][ $key ] = $value;
	$GLOBALS['lunara_test_writes'][]                 = array( $post_id, $key );
}

function delete_post_meta( int $post_id, string $key ): void {
	unset( $GLOBALS['lunara_test_meta'][ $post_id ][ $key ] );
}

function get_the_title( int $post_id ): string {
	return $GLOBALS['lunara_test_titles'][ $post_id ] ?? '';
}

function get_posts( array $args ): array {
	return $GLOBALS['lunara_test_reviews'];
}

function wp_strip_all_tags( string $text ): string {
	return strip_tags( $text );
}

function sanitize_text_field( $value ): string {
	return trim( strip_tags( (string) $value ) );
}

function sanitize_key( $value ): string {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) );
}

function remove_accents( string $text ): string {
	return $text;
}

function current_time(): string {
	return '2026-12-02 12:00:00';
}

function get_transient( string $key ): bool {
	return false;
}

function set_transient( string $key, $value, int $expiration = 0 ): bool {
	return true;
}

/** The OMDb key is set. The TMDB key is not, so no artwork request is made. */
function get_option( string $option, $default = false ) {
	return 'lunara_imdb_guard_omdb_api_key' === $option ? 'test-omdb-key' : $default;
}

/** No theme map exists at this path, so the map file is never written. */
function get_stylesheet_directory(): string {
	return __DIR__ . '/no-such-theme-directory';
}

function add_query_arg( array $args, string $url ): string {
	return $url . '?' . http_build_query( $args );
}

function is_wp_error( $thing ): bool {
	return $thing instanceof WP_Error;
}

/** Record every outbound request and answer with the OMDb fixture. */
function wp_remote_get( string $url, array $args = array() ): array {
	$query = array();
	parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $query );
	$GLOBALS['lunara_test_requests'][] = array(
		'host'  => (string) parse_url( $url, PHP_URL_HOST ),
		'query' => $query,
	);

	return array( 'body' => (string) json_encode( $GLOBALS['lunara_test_omdb'] ) );
}

function wp_remote_retrieve_body( array $response ): string {
	return (string) ( $response['body'] ?? '' );
}

// The meta box prints through these. Escaping is real, so a test can tell
// stored text from markup.

function esc_html( $text ): string {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_attr( $text ): string {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_url( $url ): string {
	return htmlspecialchars( (string) $url, ENT_QUOTES, 'UTF-8' );
}

function esc_html__( string $text ): string {
	return esc_html( $text );
}

function esc_html_e( string $text ): void {
	echo esc_html( $text );
}

function esc_attr_e( string $text ): void {
	echo esc_attr( $text );
}

function admin_url( string $path = '' ): string {
	return 'https://example.test/wp-admin/' . $path;
}

function wp_nonce_url( string $url, $action = -1 ): string {
	return $url . '&_wpnonce=test';
}

function wp_nonce_field(): void {
}

require dirname( __DIR__ ) . '/lunara-imdb-guard.php';

function invoke_private( object $object, string $method, array $arguments = array() ) {
	$reflection = new ReflectionMethod( $object, $method );

	return $reflection->invokeArgs( $object, $arguments );
}

function assert_same( $expected, $actual, string $message ): void {
	if ( $expected !== $actual ) {
		fwrite(
			STDERR,
			sprintf(
				"FAIL: %s\nExpected: %s\nActual: %s\n",
				$message,
				var_export( $expected, true ),
				var_export( $actual, true )
			)
		);
		exit( 1 );
	}
}

/**
 * Store one Review and forget earlier requests.
 *
 * @param int                  $post_id Review id.
 * @param string               $title   Post title.
 * @param array<string,mixed>  $meta    Post meta.
 * @param string               $content Post content.
 */
function seed_review( int $post_id, string $title, array $meta, string $content = '<p>Body with no header comment.</p>' ): void {
	$GLOBALS['lunara_test_titles'][ $post_id ]  = $title;
	$GLOBALS['lunara_test_meta'][ $post_id ]    = $meta;
	$GLOBALS['lunara_test_content'][ $post_id ] = $content;
	$GLOBALS['lunara_test_requests']            = array();
}

/**
 * Store one Review, forget earlier requests and writes, then validate it.
 *
 * @param object              $guard     The Guard.
 * @param int                 $post_id   Review id.
 * @param array<string,mixed> $meta      Post meta.
 * @param bool                $auto_fill Whether a missing id may be filled.
 * @return array<string,mixed> The validation result.
 */
function seed_and_validate( object $guard, int $post_id, array $meta, bool $auto_fill ): array {
	seed_review( $post_id, 'Toy Story', $meta );
	$GLOBALS['lunara_test_writes'] = array();

	return invoke_private( $guard, 'validate_review', array( $post_id, $auto_fill ) );
}

/** Tell whether the last validation wrote the IMDb id value key of a Review. */
function imdb_id_key_was_written( int $post_id ): bool {
	return in_array( array( $post_id, '_lunara_imdb_title_id' ), $GLOBALS['lunara_test_writes'], true );
}

/**
 * Render the Review meta box and return the text of one labelled line.
 *
 * @param object $guard   The Guard.
 * @param int    $post_id Review id.
 * @param string $label   The bold label that starts the line.
 * @return string The line after its label, tags removed, entities decoded.
 */
function meta_box_line( object $guard, int $post_id, string $label ): string {
	$post     = new stdClass();
	$post->ID = $post_id;

	ob_start();
	$guard->render_meta_box( $post );
	$html = (string) ob_get_clean();

	if ( 1 !== preg_match( '#<p[^>]*><strong>' . preg_quote( $label, '#' ) . '</strong><br>(.*?)</p>#s', $html, $match ) ) {
		fwrite( STDERR, 'FAIL: the meta box has no "' . $label . '" line.' . "\n" );
		exit( 1 );
	}

	return html_entity_decode( trim( strip_tags( $match[1] ) ), ENT_QUOTES, 'UTF-8' );
}

/** @return array<int,string> The year sent on each OMDb request. */
function omdb_years_asked(): array {
	$years = array();
	foreach ( $GLOBALS['lunara_test_requests'] as $request ) {
		if ( 'www.omdbapi.com' === $request['host'] ) {
			$years[] = (string) ( $request['query']['y'] ?? '' );
		}
	}

	return $years;
}

$guard = Lunara_IMDb_Guard::instance();

$GLOBALS['lunara_test_omdb'] = array(
	'Response' => 'True',
	'Title'    => 'Toy Story',
	'Year'     => '1995',
	'imdbID'   => 'tt0114709',
);

// --- Core absent: plain post meta ------------------------------------------

assert_same( false, class_exists( 'Lunara_Review_Metadata' ), 'the first half runs with Core absent' );

// Control: a plain four-digit year reaches OMDb.
seed_review( 10, 'Toy Story', array( '_lunara_year' => '1995' ) );
$result = invoke_private( $guard, 'validate_review', array( 10, false ) );
assert_same( array( '1995' ), omdb_years_asked(), 'a four-digit year is sent to OMDb once' );
assert_same( 'missing', $result['status'], 'a clean match with no stored id reports a missing id' );
assert_same( 'tt0114709', $result['expected_id'], 'the OMDb id is offered as the suggestion' );

// The stale reference, with no other source for the year.
seed_review( 11, 'Toy Story', array( '_lunara_year' => 'field_lunara_year' ) );
$result = invoke_private( $guard, 'validate_review', array( 11, false ) );
assert_same( array(), $GLOBALS['lunara_test_requests'], 'a stored field reference makes no outbound request' );
assert_same( 'incomplete', $result['status'], 'a stored field reference reads as a missing year' );
assert_same( 'incomplete', $GLOBALS['lunara_test_meta'][11]['_lunara_imdb_guard_status'], 'the incomplete state is stored on the Review' );
assert_same( 'field_lunara_year', $GLOBALS['lunara_test_meta'][11]['_lunara_year'], 'the stored year is left as it was' );

// The stale reference, with the real year under the old name.
seed_review(
	12,
	'Toy Story',
	array(
		'_lunara_year' => 'field_lunara_year',
		'lunara_year'  => '1995',
	)
);
$result = invoke_private( $guard, 'validate_review', array( 12, false ) );
assert_same( array( '1995' ), omdb_years_asked(), 'the year under the old name is used when the value key holds a reference' );
assert_same( 'missing', $result['status'], 'the old-name year validates like a plain year' );

// The stale reference, with the year in the Review header comment.
seed_review( 13, 'A Different Headline', array( '_lunara_year' => 'field_lunara_year' ), '<!-- Toy Story (1995) | IMDb: tt0114709 -->' );
$result = invoke_private( $guard, 'validate_review', array( 13, false ) );
assert_same( array( '1995' ), omdb_years_asked(), 'the header year is used when the stored year is a reference' );
assert_same( 'missing', $result['status'], 'the header year validates like a plain year' );

// A year that is not four digits never reaches OMDb.
$bad_years = array( '95', '19955', '1995-11-22', 'nineteen ninety-five', '1995a', "19\n95" );
$post_id   = 20;
foreach ( $bad_years as $bad_year ) {
	seed_review( $post_id, 'Toy Story', array( '_lunara_year' => $bad_year ) );
	$result = invoke_private( $guard, 'validate_review', array( $post_id, true ) );
	assert_same( array(), $GLOBALS['lunara_test_requests'], var_export( $bad_year, true ) . ' makes no outbound request' );
	assert_same( 'incomplete', $result['status'], var_export( $bad_year, true ) . ' leaves the Review incomplete' );
	assert_same( false, isset( $GLOBALS['lunara_test_meta'][ $post_id ]['_lunara_imdb_title_id'] ), var_export( $bad_year, true ) . ' auto-fills no IMDb id' );
	assert_same(
		'The release year on this Review is not a four-digit year. Correct it, then validate again.',
		$GLOBALS['lunara_test_meta'][ $post_id ]['_lunara_imdb_guard_message'],
		var_export( $bad_year, true ) . ' tells the editor what to correct'
	);
	$post_id++;
}

// The lookup itself refuses a reference, whoever calls it.
$GLOBALS['lunara_test_requests'] = array();
$lookup = invoke_private( $guard, 'lookup_omdb', array( 'Toy Story', 'field_lunara_year' ) );
assert_same( array(), $GLOBALS['lunara_test_requests'], 'the OMDb lookup refuses a year that is not four digits' );
assert_same( 'error', $lookup['status'], 'a refused lookup reports an error, not a failed match' );

// IMDb id: a reference in the value key is not an id.
$reference_only = array(
	'_lunara_year'          => '1995',
	'_lunara_imdb_title_id' => 'field_lunara_imdb_title_id',
);
$result = seed_and_validate( $guard, 30, $reference_only, false );
assert_same( 'missing', $result['status'], 'a reference in the IMDb id key reads as a missing id' );
assert_same( 'field_lunara_imdb_title_id', $GLOBALS['lunara_test_meta'][30]['_lunara_imdb_title_id'], 'a check that may not fill ids leaves the key as it was' );

$result = seed_and_validate( $guard, 31, $reference_only, true );
assert_same( 'autofilled', $result['status'], 'a reference with no id behind it is auto-filled like a missing id' );
assert_same( 'tt0114709', $GLOBALS['lunara_test_meta'][31]['_lunara_imdb_title_id'], 'the auto-filled id replaces the reference in the value key' );

// The reference, with the real id under the old name. The Guard checks that
// id. Other code reads the value key as it is, so the key must end up
// holding the id on every path that verifies it.
$reference_and_old_name = array(
	'_lunara_year'          => '1995',
	'_lunara_imdb_title_id' => 'field_lunara_imdb_title_id',
	'lunara_imdb_title_id'  => 'tt0114709',
);
foreach ( array( 32 => true, 33 => false ) as $post_id => $auto_fill ) {
	$path   = $auto_fill ? 'on save' : 'on a manual check';
	$result = seed_and_validate( $guard, $post_id, $reference_and_old_name, $auto_fill );
	assert_same( 'verified', $result['status'], 'the id under the old name is checked ' . $path );
	assert_same( 'tt0114709', $GLOBALS['lunara_test_meta'][ $post_id ]['_lunara_imdb_title_id'], 'the verified id replaces the reference in the value key ' . $path );
	assert_same( 'tt0114709', $GLOBALS['lunara_test_meta'][ $post_id ]['lunara_imdb_title_id'], 'the old-name value is left as it was ' . $path );
	assert_same( 'tt0114709', meta_box_line( $guard, $post_id, 'Current IMDb ID' ), 'the meta box shows the id the value key now holds ' . $path );
	assert_same(
		true,
		false !== strpos( $GLOBALS['lunara_test_meta'][ $post_id ]['_lunara_imdb_guard_message'], 'IMDb Guard saved it there' ),
		'the stored message tells the editor the id was saved ' . $path
	);

	// A second pass finds the id in place and writes nothing more to it.
	$GLOBALS['lunara_test_writes'] = array();
	$result                        = invoke_private( $guard, 'validate_review', array( $post_id, $auto_fill ) );
	assert_same( 'verified', $result['status'], 'the repaired Review verifies again ' . $path );
	assert_same( false, imdb_id_key_was_written( $post_id ), 'a value key that holds the id is not written again ' . $path );
}

// A value key that already holds the id, in either accepted form, is not rewritten.
foreach ( array( 34 => 'tt0114709', 35 => 'https://www.imdb.com/title/tt0114709/' ) as $post_id => $stored_id ) {
	$result = seed_and_validate(
		$guard,
		$post_id,
		array(
			'_lunara_year'          => '1995',
			'_lunara_imdb_title_id' => $stored_id,
		),
		true
	);
	assert_same( 'verified', $result['status'], $stored_id . ' verifies' );
	assert_same( false, imdb_id_key_was_written( $post_id ), $stored_id . ' is left as stored' );
	assert_same( $stored_id, $GLOBALS['lunara_test_meta'][ $post_id ]['_lunara_imdb_title_id'], $stored_id . ' is unchanged' );
}

// An old-name id that OMDb does not confirm is never copied into the value key.
$result = seed_and_validate(
	$guard,
	36,
	array(
		'_lunara_year'          => '1995',
		'_lunara_imdb_title_id' => 'field_lunara_imdb_title_id',
		'lunara_imdb_title_id'  => 'tt9999999',
	),
	true
);
assert_same( 'mismatch', $result['status'], 'an old-name id that differs from OMDb is a mismatch' );
assert_same( 'tt0114709', $result['expected_id'], 'the OMDb id is offered for the mismatch' );
assert_same( 'field_lunara_imdb_title_id', $GLOBALS['lunara_test_meta'][36]['_lunara_imdb_title_id'], 'a mismatch leaves the value key for the editor to decide' );

$result = seed_and_validate( $guard, 37, array( '_lunara_year' => '1995' ), true );
assert_same( 'autofilled', $result['status'], 'a clean match still auto-fills a missing id' );
assert_same( 'tt0114709', $GLOBALS['lunara_test_meta'][37]['_lunara_imdb_title_id'], 'the auto-filled id is written to the value key' );

// What the editor sees for the year. A stored year that is not four digits
// is shown with a note, next to the message that asks for the correction.
seed_review( 80, 'Toy Story', array( '_lunara_year' => '1995' ) );
assert_same( '1995', meta_box_line( $guard, 80, 'Review Year' ), 'the meta box shows a four-digit year as it is' );
assert_same( '1995', invoke_private( $guard, 'get_review_year_label', array( 80 ) ), 'the audit table shows a four-digit year as it is' );

seed_review( 81, 'Toy Story', array( '_lunara_year' => '95' ) );
invoke_private( $guard, 'validate_review', array( 81, true ) );
assert_same( '95 (not a four-digit year)', meta_box_line( $guard, 81, 'Review Year' ), 'the meta box shows the stored year that needs correcting' );
assert_same( '95 (not a four-digit year)', invoke_private( $guard, 'get_review_year_label', array( 81 ) ), 'the audit table shows the stored year that needs correcting' );

seed_review( 82, 'Toy Story', array( '_lunara_year' => '<b>1995</b>' ) );
assert_same( '<b>1995</b> (not a four-digit year)', meta_box_line( $guard, 82, 'Review Year' ), 'a stored year with markup is printed as text, not as markup' );

seed_review( 83, 'Toy Story', array() );
assert_same( 'Missing year meta', meta_box_line( $guard, 83, 'Review Year' ), 'the meta box says the year is missing only when none is stored' );
assert_same( '', invoke_private( $guard, 'get_review_year_label', array( 83 ) ), 'the audit table leaves the year cell empty when none is stored' );

seed_review( 84, 'Toy Story', array( '_lunara_year' => 'field_lunara_year' ) );
assert_same( 'Missing year meta', meta_box_line( $guard, 84, 'Review Year' ), 'a field reference is not shown to the editor as a year' );

seed_review(
	85,
	'Toy Story',
	array(
		'_lunara_year' => 'field_lunara_year',
		'lunara_year'  => '1995',
	)
);
assert_same( '1995', meta_box_line( $guard, 85, 'Review Year' ), 'the meta box shows the year stored under the old name' );

// Manifest lines.
seed_review(
	40,
	'Toy Story',
	array(
		'_lunara_year'          => 'field_lunara_year',
		'_lunara_imdb_title_id' => 'tt0114709',
	)
);
seed_review(
	41,
	'The Matrix',
	array(
		'_lunara_year'          => '1999',
		'_lunara_imdb_title_id' => 'tt0133093',
	)
);
seed_review(
	42,
	'Heat (1995)',
	array(
		'_lunara_year'          => '1995',
		'_lunara_imdb_title_id' => 'https://www.imdb.com/title/tt0113277/',
	)
);
seed_review(
	43,
	'Alien',
	array(
		'_lunara_year'          => '79',
		'_lunara_imdb_title_id' => 'tt0078748',
	)
);
seed_review(
	44,
	'No Id Yet',
	array(
		'_lunara_year'          => '2024',
		'_lunara_imdb_title_id' => 'field_lunara_imdb_title_id',
	)
);
seed_review(
	45,
	'Has A Poster',
	array(
		'_lunara_year'            => '2020',
		'_lunara_imdb_title_id'   => 'tt1234567',
		'_lunara_tmdb_poster_url' => 'https://image.tmdb.org/t/p/original/poster.jpg',
	)
);
$GLOBALS['lunara_test_reviews'] = array( 40, 41, 42, 43, 44, 45 );

assert_same(
	array(
		'tt0114709 | Toy Story',
		'tt0133093 | The Matrix (1999)',
		'tt0113277 | Heat (1995)',
		'tt0078748 | Alien',
	),
	invoke_private( $guard, 'build_review_manifest_lines', array( 'missing' ) ),
	'manifest lines carry a four-digit year or no year, and skip Reviews with no id or with a poster'
);
assert_same(
	'tt1234567 | Has A Poster (2020)',
	invoke_private( $guard, 'build_review_manifest_lines', array( 'all' ) )[4],
	'the "all" scope keeps a Review that already has a poster'
);

// --- Core loaded: the Core reader is the source -----------------------------

/**
 * Declare a stand-in for Core's reader. It answers from its own table, so a
 * value that only this reader knows proves the Guard asked it.
 */
function load_core_reader_stub(): void {
	final class Lunara_Review_Metadata {
		public static function read( $post_id, $key ) {
			$GLOBALS['lunara_test_core_read'][] = array( (int) $post_id, (string) $key );

			return (string) ( $GLOBALS['lunara_test_core'][ (int) $post_id ][ (string) $key ] ?? '' );
		}
	}
}
load_core_reader_stub();

// Raw meta holds the reference. Only Core knows the year and the id.
seed_review(
	50,
	'Toy Story',
	array(
		'_lunara_year'          => 'field_lunara_year',
		'_lunara_imdb_title_id' => 'field_lunara_imdb_title_id',
	)
);
$GLOBALS['lunara_test_core'][50] = array(
	'_lunara_year'          => '1995',
	'_lunara_imdb_title_id' => 'tt0114709',
);
$GLOBALS['lunara_test_core_read'] = array();
$result                           = invoke_private( $guard, 'validate_review', array( 50, false ) );
assert_same( array( '1995' ), omdb_years_asked(), 'with Core loaded the year Core resolves is sent to OMDb' );
assert_same( 'verified', $result['status'], 'with Core loaded the id Core resolves is the one checked' );
assert_same( true, in_array( array( 50, '_lunara_year' ), $GLOBALS['lunara_test_core_read'], true ), 'the year is read through the Core reader' );
assert_same( true, in_array( array( 50, '_lunara_imdb_title_id' ), $GLOBALS['lunara_test_core_read'], true ), 'the IMDb id is read through the Core reader' );
assert_same( 'tt0114709', $GLOBALS['lunara_test_meta'][50]['_lunara_imdb_title_id'], 'with Core loaded the verified id replaces the reference in the value key' );
assert_same( 'field_lunara_year', $GLOBALS['lunara_test_meta'][50]['_lunara_year'], 'with Core loaded the stored year is left as it was' );

// With Core loaded, a value key that holds the id is not written again.
seed_review(
	52,
	'Toy Story',
	array(
		'_lunara_year'          => '1995',
		'_lunara_imdb_title_id' => 'tt0114709',
	)
);
$GLOBALS['lunara_test_core'][52] = array(
	'_lunara_year'          => '1995',
	'_lunara_imdb_title_id' => 'tt0114709',
);
$GLOBALS['lunara_test_writes']   = array();
$result                          = invoke_private( $guard, 'validate_review', array( 52, true ) );
assert_same( 'verified', $result['status'], 'with Core loaded a stored id verifies' );
assert_same( false, imdb_id_key_was_written( 52 ), 'with Core loaded a value key that holds the id is not written again' );

// With Core loaded, an id OMDb does not confirm is never copied into the value key.
seed_review(
	53,
	'Toy Story',
	array(
		'_lunara_year'          => '1995',
		'_lunara_imdb_title_id' => 'field_lunara_imdb_title_id',
	)
);
$GLOBALS['lunara_test_core'][53] = array(
	'_lunara_year'          => '1995',
	'_lunara_imdb_title_id' => 'tt9999999',
);
$result                          = invoke_private( $guard, 'validate_review', array( 53, true ) );
assert_same( 'mismatch', $result['status'], 'with Core loaded an id that differs from OMDb is a mismatch' );
assert_same( 'field_lunara_imdb_title_id', $GLOBALS['lunara_test_meta'][53]['_lunara_imdb_title_id'], 'with Core loaded a mismatch leaves the value key for the editor to decide' );

// The year label reads through Core as well.
seed_review( 54, 'Toy Story', array( '_lunara_year' => '1995' ) );
$GLOBALS['lunara_test_core'][54] = array( '_lunara_year' => '95' );
assert_same( '95 (not a four-digit year)', meta_box_line( $guard, 54, 'Review Year' ), 'with Core loaded the meta box shows the year Core reports' );

// Core reports no year: plain meta is not used behind its back.
seed_review( 51, 'Toy Story', array( '_lunara_year' => '1995' ) );
$GLOBALS['lunara_test_core'][51] = array( '_lunara_year' => '' );
$result                          = invoke_private( $guard, 'validate_review', array( 51, false ) );
assert_same( array(), $GLOBALS['lunara_test_requests'], 'an empty year from Core makes no outbound request' );
assert_same( 'incomplete', $result['status'], 'an empty year from Core leaves the Review incomplete' );

// A reference or a malformed year from Core is still refused.
foreach ( array( 'field_lunara_year', '1995.5', '0x7CB' ) as $index => $core_year ) {
	$post_id = 60 + $index;
	seed_review( $post_id, 'Toy Story', array() );
	$GLOBALS['lunara_test_core'][ $post_id ] = array( '_lunara_year' => $core_year );
	$result                                  = invoke_private( $guard, 'validate_review', array( $post_id, false ) );
	assert_same( array(), $GLOBALS['lunara_test_requests'], $core_year . ' from Core makes no outbound request' );
	assert_same( 'incomplete', $result['status'], $core_year . ' from Core leaves the Review incomplete' );
}

// The manifest reads through Core as well.
seed_review(
	70,
	'Toy Story',
	array(
		'_lunara_year'          => 'field_lunara_year',
		'_lunara_imdb_title_id' => 'field_lunara_imdb_title_id',
	)
);
$GLOBALS['lunara_test_core'][70] = array(
	'_lunara_year'          => '1995',
	'_lunara_imdb_title_id' => 'tt0114709',
);
$GLOBALS['lunara_test_reviews']  = array( 70 );
assert_same(
	array( 'tt0114709 | Toy Story (1995)' ),
	invoke_private( $guard, 'build_review_manifest_lines', array( 'all' ) ),
	'with Core loaded the manifest carries the year and id Core resolves'
);

fwrite( STDOUT, "Review year reference regression passed.\n" );
