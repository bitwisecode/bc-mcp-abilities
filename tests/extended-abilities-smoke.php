<?php
/**
 * Functional tests for ordinary content, Elementor and diagnostics abilities on disposable WordPress.
 *
 * Run only on local wp-env: wp eval-file tests/extended-abilities-smoke.php
 *
 * @package BCMCPAbilities
 */

if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_CLI' ) ) {
	exit( 1 );
}

$assert = static function ( $valid, $description ) {
	if ( ! $valid ) {
		WP_CLI::error( $description );
	}
};

$original_user = get_current_user_id();
$original_opt  = get_option( BC_MCP_Abilities_Admin::OPTION, array() );

$admins = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
		'fields' => array( 'ID' ),
	)
);
$assert( ! empty( $admins ), 'An administrator is required for this test.' );
wp_set_current_user( $admins[0]->ID );

register_post_type(
	'bc_test_entry',
	array(
		'label'        => 'BC Test Entry',
		'public'       => true,
		'show_ui'      => true,
		'show_in_rest' => true,
		'supports'     => array( 'title', 'editor', 'revisions' ),
	)
);

$slugs = array(
	'elementor-validate-json',
	'elementor-export-json',
	'elementor-create-document',
	'elementor-update-settings',
	'elementor-add-element',
	'elementor-delete-element',
	'elementor-move-element',
	'elementor-regenerate-css',
	'pagespeed-audit',
);
foreach ( $slugs as $slug ) {
	$assert( wp_get_ability( 'bc-mcp-abilities/' . $slug ), 'Missing extended ability: ' . $slug );
}

$assert( true === wp_get_ability( 'bc-mcp-abilities/pagespeed-audit' )->check_permissions( array() ), 'Admin should be able to run PageSpeed audits.' );
$assert( is_wp_error( BC_MCP_Abilities_Performance::audit( array( 'path' => '//evil.com' ) ) ), 'External URL paths must be denied.' );
$assert( is_wp_error( BC_MCP_Abilities_Performance::audit( array( 'path' => '/../../secret' ) ) ), 'Traversal paths must be denied.' );
$assert( is_wp_error( BC_MCP_Abilities_Performance::audit( array( 'path' => '/', 'categories' => array( 'other' ) ) ) ), 'Unknown categories must be denied.' );

$fixture = array(
	'content' => array(
		array(
			'id'       => 'container1',
			'elType'   => 'container',
			'settings' => array(),
			'elements' => array(
				array(
					'id'         => 'widget001',
					'elType'     => 'widget',
					'widgetType' => 'heading',
					'settings'   => array( 'title' => 'Testing' ),
					'elements'   => array(),
				),
			),
		),
	),
);
$validated = wp_get_ability( 'bc-mcp-abilities/elementor-validate-json' )->execute(
	array( 'template_json' => wp_json_encode( $fixture ) )
);
$assert( ! is_wp_error( $validated ) && 2 === $validated['data']['element_count'], 'Safe Elementor JSON failed validation.' );

$fixture['content'][0]['elements'][0]['id'] = 'container1';
$duplicate = BC_MCP_Abilities_Elementor_Agent::validate_json( array( 'template_json' => wp_json_encode( $fixture ) ) );
$assert( is_wp_error( $duplicate ), 'Duplicate Elementor node ID was not rejected.' );

$denied_before = wp_get_ability( 'bc-mcp-abilities/create-draft' )->check_permissions( array() );
$assert( true !== $denied_before, 'Writes must be disabled by default.' );
update_option( BC_MCP_Abilities_Admin::OPTION, array( 'create-draft', 'update-content' ) );
$create = wp_get_ability( 'bc-mcp-abilities/create-draft' );
$assert( is_wp_error( $create->execute( array( 'post_type' => 'bc_test_entry', 'title' => 'Forbidden custom draft' ) ) ), 'Custom content type must be rejected.' );
foreach ( array( '[example_shortcode]', '<!-- wp:shortcode -->example<!-- /wp:shortcode -->' ) as $content ) {
	$assert( is_wp_error( $create->execute( array( 'post_type' => 'post', 'title' => 'Forbidden content', 'content' => $content ) ) ), 'Dynamic content must be rejected.' );
}
$created = $create->execute( array( 'post_type' => 'post', 'title' => 'Ordinary draft', 'content' => '<p>Safe content.</p>' ) );
$assert( ! is_wp_error( $created ) && ! empty( $created['data']['id'] ), 'Ordinary HTML draft failed.' );
$id = $created['data']['id'];
$assert( 'draft' === get_post_status( $id ), 'Creation must remain draft-only.' );
$updated = wp_get_ability( 'bc-mcp-abilities/update-content' )->execute( array( 'post_id' => $id, 'revision' => $created['data']['revision'], 'content' => '[example_shortcode]' ) );
$assert( is_wp_error( $updated ), 'Dynamic content update must be rejected.' );
$assert( is_wp_error( BC_MCP_Abilities_Performance::audit( array( 'path' => '/wp-admin/' ) ) ), 'Administrative paths must not be audited.' );
$assert( is_wp_error( BC_MCP_Abilities_Performance::audit( array( 'path' => '/?action=example' ) ) ), 'Query strings must not be audited.' );

// This is a disposable CI database; leave no test content or opt-ins behind.
wp_delete_post( $id, true );
unregister_post_type( 'bc_test_entry' );
update_option( BC_MCP_Abilities_Admin::OPTION, $original_opt );
wp_set_current_user( $original_user );

WP_CLI::success( 'Public content restrictions, ordinary drafts, Elementor JSON validation and diagnostic guards passed.' );
