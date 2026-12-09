<?php
/**
 * Non-destructive WP-CLI smoke tests for a dedicated staging WordPress instance.
 *
 * Run: wp eval-file tests/smoke.php
 *
 * @package BCMCPAbilities
 */

if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_CLI' ) ) {
	exit( 1 );
}

$read_abilities = array(
	'site-info',
	'list-content',
	'get-content',
	'list-revisions',
	'list-media',
	'get-media',
	'elementor-document',
	'elementor-get-element',
	'rank-math-read',
	'wc-products',
	'wc-product',
	'wc-order-report',
	'elementor-validate-json',
	'elementor-export-json',
);

$write_abilities = array(
	'create-draft',
	'update-content',
	'update-media-alt',
	'upload-image',
	'rank-math-update',
	'elementor-update-text',
	'elementor-undo',
	'wc-update-stock',
	'elementor-create-document',
	'elementor-update-settings',
	'elementor-add-element',
	'elementor-delete-element',
	'elementor-move-element',
	'elementor-regenerate-css',
);

$all_abilities = array_merge( $read_abilities, $write_abilities );
foreach ( $all_abilities as $slug ) {
	$ability = wp_get_ability( 'bc-mcp-abilities/' . $slug );
	if ( ! $ability ) {
		WP_CLI::error( 'Ability did not register: ' . $slug );
	}
}

// The Claude Desktop .mcpb extension was removed; nothing may still serve it.
if ( class_exists( 'BC_MCP_Abilities_Claude' ) || has_action( 'admin_post_bc_mcp_download_claude' ) || file_exists( dirname( __DIR__ ) . '/claude-extension' ) ) {
	WP_CLI::error( 'The removed Claude Desktop extension is still present.' );
}

$old_user = get_current_user_id();
wp_set_current_user( 0 );
foreach ( $all_abilities as $slug ) {
	$ability = wp_get_ability( 'bc-mcp-abilities/' . $slug );
	if ( true === $ability->check_permissions() ) {
		WP_CLI::error( 'Anonymous user can execute ' . $slug );
	}
}

$admins = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
		'fields' => array( 'ID' ),
	)
);
if ( empty( $admins ) ) {
	WP_CLI::error( 'No administrator found in this WordPress test site.' );
}
wp_set_current_user( $admins[0]->ID );
if ( get_option( BC_MCP_Abilities_Admin::OPTION, array() ) ) {
	WP_CLI::error( 'Staging test expects write abilities to be disabled.' );
}
foreach ( $write_abilities as $slug ) {
	$ability = wp_get_ability( 'bc-mcp-abilities/' . $slug );
	if ( true === $ability->check_permissions() ) {
		WP_CLI::error( 'Write ability is enabled before explicit opt-in: ' . $slug );
	}
}

$info = wp_get_ability( 'bc-mcp-abilities/site-info' )->execute( array() );
if ( is_wp_error( $info ) || empty( $info['success'] ) || empty( $info['data']['home_url'] ) ) {
	WP_CLI::error( 'Site information ability execution failed.' );
}
if ( array_diff( array_keys( $info['data'] ), array( 'site_name', 'home_url' ) ) ) {
	WP_CLI::error( 'Site information disclosed unexpected metadata.' );
}
foreach ( array( 'list-menus', 'get-menu', 'create-menu', 'add-menu-item', 'rankmath-list-redirects', 'rankmath-check-redirect', 'rankmath-create-redirect', 'rankmath-update-redirect', 'rankmath-delete-redirect', 'rankmath-bulk-import-redirects', 'content-types', 'search-custom-content', 'get-custom-content', 'create-custom-draft', 'update-custom-content', 'check-url', 'restore-revision' ) as $slug ) {
	if ( isset( wp_get_abilities()['bc-mcp-abilities/' . $slug] ) || isset( BC_MCP_Abilities_Admin::writable_abilities()[ $slug ] ) ) {
		WP_CLI::error( 'Excluded public ability is still available: ' . $slug );
	}
}
foreach ( array( 'Content', 'Menus', 'Rank_Math_Redirects' ) as $class ) {
	if ( class_exists( 'BC_MCP_Abilities_' . $class ) ) {
		WP_CLI::error( 'Excluded administrative module is still loaded.' );
	}
}
wp_set_current_user( $old_user );
WP_CLI::success( sprintf( '%d abilities registered; anonymous access denied; writes off by default.', count( $all_abilities ) ) );
