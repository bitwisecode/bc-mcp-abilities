<?php
/**
 * Real Rank Math metadata integration, disposable WordPress only.
 *
 * @package BCMCPAbilities
 */
if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_CLI' ) ) {
	exit( 1 );
}
$assert = static function ( $ok, $message ) {
	if ( ! $ok ) {
		WP_CLI::error( $message );
	}
};
$assert( defined( 'RANK_MATH_VERSION' ), 'Rank Math must be active.' );
$admin = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
$assert( ! empty( $admin ), 'Administrator is required.' );
wp_set_current_user( $admin[0]->ID );
$old = get_option( BC_MCP_Abilities_Admin::OPTION, array() );
update_option( BC_MCP_Abilities_Admin::OPTION, array( 'rank-math-update' ) );
$id = wp_insert_post( array( 'post_title' => 'Rank Math test fixture', 'post_status' => 'draft', 'post_type' => 'post' ), true );
$assert( ! is_wp_error( $id ) && $id > 0, 'Fixture failed.' );
update_post_meta( $id, 'rank_math_robots', array( 'noindex' ) );
$read = wp_get_ability( 'bc-mcp-abilities/rank-math-read' )->execute( array( 'post_id' => $id ) );
$assert( ! is_wp_error( $read ), 'Rank Math read failed.' );
$input = array(
	'post_id'           => $id,
	'expected_revision' => $read['data']['revision'],
	'title'             => '%title% %sep% %sitename%',
	'description'       => 'Temporary test description',
	'focus_keyword'     => 'test keyword',
);
$result = wp_get_ability( 'bc-mcp-abilities/rank-math-update' )->execute( $input );
$assert( ! is_wp_error( $result ), 'Rank Math write failed.' );
$assert( $input['title'] === get_post_meta( $id, 'rank_math_title', true ), 'Rank Math variables corrupted.' );
$assert( $input['description'] === get_post_meta( $id, 'rank_math_description', true ), 'Description mismatch.' );
$assert( array( 'noindex' ) === get_post_meta( $id, 'rank_math_robots', true ), 'Non-allowlisted meta was modified.' );
$assert( is_wp_error( wp_get_ability( 'bc-mcp-abilities/rank-math-update' )->execute( $input ) ), 'Stale SEO write accepted.' );
wp_delete_post( $id, true );
update_option( BC_MCP_Abilities_Admin::OPTION, $old );
WP_CLI::success( 'Real Rank Math metadata, variables, revision checks and non-allowlisted fields passed.' );
