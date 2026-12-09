<?php
/**
 * Exercise ChatGPT's MCP preflight and OAuth challenge against real REST dispatch.
 *
 * Run only on a disposable WP installation: wp eval-file tests/chatgpt-connection-smoke.php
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

$previous_https = isset( $_SERVER['HTTPS'] ) ? $_SERVER['HTTPS'] : null;
$previous_mcp   = get_option( BC_MCP_Abilities_Server::OPTION, '0' );
$previous_oauth = get_option( BC_MCP_Abilities_OAuth::OPTION, '0' );
$previous_clients = get_option( BC_MCP_Abilities_OAuth::CLIENTS_OPTION, array() );
$previous_user  = get_current_user_id();

$_SERVER['HTTPS'] = 'on';
update_option( BC_MCP_Abilities_Server::OPTION, '1' );
update_option( BC_MCP_Abilities_OAuth::OPTION, '1' );
update_option( BC_MCP_Abilities_OAuth::CLIENTS_OPTION, array( 'bc_smoke' => array( 'client_name' => 'BC smoke test client', 'redirect_uris' => array( 'https://chatgpt.com/connector_platform_oauth_redirect' ), 'created_at' => time() ) ) );
wp_set_current_user( 0 );

$call = static function ( $method, $id, $params = array() ) {
	$request = new WP_REST_Request( 'POST', '/bc-mcp/v1/server' );
	$request->set_header( 'Content-Type', 'application/json' );
	$request->set_body(
		wp_json_encode(
			array(
				'jsonrpc' => '2.0',
				'id'      => $id,
				'method'  => $method,
				'params'  => $params,
			)
		)
	);
	return rest_do_request( $request );
};

$assert( BC_MCP_Abilities_OAuth::enabled(), 'Test OAuth setup failed.' );

$initialize = $call( 'initialize', 1 );
$assert( 200 === $initialize->get_status(), 'ChatGPT must initialize MCP without prior WordPress login.' );
$assert( 'bc-mcp-abilities' === $initialize->get_data()['result']['serverInfo']['name'], 'Unexpected MCP server name.' );

$list = $call( 'tools/list', 2 );
$assert( 200 === $list->get_status(), 'ChatGPT must discover tool descriptors before OAuth linking.' );
$tools = $list->get_data()['result']['tools'];
$assert( 3 === count( $tools ), 'Expected three MCP tools.' );
$assert( 'bc-list-abilities' === $tools[0]['name'], 'Expected ability discovery tool.' );
foreach ( $tools as $tool ) {
	$assert( ! empty( $tool['securitySchemes'][0]['type'] ) && 'oauth2' === $tool['securitySchemes'][0]['type'], 'MCP tool must advertise OAuth.' );
	$assert( in_array( 'mcp', $tool['securitySchemes'][0]['scopes'], true ), 'MCP tool is missing its scope.' );
}

$unauthorized = $call(
	'tools/call',
	3,
	array(
		'name'      => 'bc-list-abilities',
		'arguments' => (object) array(),
	)
);
$assert( 401 === $unauthorized->get_status(), 'WordPress ability execution must reject anonymous requests.' );

$invalid_method = $call( 'unexpected-activity', 4 );
$assert( 401 === $invalid_method->get_status(), 'Unknown methods must not bypass authorization.' );

$unknown = $call( 'unexpected-activity', 5 );
$assert( 401 === $unknown->get_status(), 'Unknown methods must remain OAuth-protected.' );

/*
 * Regression: ChatGPT imports tool input schemas as JSON Schema. An empty PHP
 * array encodes as [] and OpenAI rejects it ("[] is not of type 'object'").
 */
$encoded = json_decode( wp_json_encode( $list->get_data() ), false );
foreach ( $encoded->result->tools as $tool ) {
	$assert( is_object( $tool->inputSchema ) && 'object' === $tool->inputSchema->type, 'Tool schema must be a JSON object: ' . $tool->name ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- MCP wire format.
	$assert( is_object( $tool->inputSchema->properties ), 'inputSchema.properties must encode as a JSON object, not []: ' . $tool->name ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- MCP wire format.
}
$assert( false !== strpos( wp_json_encode( $list->get_data() ), '"properties":{}' ), 'bc-list-abilities must advertise an empty properties object.' );

// Protocol version negotiation follows the MCP lifecycle rules.
$older = $call( 'initialize', 6, array( 'protocolVersion' => '2025-06-18' ) );
$assert( '2025-06-18' === $older->get_data()['result']['protocolVersion'], 'A supported client protocol version must be echoed.' );
$future = $call( 'initialize', 7, array( 'protocolVersion' => '2099-01-01' ) );
$assert( '2025-11-25' === $future->get_data()['result']['protocolVersion'], 'Unsupported versions must receive the latest supported version.' );

// Notifications are accepted without a JSON-RPC response body.
$notice = new WP_REST_Request( 'POST', '/bc-mcp/v1/server' );
$notice->set_header( 'Content-Type', 'application/json' );
$notice->set_body( '{"jsonrpc":"2.0","method":"notifications/initialized"}' );
$notice = rest_do_request( $notice );
$assert( 202 === $notice->get_status() && null === $notice->get_data(), 'notifications/initialized must return 202 without a body.' );

// Bearer-token outcomes, against real REST dispatch.
$editor = wp_insert_user(
	array(
		'user_login' => 'bc_mcp_smoke_editor_' . wp_rand(),
		'user_pass'  => wp_generate_password(),
		'role'       => 'editor',
	)
);
$reader = wp_insert_user(
	array(
		'user_login' => 'bc_mcp_smoke_reader_' . wp_rand(),
		'user_pass'  => wp_generate_password(),
		'role'       => 'subscriber',
	)
);
$assert( ! is_wp_error( $editor ) && ! is_wp_error( $reader ), 'Could not create smoke-test users.' );
$grant    = static function ( $user_id ) {
	$id     = bin2hex( random_bytes( 16 ) );
	$grants = BC_MCP_Abilities_OAuth::grants( $user_id );
	$grants[ $id ] = array(
		'client'       => 'bc_smoke',
		'created_at'   => time(),
		'last_used_at' => time(),
	);
	update_user_option( $user_id, BC_MCP_Abilities_OAuth::GRANTS_OPTION, $grants );
	return $id;
};
$mint     = static function ( $user_id, $resource, $scope, $grant_id = null ) use ( $grant ) {
	$token = bin2hex( random_bytes( 32 ) );
	set_transient(
		'bc_mcp_access_' . hash( 'sha256', $token ),
		array(
			'user_id'  => $user_id,
			'resource' => $resource,
			'client'   => 'bc_smoke',
			'scope'    => $scope,
			'grant'    => null === $grant_id ? $grant( $user_id ) : $grant_id,
		),
		300
	);
	return $token;
};
$authed   = static function ( $token, $method, $params = array() ) {
	$request = new WP_REST_Request( 'POST', '/bc-mcp/v1/server' );
	$request->set_header( 'Content-Type', 'application/json' );
	$request->set_header( 'Authorization', 'Bearer ' . $token );
	$request->set_body(
		wp_json_encode(
			array(
				'jsonrpc' => '2.0',
				'id'      => 9,
				'method'  => $method,
				'params'  => $params,
			)
		)
	);
	return rest_do_request( $request );
};
$endpoint = BC_MCP_Abilities_Server::endpoint();
$valid    = $mint( $editor, $endpoint, 'mcp offline_access' );
$listed   = $authed(
	$valid,
	'tools/call',
	array(
		'name'      => 'bc-list-abilities',
		'arguments' => (object) array(),
	)
);
$assert( 200 === $listed->get_status() && false === $listed->get_data()['result']['isError'], 'A valid Bearer token must run bc-list-abilities.' );
$payload = json_decode( $listed->get_data()['result']['content'][0]['text'], true );
$assert( ! empty( $payload['abilities'] ), 'The authorized editor must see permitted abilities.' );
$assert( 0 === get_current_user_id(), 'OAuth identity must be restored after a tool call.' );
// Malformed credentials must not become anonymous protocol discovery.
$assert( 401 === $authed( $valid . '%0a', 'tools/list' )->get_status(), 'Encoded token suffix must not be repaired.' );
$assert( 401 === $authed( $valid . ',Bearer ' . $valid, 'tools/list' )->get_status(), 'Multiple bearer credentials must be rejected.' );
$invalid_args = $authed( $valid, 'tools/call', array( 'name' => 'bc-list-abilities', 'arguments' => 'invalid' ) );
$assert( -32602 === $invalid_args->get_data()['error']['code'], 'Scalar MCP arguments must be rejected.' );
$invalid_args = $authed( $valid, 'tools/call', array( 'name' => 'bc-list-abilities', 'arguments' => array( 'positional' ) ) );
$assert( -32602 === $invalid_args->get_data()['error']['code'], 'Positional MCP arguments must be rejected.' );
$invalid_input = $authed( $valid, 'tools/call', array( 'name' => 'bc-execute-ability', 'arguments' => array( 'ability_name' => 'bc-mcp-abilities/list-content', 'parameters' => 'invalid' ) ) );
$assert( true === $invalid_input->get_data()['result']['isError'], 'Invalid ability parameters must not be replaced by an empty object.' );
$invalid_id = $call( 'initialize', array( 'bad' ) );
$assert( -32600 === $invalid_id->get_data()['error']['code'], 'Array JSON-RPC IDs must be rejected.' );

$names = wp_list_pluck( $payload['abilities'], 'name' );
$assert( ! in_array( 'bc-mcp-abilities/site-info', $names, true ), 'Administrator-only abilities must stay hidden from editors.' );

// Discovery is not authorization: direct execution must enforce the same gate.
$invoke = static function ( $token, $ability, $parameters, $confirmed = true ) use ( $authed ) {
	return $authed(
		$token,
		'tools/call',
		array(
			'name'      => 'bc-execute-ability',
			'arguments' => array(
				'ability_name' => $ability,
				'parameters'   => (object) $parameters,
				'confirmed'    => $confirmed,
			),
		)
	);
};
$denied = $invoke( $valid, 'bc-mcp-abilities/site-info', array() );
$assert( 200 === $denied->get_status() && true === $denied->get_data()['result']['isError'], 'An editor must not execute administrator-only site-info directly.' );

$previous_writes = get_option( BC_MCP_Abilities_Admin::OPTION, array() );
$draft_input     = array( 'post_type' => 'post', 'title' => 'BC permission regression ' . wp_generate_uuid4() );
$draft_count     = (int) wp_count_posts( 'post' )->draft;
update_option( BC_MCP_Abilities_Admin::OPTION, array( 'create-draft' ) );
$denied = $invoke( $valid, 'bc-mcp-abilities/create-draft', $draft_input );
$assert( 200 === $denied->get_status() && true === $denied->get_data()['result']['isError'], 'An editor must not execute an opted-in administrator-only write.' );

$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
$assert( ! empty( $admins ), 'Disposable WordPress must contain an administrator.' );
$admin_token = $mint( (int) $admins[0], $endpoint, 'mcp' );
$denied      = $invoke( $admin_token, 'bc-mcp-abilities/create-draft', $draft_input, false );
$assert( 200 === $denied->get_status() && true === $denied->get_data()['result']['isError'], 'An administrator must not execute an opted-in write without explicit confirmation.' );
update_option( BC_MCP_Abilities_Admin::OPTION, array() );
$denied = $invoke( $admin_token, 'bc-mcp-abilities/create-draft', $draft_input );
$assert( 200 === $denied->get_status() && true === $denied->get_data()['result']['isError'], 'An administrator must not execute a write when its opt-in is disabled.' );
$assert( $draft_count === (int) wp_count_posts( 'post' )->draft, 'Denied operations must not create drafts.' );
// An existing administrator session must not elevate an editor's bearer identity.
wp_set_current_user( (int) $admins[0] );
$denied = $invoke( $valid, 'bc-mcp-abilities/site-info', array() );
$assert( true === $denied->get_data()['result']['isError'], 'An administrator cookie must not elevate an editor bearer token.' );
$assert( (int) $admins[0] === get_current_user_id(), 'The original user must be restored after an OAuth call.' );
wp_set_current_user( 0 );
$allowed = $invoke( $admin_token, 'bc-mcp-abilities/site-info', array() );
$assert( false === $allowed->get_data()['result']['isError'], 'A valid administrator token must still read site info.' );
foreach ( array( 'list-menus', 'get-menu', 'create-menu', 'add-menu-item', 'rankmath-list-redirects', 'rankmath-check-redirect', 'rankmath-create-redirect', 'rankmath-update-redirect', 'rankmath-delete-redirect', 'rankmath-bulk-import-redirects', 'content-types', 'search-custom-content', 'get-custom-content', 'create-custom-draft', 'update-custom-content', 'check-url', 'restore-revision' ) as $slug ) {
	$excluded = $invoke( $admin_token, 'bc-mcp-abilities/' . $slug, array() );
	$assert( true === $excluded->get_data()['result']['isError'], 'Removed ability must not execute over MCP: ' . $slug );
}
$assert( 0 === get_current_user_id(), 'Administrator OAuth identity must not persist after execution.' );

// Direct calls without REST permission middleware must not bypass authentication.
$direct = new WP_REST_Request( 'POST', '/bc-mcp/v1/server' );
$direct->set_header( 'Content-Type', 'application/json' );
$direct->set_body( wp_json_encode( array( 'jsonrpc' => '2.0', 'id' => 10, 'method' => 'tools/call', 'params' => array( 'name' => 'bc-list-abilities', 'arguments' => (object) array() ) ) ) );
$assert( 401 === BC_MCP_Abilities_Server::respond( $direct )->get_status(), 'Direct tool callback without bearer authentication must fail.' );

// Native ability execution must enforce the same write policy as MCP.
wp_set_current_user( $editor );
update_option( BC_MCP_Abilities_Admin::OPTION, array( 'create-draft' ) );
$native = wp_get_ability( 'bc-mcp-abilities/create-draft' );
$assert( is_wp_error( $native->execute( $draft_input ) ), 'Native editor execution must reject administrator-only writes.' );
wp_set_current_user( (int) $admins[0] );
update_option( BC_MCP_Abilities_Admin::OPTION, array() );
$assert( is_wp_error( $native->execute( $draft_input ) ), 'Native administrator execution must reject disabled writes.' );
wp_set_current_user( 0 );
$assert( $draft_count === (int) wp_count_posts( 'post' )->draft, 'Native denied writes must not create drafts.' );

delete_transient( 'bc_mcp_access_' . hash( 'sha256', $admin_token ) );
update_option( BC_MCP_Abilities_Admin::OPTION, $previous_writes );

delete_option( BC_MCP_Abilities_OAuth::CLIENTS_OPTION );
$assert( 401 === $authed( $valid, 'tools/call', array( 'name' => 'bc-list-abilities', 'arguments' => (object) array() ) )->get_status(), 'Removing a registered OAuth client must invalidate its previously issued bearer tokens.' );
update_option( BC_MCP_Abilities_OAuth::CLIENTS_OPTION, array( 'bc_smoke' => array( 'client_name' => 'BC smoke test client', 'redirect_uris' => array( 'https://chatgpt.com/connector_platform_oauth_redirect' ), 'created_at' => time() ) ) );


$assert( 401 === $authed( str_repeat( 'a', 64 ), 'tools/call', array( 'name' => 'bc-list-abilities' ) )->get_status(), 'Unknown or expired tokens must be rejected.' );
$assert( 401 === $authed( str_repeat( 'a', 64 ), 'tools/list' )->get_status(), 'A presented invalid token must be rejected even for discovery so the client can refresh.' );
$assert( 401 === $authed( 'not-a-token', 'tools/call', array( 'name' => 'bc-list-abilities' ) )->get_status(), 'Malformed tokens must be rejected.' );
$assert( 401 === $authed( $mint( $editor, 'https://evil.example/mcp', 'mcp' ), 'tools/call', array( 'name' => 'bc-list-abilities' ) )->get_status(), 'Tokens for another resource must be rejected.' );
$assert( 403 === $authed( $mint( $editor, $endpoint, 'offline_access' ), 'tools/call', array( 'name' => 'bc-list-abilities' ) )->get_status(), 'Tokens without the mcp scope must be rejected as insufficient_scope.' );
$assert( 403 === $authed( $mint( $editor, $endpoint, 'mcp unsupported_scope' ), 'tools/call', array( 'name' => 'bc-list-abilities' ) )->get_status(), 'Unexpected token scopes must be rejected.' );
$assert( 401 === $authed( $mint( $reader, $endpoint, 'mcp' ), 'tools/call', array( 'name' => 'bc-list-abilities' ) )->get_status(), 'Users without edit_posts must be rejected.' );
delete_transient( 'bc_mcp_access_' . hash( 'sha256', $valid ) );
$assert( 401 === $authed( $valid, 'tools/call', array( 'name' => 'bc-list-abilities' ) )->get_status(), 'Expired access tokens must be rejected.' );

// Every token must belong to a live grant; revoking the grant revokes the token.
$list_call = array(
	'name'      => 'bc-list-abilities',
	'arguments' => (object) array(),
);
$assert( 401 === $authed( $mint( $editor, $endpoint, 'mcp', '' ), 'tools/call', $list_call )->get_status(), 'Tokens without a grant must be rejected.' );
$assert( 401 === $authed( $mint( $editor, $endpoint, 'mcp', 'unknown-grant' ), 'tools/call', $list_call )->get_status(), 'Tokens for an unknown grant must be rejected.' );

$grant_id = $grant( $editor );
$token    = $mint( $editor, $endpoint, 'mcp', $grant_id );
$assert( 200 === $authed( $token, 'tools/call', $list_call )->get_status(), 'A token with a live grant must work.' );
BC_MCP_Abilities_OAuth::revoke_grant( $editor, $grant_id );
$assert( 401 === $authed( $token, 'tools/call', $list_call )->get_status(), 'Revoking a grant must revoke its tokens.' );

$token = $mint( $editor, $endpoint, 'mcp' );
$assert( 200 === $authed( $token, 'tools/call', $list_call )->get_status(), 'Fresh grant must work before password tests.' );
$editor_user = get_userdata( $editor );
$same_pass   = 'Same-pass-' . wp_generate_password( 12, false );
wp_set_password( $same_pass, $editor );
$token = $mint( $editor, $endpoint, 'mcp' );
wp_set_password( $same_pass, $editor );
$assert( 200 === $authed( $token, 'tools/call', $list_call )->get_status(), 'Re-hashing an unchanged password (as WordPress does at login) must not disconnect the user.' );
wp_set_password( 'Changed-' . wp_generate_password( 12, false ), $editor );
$assert( 401 === $authed( $token, 'tools/call', $list_call )->get_status(), 'Changing the password must revoke every connection of that user.' );

$token = $mint( $editor, $endpoint, 'mcp' );
wp_update_user(
	array(
		'ID'        => $editor,
		'user_pass' => 'Profile-' . wp_generate_password( 12, false ),
	)
);
$assert( 401 === $authed( $token, 'tools/call', $list_call )->get_status(), 'A password change from the profile screen must revoke connections.' );

$token = $mint( $editor, $endpoint, 'mcp' );
$editor_user = get_userdata( $editor );
$editor_user->set_role( 'author' );
$assert( 401 === $authed( $token, 'tools/call', $list_call )->get_status(), 'A role change must revoke connections.' );

$token = $mint( $editor, $endpoint, 'mcp' );
update_option( BC_MCP_Abilities_OAuth::OPTION, '0' );
update_option( BC_MCP_Abilities_OAuth::OPTION, '1' );
$assert( 401 === $authed( $token, 'tools/call', $list_call )->get_status(), 'Turning sign-in off must disconnect everyone; re-enabling must not revive old tokens.' );

require_once ABSPATH . 'wp-admin/includes/user.php';
wp_delete_user( $editor );
wp_delete_user( $reader );

update_option( BC_MCP_Abilities_Server::OPTION, $previous_mcp );
update_option( BC_MCP_Abilities_OAuth::OPTION, $previous_oauth );
update_option( BC_MCP_Abilities_OAuth::CLIENTS_OPTION, $previous_clients );
if ( null === $previous_https ) {
	unset( $_SERVER['HTTPS'] );
} else {
	$_SERVER['HTTPS'] = $previous_https;
}
wp_set_current_user( $previous_user );

WP_CLI::success( 'ChatGPT MCP preflight is public; protected tools remain OAuth-only.' );
