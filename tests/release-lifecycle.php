<?php
/**
 * Verify installed ZIP deactivation, reactivation and uninstall behavior.
 * Execute only in a disposable test installation.
 *
 * @package BCMCPAbilities
 */
if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_CLI' ) ) {
	exit( 1 );
}
$assert = static function ( $condition, $message ) {
	if ( ! $condition ) {
		WP_CLI::error( $message );
	}
};
$mode = $args[0] ?? '';
$user = get_user_by( 'login', 'bc_e2e_admin' );
$assert( $user, 'Disposable test user required.' );
$token = str_repeat( 'a', 64 );
$key = 'bc_mcp_access_' . hash( 'sha256', $token );
$grant = str_repeat( 'b', 32 );
$client = 'bc_lifecycle_fixture';
if ( 'seed' === $mode ) {
	$assert( class_exists( 'BC_MCP_Abilities_OAuth' ), 'Public ZIP must be active.' );
	$id = wp_insert_post( array( 'post_title' => 'Lifecycle retained content', 'post_content' => 'Keep this ordinary content.', 'post_status' => 'draft' ), true );
	$assert( ! is_wp_error( $id ) && $id > 0, 'Content fixture failed.' );
	$media = wp_insert_attachment( array( 'post_title' => 'Lifecycle retained media', 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ), false, $id, true );
	$assert( ! is_wp_error( $media ) && $media > 0, 'Media fixture failed.' );
	update_option( 'bc_test_lifecycle_fixture', array( $id, $media ) );
	update_post_meta( $id, 'rank_math_title', 'Keep this SEO title' );
	update_post_meta( $id, '_bc_mcp_abilities_elementor_undo', array( 'fixture' => true ) );
	update_option( 'bc_mcp_abilities_enabled_writes', array( 'create-draft' ) );
	update_option( 'bc_mcp_abilities_disabled_reads', array( 'list-media' ) );
	update_option( 'bc_mcp_oauth_registered_clients', array( $client => array( 'client_name' => 'Lifecycle fixture', 'created_at' => time(), 'last_used_at' => time(), 'redirect_uris' => array( 'https://chatgpt.com/connector_platform_oauth_redirect' ) ) ) );
	update_user_option( $user->ID, 'bc_mcp_oauth_grants', array( $grant => array( 'client' => $client, 'created_at' => time(), 'last_used_at' => time() ) ) );
	set_transient( $key, array( 'user_id' => $user->ID, 'client' => $client, 'grant' => $grant, 'scope' => 'mcp offline_access', 'resource' => BC_MCP_Abilities_Server::endpoint() ), HOUR_IN_SECONDS );
	set_transient( 'bc_mcp_psi_fixture', 'temporary', HOUR_IN_SECONDS );
	update_option( 'bc_mcp_used_fixture', time() );
	$_SERVER['HTTPS'] = 'on';
	$assert( (int) $user->ID === BC_MCP_Abilities_OAuth::bearer_user( 'Bearer ' . $token ), 'Fixture token must work before deactivation.' );
	WP_CLI::success( 'Lifecycle fixtures created.' );
	return;
}
if ( 'inactive' === $mode ) {
	$assert( ! class_exists( 'BC_MCP_Abilities_OAuth' ), 'Plugin is still active.' );
	$assert( ! get_user_option( 'bc_mcp_oauth_grants', $user->ID ), 'Deactivation left an OAuth grant.' );
	$assert( ! wp_next_scheduled( 'bc_mcp_prune_activity' ), 'Deactivation left the scheduled prune event.' );
	$assert( array( 'create-draft' ) === get_option( 'bc_mcp_abilities_enabled_writes' ), 'Deactivation unexpectedly erased permissions.' );
	WP_CLI::success( 'Deactivation revoked grants and retained permissions.' );
	return;
}
if ( 'reactivated' === $mode ) {
	$_SERVER['HTTPS'] = 'on';
	$assert( class_exists( 'BC_MCP_Abilities_OAuth' ), 'Reactivation failed.' );
	$assert( is_wp_error( BC_MCP_Abilities_OAuth::bearer_user( 'Bearer ' . $token ) ), 'Old token resurrected after reactivation.' );
	$assert( array( 'list-media' ) === get_option( 'bc_mcp_abilities_disabled_reads' ), 'Reactivation changed read preferences.' );
	WP_CLI::success( 'Reactivation cannot resurrect revoked credentials.' );
	return;
}
if ( 'uninstalled' === $mode ) {
	$assert( ! class_exists( 'BC_MCP_Abilities_OAuth' ), 'Plugin is loaded after uninstall.' );
	foreach ( array( 'bc_mcp_abilities_enabled_writes', 'bc_mcp_abilities_disabled_reads', 'bc_mcp_abilities_activity', 'bc_mcp_standalone_enabled', 'bc_mcp_oauth_enabled', 'bc_mcp_oauth_registered_clients', 'bc_mcp_oauth_rewrite_version', 'bc_mcp_oauth_debug_enabled', 'bc_mcp_oauth_debug_events', 'bc_mcp_used_fixture' ) as $option ) {
		$assert( false === get_option( $option, false ), 'Plugin option retained: ' . $option );
	}
	$assert( false === get_transient( $key ) && false === get_transient( 'bc_mcp_psi_fixture' ), 'Plugin transients remain.' );
	$assert( ! get_user_option( 'bc_mcp_oauth_grants', $user->ID ), 'OAuth grants remain.' );
	$fixture = get_option( 'bc_test_lifecycle_fixture' );
	$assert( is_array( $fixture ) && 2 === count( $fixture ), 'Unrelated fixture option removed.' );
	$assert( 'Keep this ordinary content.' === get_post_field( 'post_content', $fixture[0] ), 'Ordinary content changed.' );
	$assert( 'attachment' === get_post_type( $fixture[1] ), 'Media record removed.' );
	$assert( 'Keep this SEO title' === get_post_meta( $fixture[0], 'rank_math_title', true ), 'Third-party SEO metadata removed.' );
	$assert( ! metadata_exists( 'post', $fixture[0], '_bc_mcp_abilities_elementor_undo' ), 'Plugin undo metadata retained.' );
	$assert( ! wp_next_scheduled( 'bc_mcp_prune_activity' ) && ! wp_next_scheduled( 'bc_mcp_oauth_remove_lock' ), 'Plugin scheduled events remain.' );
	WP_CLI::success( 'Uninstall removed plugin-owned data while preserving ordinary content, media and SEO metadata.' );
	return;
}
WP_CLI::error( 'Unknown lifecycle test mode.' );
