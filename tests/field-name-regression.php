<?php
/**
 * The name of a field is no year and no IMDb ID.
 *
 * A field plugin can leave "field_lunara_year" in the place of the year. The
 * Guard then asked OMDb for a film of the year "field_lunara_year", found
 * nothing, and said "No Match" for a review with a correct ID.
 *
 * Run with: php tests/field-name-regression.php
 */

declare( strict_types=1 );

// The small WordPress, the OMDb answers and the helpers of the poster test.
ob_start();
require __DIR__ . '/us-poster-regression.php';
ob_end_clean();

$artwork = array( POSTER => 'https://example.test/chosen.jpg', BACKDROP => 'https://example.test/chosen-wide.jpg' );

// 1. Without Lunara Film Core: the field counts as empty, so no wrong search.
foreach ( array( 'field_lunara_year', 'http://field_lunara_year', 'field_5f2a91c0d7e11' ) as $name ) {
	review( 20, 'The Dog Stars', 'tt1000001', 'tt1000001', $artwork + array( '_lunara_year' => $name ) );
	same( 'incomplete', save( 20 ), 'a field name in place of the year is a missing year: ' . $name );
}
review( 21, 'The Dog Stars', 'field_lunara_imdb_title_id', 'tt1000001', $artwork );
same( 'autofilled', save( 21 ), 'a field name in place of the ID is a missing ID' );
same( 'tt1000001', get_post_meta( 21, IMDB ), 'the right ID takes its place' );

// 2. With Core: the real value stands behind the field name.
final class Lunara_Review_Metadata {
	public static function read( int $post_id, string $key ): string {
		$value = (string) get_post_meta( $post_id, $key );
		return 0 === strpos( $value, 'field_' ) ? (string) get_post_meta( $post_id, ltrim( $key, '_' ) ) : $value;
	}
}
review( 22, 'The Dog Stars', 'tt1000001', 'tt1000001', $artwork + array( '_lunara_year' => 'field_lunara_year', 'lunara_year' => '2026' ) );
same( 'verified', save( 22 ), 'the Guard uses the real year that Core finds' );

// 3. A normal review is checked as before.
review( 23, 'The Dog Stars', 'tt1000001', 'tt1000001', $artwork );
same( 'verified', save( 23 ), 'a review with a year and an ID is checked as before' );

echo "Field name regression passed.\n";
