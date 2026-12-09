<?php
/**
 * Accessible settings dashboard for BitwiseCode Agent Tools for MCP.
 *
 * @package BCMCPAbilities
 */

defined( 'ABSPATH' ) || exit;

/**
 * View-only administration. All settings continue using the original
 * WordPress Settings API registrations, sanitizers, and permission checks.
 */
final class BC_MCP_Abilities_UI {

	/**
	 * Render one human-readable connection status without claiming a live probe.
	 *
	 * @param bool $enabled Whether the feature is enabled in configuration.
	 * @return void
	 */
	private static function status( $enabled ) {
		printf(
			'<span class="bc-status %1$s"><span class="bc-status-dot" aria-hidden="true"></span>%2$s</span>',
			$enabled ? 'bc-status-on' : 'bc-status-off',
			esc_html( $enabled ? __( 'Enabled', 'bitwisecode-agent-tools-for-mcp' ) : __( 'Disabled', 'bitwisecode-agent-tools-for-mcp' ) )
		);
	}


	/**
	 * Return a friendly, translatable label for each available editing action.
	 *
	 * Keep the underlying ability slug visible separately for technical users.
	 *
	 * @param string $slug First-party ability slug.
	 * @return string
	 */
	private static function write_ability_label( $slug ) {
		$labels = array(
			'create-draft'              => __( 'Create a draft', 'bitwisecode-agent-tools-for-mcp' ),
			'update-content'            => __( 'Edit a post or page', 'bitwisecode-agent-tools-for-mcp' ),
			'restore-revision'          => __( 'Restore an earlier version', 'bitwisecode-agent-tools-for-mcp' ),
			'elementor-update-text'     => __( 'Edit Elementor text', 'bitwisecode-agent-tools-for-mcp' ),
			'elementor-undo'            => __( 'Undo Elementor changes', 'bitwisecode-agent-tools-for-mcp' ),
			'wc-update-stock'           => __( 'Update WooCommerce stock', 'bitwisecode-agent-tools-for-mcp' ),
			'create-taxonomy-term'      => __( 'Create categories or tags', 'bitwisecode-agent-tools-for-mcp' ),
			'assign-post-terms'         => __( 'Assign categories or tags', 'bitwisecode-agent-tools-for-mcp' ),
			'create-menu'               => __( 'Create a navigation menu', 'bitwisecode-agent-tools-for-mcp' ),
			'add-menu-item'             => __( 'Add a menu item', 'bitwisecode-agent-tools-for-mcp' ),
			'rank-math-update'          => __( 'Update Rank Math SEO', 'bitwisecode-agent-tools-for-mcp' ),
			'yoast-seo-update'          => __( 'Update Yoast SEO', 'bitwisecode-agent-tools-for-mcp' ),
			'wc-update-prices'          => __( 'Edit WooCommerce prices', 'bitwisecode-agent-tools-for-mcp' ),
			'upload-image'              => __( 'Import an image', 'bitwisecode-agent-tools-for-mcp' ),
			'update-media-alt'          => __( 'Edit image alt text', 'bitwisecode-agent-tools-for-mcp' ),
			'create-custom-draft'       => __( 'Create a custom content draft', 'bitwisecode-agent-tools-for-mcp' ),
			'update-custom-content'     => __( 'Edit custom content', 'bitwisecode-agent-tools-for-mcp' ),
			'elementor-create-document' => __( 'Create an Elementor draft', 'bitwisecode-agent-tools-for-mcp' ),
			'elementor-update-settings' => __( 'Edit Elementor settings', 'bitwisecode-agent-tools-for-mcp' ),
			'elementor-add-element'     => __( 'Add an Elementor element', 'bitwisecode-agent-tools-for-mcp' ),
			'elementor-delete-element'  => __( 'Remove an Elementor element', 'bitwisecode-agent-tools-for-mcp' ),
			'elementor-move-element'    => __( 'Move an Elementor element', 'bitwisecode-agent-tools-for-mcp' ),
			'elementor-regenerate-css'  => __( 'Refresh Elementor styles', 'bitwisecode-agent-tools-for-mcp' ),
		);
		return isset( $labels[ $slug ] ) ? $labels[ $slug ] : ucwords( str_replace( '-', ' ', $slug ) );
	}

	/**
	 * Render a permission group with searchable controls.
	 *
	 * @param string $title Group title.
	 * @param array  $slugs Registered ability keys.
	 * @param array  $abilities All registered writable abilities.
	 * @return void
	 */
	private static function ability_group( $title, $slugs, $abilities ) {
		$available = array_intersect_key( $abilities, array_flip( $slugs ) );
		if ( ! $available ) {
			return;
		}
		?>
		<section class="bc-permission-group" data-bc-group>
			<div class="bc-group-heading">
				<h3><?php echo esc_html( $title ); ?></h3>
				<span><?php echo esc_html( sprintf( /* translators: %d: number of permissions. */ _n( '%d permission', '%d permissions', count( $available ), 'bitwisecode-agent-tools-for-mcp' ), count( $available ) ) ); ?></span>
			</div>
			<div class="bc-permission-list">
				<?php foreach ( $available as $slug => $description ) : ?>
					<?php $enabled = BC_MCP_Abilities_Admin::is_enabled( $slug ); ?>
					<label class="bc-permission" data-bc-permission data-bc-search-text="<?php echo esc_attr( strtolower( self::write_ability_label( $slug ) . ' ' . $slug . ' ' . $description ) ); ?>">
						<span class="bc-permission-copy">
							<strong><?php echo esc_html( self::write_ability_label( $slug ) ); ?></strong>
							<span class="bc-permission-description"><?php echo esc_html( $description ); ?></span>
							<code><?php echo esc_html( 'bc-mcp-abilities/' . $slug ); ?></code>
						</span>
						<span class="bc-switch">
							<input type="checkbox" name="<?php echo esc_attr( BC_MCP_Abilities_Admin::OPTION ); ?>[]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $enabled ); ?> />
							<span class="bc-switch-track" aria-hidden="true"></span>
							<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: ability name. */ __( 'Allow %s', 'bitwisecode-agent-tools-for-mcp' ), $slug ) ); ?></span>
						</span>
					</label>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
	}

	/**
	 * Render the WordPress Settings API backed connection form.
	 *
	 * @return void
	 */
	private static function connections() {
		$server_on    = BC_MCP_Abilities_Server::enabled();
		$oauth_on     = '1' === (string) get_option( BC_MCP_Abilities_OAuth::OPTION, '0' );
		$debug_on     = '1' === (string) get_option( 'bc_mcp_oauth_debug_enabled', '0' );
		$endpoint     = BC_MCP_Abilities_Server::endpoint();
		$claude_oauth = $endpoint;
		?>
		<div class="bc-section-header">
			<div>
				<p class="bc-eyebrow"><?php esc_html_e( 'Connection settings', 'bitwisecode-agent-tools-for-mcp' ); ?></p>
				<h2><?php esc_html_e( 'Connections', 'bitwisecode-agent-tools-for-mcp' ); ?></h2>
				<p><?php esc_html_e( 'Connect your WordPress website with supported AI assistants and manage how they access your content.', 'bitwisecode-agent-tools-for-mcp' ); ?></p>
			</div>
			<?php self::status( $server_on && $oauth_on && is_ssl() ); ?>
		</div>
		<?php if ( ! is_ssl() ) : ?>
			<div class="bc-alert bc-alert-danger"><?php esc_html_e( 'A secure HTTPS connection is required. Enable HTTPS on your website to use WordPress sign-in.', 'bitwisecode-agent-tools-for-mcp' ); ?></div>
		<?php endif; ?>
		<?php self::compatibility_notices(); ?>
		<div class="bc-card">
			<div class="bc-card-title"><h3><?php esc_html_e( 'Connection preferences', 'bitwisecode-agent-tools-for-mcp' ); ?></h3><p><?php esc_html_e( 'Choose how AI assistants can connect to your WordPress website.', 'bitwisecode-agent-tools-for-mcp' ); ?></p></div>
			<form method="post" action="options.php">
				<?php settings_fields( 'bc_mcp_connections' ); ?>
				<input type="hidden" name="<?php echo esc_attr( BC_MCP_Abilities_Server::OPTION ); ?>" value="0" />
				<input type="hidden" name="<?php echo esc_attr( BC_MCP_Abilities_OAuth::OPTION ); ?>" value="0" />
				<input type="hidden" name="bc_mcp_oauth_debug_enabled" value="0" />
				<label class="bc-setting-row">
					<span><strong><?php esc_html_e( 'Enable MCP connection', 'bitwisecode-agent-tools-for-mcp' ); ?></strong><small><?php esc_html_e( 'Allow supported AI assistants to communicate securely with your website.', 'bitwisecode-agent-tools-for-mcp' ); ?></small></span>
					<span class="bc-switch"><input type="checkbox" name="<?php echo esc_attr( BC_MCP_Abilities_Server::OPTION ); ?>" value="1" <?php checked( $server_on ); ?> /><span class="bc-switch-track" aria-hidden="true"></span></span>
				</label>
				<label class="bc-setting-row">
					<span><strong><?php esc_html_e( 'Secure WordPress sign-in', 'bitwisecode-agent-tools-for-mcp' ); ?></strong><small><?php esc_html_e( 'Allow users to sign in with WordPress and approve access when connecting an AI assistant. Turning this or the MCP connection off disconnects every connected assistant.', 'bitwisecode-agent-tools-for-mcp' ); ?></small></span>
					<span class="bc-switch"><input type="checkbox" name="<?php echo esc_attr( BC_MCP_Abilities_OAuth::OPTION ); ?>" value="1" <?php checked( $oauth_on ); ?> <?php disabled( ! is_ssl() ); ?> /><span class="bc-switch-track" aria-hidden="true"></span></span>
				</label>
				<label class="bc-setting-row">
					<span><strong><?php esc_html_e( 'Connection troubleshooting', 'bitwisecode-agent-tools-for-mcp' ); ?></strong><small><?php esc_html_e( 'Record limited connection events to help diagnose issues. Records expire after 24 hours and are deleted when this option is turned off.', 'bitwisecode-agent-tools-for-mcp' ); ?></small></span>
					<span class="bc-switch"><input type="checkbox" name="bc_mcp_oauth_debug_enabled" value="1" <?php checked( $debug_on ); ?> /><span class="bc-switch-track" aria-hidden="true"></span></span>
				</label>
				<div class="bc-form-actions">
					<?php submit_button( __( 'Save connection settings', 'bitwisecode-agent-tools-for-mcp' ), 'primary', 'submit', false ); ?>
				</div>
			</form>
		</div>
		<div class="bc-client-grid">
			<div class="bc-card bc-client-card">
				<div class="bc-client-heading">
					<span class="bc-client-logo" aria-hidden="true">GPT</span>
					<div><p class="bc-eyebrow"><?php esc_html_e( 'WordPress connection', 'bitwisecode-agent-tools-for-mcp' ); ?></p><h3><?php esc_html_e( 'ChatGPT', 'bitwisecode-agent-tools-for-mcp' ); ?></h3></div>
				</div>
				<p class="bc-client-description"><?php esc_html_e( 'Connect ChatGPT to your website using your WordPress account and secure authorization.', 'bitwisecode-agent-tools-for-mcp' ); ?></p>
				<label class="bc-client-field-label" for="bc-mcp-server-url"><?php esc_html_e( 'MCP server URL', 'bitwisecode-agent-tools-for-mcp' ); ?></label>
				<div class="bc-copy-field">
					<input id="bc-mcp-server-url" type="text" value="<?php echo esc_attr( $endpoint ); ?>" readonly aria-label="<?php esc_attr_e( 'ChatGPT MCP server URL', 'bitwisecode-agent-tools-for-mcp' ); ?>" />
					<button class="button bc-copy-button" type="button" data-bc-copy="bc-mcp-server-url"><?php esc_html_e( 'Copy URL', 'bitwisecode-agent-tools-for-mcp' ); ?></button>
				</div>
				<ol class="bc-steps">
					<li><?php esc_html_e( 'Turn on MCP connection and secure WordPress sign-in above.', 'bitwisecode-agent-tools-for-mcp' ); ?></li>
					<li><?php esc_html_e( 'In ChatGPT, add a custom MCP connection and enter the URL shown here.', 'bitwisecode-agent-tools-for-mcp' ); ?></li>
					<li><?php esc_html_e( 'Sign in to WordPress and approve the requested access to complete the connection.', 'bitwisecode-agent-tools-for-mcp' ); ?></li>
				</ol>
			</div>
			<div class="bc-card bc-client-card">
				<div class="bc-client-heading">
					<span class="bc-client-logo bc-client-logo-claude" aria-hidden="true">C</span>
					<div><p class="bc-eyebrow"><?php esc_html_e( 'WordPress connection', 'bitwisecode-agent-tools-for-mcp' ); ?></p><h3><?php esc_html_e( 'Claude', 'bitwisecode-agent-tools-for-mcp' ); ?></h3></div>
				</div>
				<p class="bc-client-description"><?php esc_html_e( 'Connect Claude using the built-in MCP connection and your WordPress account.', 'bitwisecode-agent-tools-for-mcp' ); ?></p>
				<label class="bc-client-field-label" for="bc-claude-oauth-url"><?php esc_html_e( 'Claude connection URL', 'bitwisecode-agent-tools-for-mcp' ); ?></label>
				<div class="bc-copy-field">
					<input id="bc-claude-oauth-url" type="text" value="<?php echo esc_attr( $claude_oauth ); ?>" readonly aria-label="<?php esc_attr_e( 'Claude MCP server URL', 'bitwisecode-agent-tools-for-mcp' ); ?>" />
					<button class="button bc-copy-button" type="button" data-bc-copy="bc-claude-oauth-url"><?php esc_html_e( 'Copy URL', 'bitwisecode-agent-tools-for-mcp' ); ?></button>
				</div>
				<ol class="bc-steps">
					<li><?php esc_html_e( 'Turn on MCP connection and secure WordPress sign-in above.', 'bitwisecode-agent-tools-for-mcp' ); ?></li>
					<li><?php esc_html_e( 'In Claude, add a remote custom connector and use the URL shown above.', 'bitwisecode-agent-tools-for-mcp' ); ?></li>
					<li><?php esc_html_e( 'Sign in to WordPress and approve Claude when prompted.', 'bitwisecode-agent-tools-for-mcp' ); ?></li>
				</ol>
				<p class="bc-client-note"><?php esc_html_e( 'ChatGPT and Claude use the same MCP endpoint. MCP Adapter is not required for this built-in connection.', 'bitwisecode-agent-tools-for-mcp' ); ?></p>
			</div>
		</div>
		<?php self::connected_assistants(); ?>
		<p class="bc-muted"><?php esc_html_e( 'These settings control the built-in ChatGPT and Claude OAuth connections. WordPress Abilities and a separately installed MCP Adapter may also expose approved actions through other authentication methods. Hide read-only actions and disable editing permissions under Abilities & permissions to restrict access across connection methods.', 'bitwisecode-agent-tools-for-mcp' ); ?></p>
		<p class="bc-muted"><?php esc_html_e( 'The connection indicator reflects your saved settings. It does not confirm that an external AI assistant is connected.', 'bitwisecode-agent-tools-for-mcp' ); ?></p>
		<?php
	}

	/**
	 * Warn about site configurations that prevent OAuth discovery.
	 *
	 * @return void
	 */
	private static function compatibility_notices() {
		if ( ! is_ssl() && 'https' === wp_parse_url( home_url(), PHP_URL_SCHEME ) ) {
			echo '<div class="bc-alert bc-alert-danger">' . esc_html__( 'Your site address uses HTTPS, but WordPress does not detect HTTPS for this request. If your site is behind a proxy, load balancer or CDN, configure WordPress to trust the forwarded HTTPS header (for example X-Forwarded-Proto).', 'bitwisecode-agent-tools-for-mcp' ) . '</div>';
		}
		if ( '' === (string) get_option( 'permalink_structure' ) ) {
			printf(
				'<div class="bc-alert bc-alert-danger">%s <a href="%s">%s</a></div>',
				esc_html__( 'The ChatGPT connection needs pretty permalinks. With plain permalinks, the sign-in and discovery addresses cannot be reached.', 'bitwisecode-agent-tools-for-mcp' ),
				esc_url( admin_url( 'options-permalink.php' ) ),
				esc_html__( 'Change permalink settings', 'bitwisecode-agent-tools-for-mcp' )
			);
		}
		$path = (string) wp_parse_url( home_url(), PHP_URL_PATH );
		if ( '' !== trim( $path, '/' ) ) {
			echo '<div class="bc-alert">' . esc_html__( 'This website is installed in a subdirectory. Assistants that only look for OAuth discovery documents at the domain root may not connect. ChatGPT follows the discovery link this plugin sends, so test the connection after setup.', 'bitwisecode-agent-tools-for-mcp' ) . '</div>';
		}
	}

	/**
	 * List approved AI connections with revoke controls.
	 *
	 * @return void
	 */
	private static function connected_assistants() {
		$grants  = BC_MCP_Abilities_OAuth::all_grants();
		$clients = BC_MCP_Abilities_OAuth::clients();
		$format  = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$action  = admin_url( 'admin-post.php' );
		?>
		<div class="bc-card">
			<div class="bc-card-title"><h3><?php esc_html_e( 'Connected assistants', 'bitwisecode-agent-tools-for-mcp' ); ?></h3><p><?php esc_html_e( 'Each approval a WordPress user gave an AI assistant. Revoking one ends its access immediately. Changing a user\'s password or role also disconnects that user.', 'bitwisecode-agent-tools-for-mcp' ); ?></p></div>
			<?php if ( ! $grants ) : ?>
				<div class="bc-empty"><strong><?php esc_html_e( 'No assistants are connected', 'bitwisecode-agent-tools-for-mcp' ); ?></strong></div>
			<?php else : ?>
				<div class="bc-table-scroll"><table class="widefat bc-events"><thead><tr>
					<th><?php esc_html_e( 'WordPress user', 'bitwisecode-agent-tools-for-mcp' ); ?></th><th><?php esc_html_e( 'Assistant', 'bitwisecode-agent-tools-for-mcp' ); ?></th><th><?php esc_html_e( 'Connected', 'bitwisecode-agent-tools-for-mcp' ); ?></th><th><?php esc_html_e( 'Last used', 'bitwisecode-agent-tools-for-mcp' ); ?></th><th><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'bitwisecode-agent-tools-for-mcp' ); ?></span></th>
				</tr></thead><tbody>
				<?php foreach ( $grants as $grant ) : ?>
					<?php
					$user   = get_userdata( $grant['user_id'] );
					$client = isset( $clients[ $grant['client'] ] ) ? $clients[ $grant['client'] ] : null;
					?>
					<tr>
						<td><?php echo esc_html( $user ? $user->display_name . ' (' . $user->user_login . ')' : '#' . $grant['user_id'] ); ?></td>
						<td><?php echo esc_html( $client ? (string) ( $client['client_name'] ?? '' ) : __( 'Removed client', 'bitwisecode-agent-tools-for-mcp' ) ); ?></td>
						<td><?php echo esc_html( $grant['created_at'] ? wp_date( $format, $grant['created_at'] ) : '—' ); ?></td>
						<td><?php echo esc_html( $grant['last_used_at'] ? wp_date( $format, $grant['last_used_at'] ) : '—' ); ?></td>
						<td>
							<form method="post" action="<?php echo esc_url( $action ); ?>">
								<input type="hidden" name="action" value="bc_mcp_oauth_revoke_grant" />
								<input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $grant['user_id'] ); ?>" />
								<input type="hidden" name="grant_id" value="<?php echo esc_attr( $grant['grant_id'] ); ?>" />
								<?php wp_nonce_field( 'bc_mcp_oauth_revoke_grant' ); ?>
								<?php submit_button( __( 'Revoke', 'bitwisecode-agent-tools-for-mcp' ), 'secondary small', 'submit', false ); ?>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody></table></div>
			<?php endif; ?>
			<p class="bc-muted">
				<?php
				printf(
					/* translators: 1: number of registered OAuth clients, 2: maximum. */
					esc_html__( 'Registered assistant clients: %1$d of %2$d. Unused registrations are removed automatically.', 'bitwisecode-agent-tools-for-mcp' ),
					(int) count( $clients ),
					(int) BC_MCP_Abilities_OAuth::MAX_CLIENTS
				);
				?>
			</p>
			<form method="post" action="<?php echo esc_url( $action ); ?>" data-bc-revoke-all>
				<input type="hidden" name="action" value="bc_mcp_oauth_revoke_all" />
				<?php wp_nonce_field( 'bc_mcp_oauth_revoke_all' ); ?>
				<?php submit_button( __( 'Disconnect all assistants', 'bitwisecode-agent-tools-for-mcp' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Display bounded sanitized diagnostic history.
	 *
	 * @return void
	 */
	private static function diagnostics() {
		$enabled = '1' === (string) get_option( 'bc_mcp_oauth_debug_enabled', '0' );
		$events  = get_option( 'bc_mcp_oauth_debug_events', array() );
		$events  = is_array( $events ) ? array_reverse( array_slice( $events, -BC_MCP_Abilities_OAuth::DEBUG_MAX_EVENTS ) ) : array();
		?>
		<div class="bc-section-header">
			<div><p class="bc-eyebrow"><?php esc_html_e( 'Troubleshooting', 'bitwisecode-agent-tools-for-mcp' ); ?></p><h2><?php esc_html_e( 'Connection activity', 'bitwisecode-agent-tools-for-mcp' ); ?></h2><p><?php esc_html_e( 'View recent connection events without exposing passwords, access tokens, or message content.', 'bitwisecode-agent-tools-for-mcp' ); ?></p></div>
			<?php self::status( $enabled ); ?>
		</div>
		<div class="bc-card">
			<div class="bc-card-title"><h3><?php esc_html_e( 'Recent events', 'bitwisecode-agent-tools-for-mcp' ); ?></h3><p><?php esc_html_e( 'Up to 50 recent events are kept for 24 hours, with the newest shown first.', 'bitwisecode-agent-tools-for-mcp' ); ?></p></div>
			<?php if ( ! $enabled ) : ?>
				<div class="bc-empty"><span class="dashicons dashicons-shield-alt" aria-hidden="true"></span><strong><?php esc_html_e( 'Connection logging is off', 'bitwisecode-agent-tools-for-mcp' ); ?></strong><p><?php esc_html_e( 'Enable connection troubleshooting under Connections to see recent connection events.', 'bitwisecode-agent-tools-for-mcp' ); ?></p><button type="button" class="button" data-bc-goto="connections"><?php esc_html_e( 'Open connection settings', 'bitwisecode-agent-tools-for-mcp' ); ?></button></div>
			<?php elseif ( empty( $events ) ) : ?>
				<div class="bc-empty"><strong><?php esc_html_e( 'No events yet', 'bitwisecode-agent-tools-for-mcp' ); ?></strong><p><?php esc_html_e( 'Connection events will appear here when an assistant connects to your website.', 'bitwisecode-agent-tools-for-mcp' ); ?></p></div>
			<?php else : ?>
				<div class="bc-table-scroll"><table class="widefat bc-events"><thead><tr>
					<th><?php esc_html_e( 'Time (UTC)', 'bitwisecode-agent-tools-for-mcp' ); ?></th><th><?php esc_html_e( 'Stage', 'bitwisecode-agent-tools-for-mcp' ); ?></th><th><?php esc_html_e( 'Result', 'bitwisecode-agent-tools-for-mcp' ); ?></th><th><?php esc_html_e( 'MCP method', 'bitwisecode-agent-tools-for-mcp' ); ?></th><th><?php esc_html_e( 'Authorization', 'bitwisecode-agent-tools-for-mcp' ); ?></th><th><?php esc_html_e( 'Detail', 'bitwisecode-agent-tools-for-mcp' ); ?></th>
				</tr></thead><tbody>
					<?php foreach ( $events as $event ) : ?>
						<?php
						if ( ! is_array( $event ) || empty( $event['time'] ) || time() - absint( $event['time'] ) >= DAY_IN_SECONDS ) {
							continue;
						}
						?>
						<tr>
							<td><?php echo esc_html( gmdate( 'Y-m-d H:i:s', absint( $event['time'] ) ) ); ?></td>
							<td><?php echo esc_html( sanitize_key( (string) ( $event['event'] ?? '' ) ) ); ?></td>
							<td><?php echo esc_html( sanitize_key( (string) ( $event['result'] ?? '' ) ) ); ?></td>
							<td><code><?php echo esc_html( (string) ( $event['method'] ?? '' ) ); ?></code></td>
							<td><?php echo esc_html( (string) ( $event['auth'] ?? '' ) ); ?></td>
							<td><?php echo esc_html( (string) ( $event['detail'] ?? '' ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody></table></div>
			<?php endif; ?>
			<p class="bc-muted"><?php esc_html_e( 'Turn off connection troubleshooting when it is no longer needed. Saved events will be deleted.', 'bitwisecode-agent-tools-for-mcp' ); ?></p>
		</div>
		<?php
	}


	/**
	 * Render a transparent inventory of registered read-only operations.
	 *
	 * @return void
	 */
	private static function read_only_catalog() {
		$items = BC_MCP_Abilities::read_catalog();
		?>
		<details class="bc-card bc-readonly-catalog">
			<summary>
				<span><strong><?php esc_html_e( 'Read-only access', 'bitwisecode-agent-tools-for-mcp' ); ?></strong><small><?php esc_html_e( 'Choose which read-only actions are available to connected AI assistants.', 'bitwisecode-agent-tools-for-mcp' ); ?></small></span>
				<span class="bc-readonly-number"><?php echo esc_html( sprintf( /* translators: %d: number of read-only actions. */ _n( '%d read-only action', '%d read-only actions', count( $items ), 'bitwisecode-agent-tools-for-mcp' ), count( $items ) ) ); ?></span>
			</summary>
			<form method="post" action="options.php" class="bc-read-exposure-form">
				<?php settings_fields( 'bc_mcp_read_abilities' ); ?>
				<input type="hidden" name="<?php echo esc_attr( BC_MCP_Abilities_Admin::READ_DISABLED_OPTION ); ?>[]" value="" />
				<p class="bc-muted"><?php esc_html_e( 'Select an action to hide it from connected assistants. Read-only actions are available by default to users with the appropriate WordPress permissions. You can change these choices at any time.', 'bitwisecode-agent-tools-for-mcp' ); ?></p>
				<div class="bc-readonly-list">
					<?php foreach ( $items as $slug => $item ) : ?>
						<label class="bc-read-toggle">
							<span><strong><?php echo esc_html( $item['label'] ); ?></strong><code><?php echo esc_html( 'bc-mcp-abilities/' . $slug ); ?></code><small><?php echo esc_html( $item['description'] ); ?></small></span>
							<span class="bc-switch">
								<input type="checkbox" name="<?php echo esc_attr( BC_MCP_Abilities_Admin::READ_DISABLED_OPTION ); ?>[]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( BC_MCP_Abilities_Admin::is_read_disabled( $slug ) ); ?> />
								<span class="bc-switch-track" aria-hidden="true"></span>
								<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: ability label. */ __( 'Hide %s from AI clients', 'bitwisecode-agent-tools-for-mcp' ), $item['label'] ) ); ?></span>
							</span>
						</label>
					<?php endforeach; ?>
				</div>
				<div class="bc-form-actions"><?php submit_button( __( 'Save read-only settings', 'bitwisecode-agent-tools-for-mcp' ), 'primary', 'submit', false ); ?></div>
			</form>
		</details>
		<?php
	}

	/**
	 * Show limited, privacy-preserving execution history.
	 *
	 * @return void
	 */
	private static function activity() {
		$events = array_reverse( BC_MCP_Abilities_Audit::recent() );
		?>
		<div class="bc-section-header">
			<div><p class="bc-eyebrow"><?php esc_html_e( 'Activity records', 'bitwisecode-agent-tools-for-mcp' ); ?></p><h2><?php esc_html_e( 'Activity history', 'bitwisecode-agent-tools-for-mcp' ); ?></h2><p><?php esc_html_e( 'Review up to 100 recent actions from the past seven days, including who performed them and whether they succeeded.', 'bitwisecode-agent-tools-for-mcp' ); ?></p></div>
		</div>
		<div class="bc-card">
			<div class="bc-card-title"><h3><?php esc_html_e( 'Recent actions', 'bitwisecode-agent-tools-for-mcp' ); ?></h3><p><?php esc_html_e( 'Activity history records action details only. Prompts, passwords, access tokens, and response content are not saved.', 'bitwisecode-agent-tools-for-mcp' ); ?></p></div>
			<?php if ( ! $events ) : ?>
				<div class="bc-empty"><strong><?php esc_html_e( 'No activity yet', 'bitwisecode-agent-tools-for-mcp' ); ?></strong><p><?php esc_html_e( 'Actions performed through connected assistants will appear here when they occur.', 'bitwisecode-agent-tools-for-mcp' ); ?></p></div>
			<?php else : ?>
				<div class="bc-table-scroll">
					<table class="widefat bc-events"><thead><tr><th><?php esc_html_e( 'Time (UTC)', 'bitwisecode-agent-tools-for-mcp' ); ?></th><th><?php esc_html_e( 'WordPress user', 'bitwisecode-agent-tools-for-mcp' ); ?></th><th><?php esc_html_e( 'Ability', 'bitwisecode-agent-tools-for-mcp' ); ?></th><th><?php esc_html_e( 'Type', 'bitwisecode-agent-tools-for-mcp' ); ?></th><th><?php esc_html_e( 'Outcome', 'bitwisecode-agent-tools-for-mcp' ); ?></th></tr></thead><tbody>
						<?php foreach ( $events as $event ) : ?>
							<tr>
								<td><?php echo esc_html( gmdate( 'Y-m-d H:i:s', $event['time'] ) ); ?></td>
								<td><?php echo esc_html( '#' . $event['user_id'] ); ?></td>
								<td><code><?php echo esc_html( $event['ability'] ); ?></code></td>
								<td><?php echo esc_html( 'write' === $event['kind'] ? __( 'Edit', 'bitwisecode-agent-tools-for-mcp' ) : __( 'Read', 'bitwisecode-agent-tools-for-mcp' ) ); ?></td>
								<td><?php echo esc_html( 'error' === $event['outcome'] ? __( 'Failed', 'bitwisecode-agent-tools-for-mcp' ) : __( 'Completed', 'bitwisecode-agent-tools-for-mcp' ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody></table>
				</div>
			<?php endif; ?>
			<div class="bc-activity-actions">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="bc_mcp_export_activity" />
					<?php wp_nonce_field( 'bc_mcp_export_activity' ); ?>
					<?php submit_button( __( 'Export CSV', 'bitwisecode-agent-tools-for-mcp' ), 'secondary', 'submit', false ); ?>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-bc-clear-activity>
					<input type="hidden" name="action" value="bc_mcp_clear_activity" />
					<?php wp_nonce_field( 'bc_mcp_clear_activity' ); ?>
					<?php submit_button( __( 'Clear history', 'bitwisecode-agent-tools-for-mcp' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the dashboard.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$writes  = BC_MCP_Abilities_Admin::writable_abilities();
		$enabled = array_filter( array_keys( $writes ), array( 'BC_MCP_Abilities_Admin', 'is_enabled' ) );
		$total   = 0;
		if ( function_exists( 'wp_get_abilities' ) ) {
			foreach ( (array) wp_get_abilities() as $ability ) {
				if ( is_object( $ability ) && method_exists( $ability, 'get_name' ) && 0 === strpos( $ability->get_name(), 'bc-mcp-abilities/' ) ) {
					++$total;
				}
			}
		}
		$server_on = BC_MCP_Abilities_Server::enabled();
		$oauth_on  = BC_MCP_Abilities_OAuth::enabled();
		$groups    = array(
			__( 'Content & posts', 'bitwisecode-agent-tools-for-mcp' )    => array( 'create-draft', 'update-content', 'restore-revision', 'create-custom-draft', 'update-custom-content' ),
			__( 'Elementor', 'bitwisecode-agent-tools-for-mcp' )          => array( 'elementor-update-text', 'elementor-undo', 'elementor-create-document', 'elementor-update-settings', 'elementor-add-element', 'elementor-delete-element', 'elementor-move-element', 'elementor-regenerate-css' ),
			__( 'WooCommerce', 'bitwisecode-agent-tools-for-mcp' )        => array( 'wc-update-stock', 'wc-update-prices' ),
			__( 'Taxonomies & menus', 'bitwisecode-agent-tools-for-mcp' ) => array( 'create-taxonomy-term', 'assign-post-terms', 'create-menu', 'add-menu-item' ),
			__( 'SEO & media', 'bitwisecode-agent-tools-for-mcp' )        => array( 'rank-math-update', 'yoast-seo-update', 'upload-image', 'update-media-alt' ),
		);

		$grouped = array();
		foreach ( $groups as $slugs ) {
			$grouped = array_merge( $grouped, $slugs );
		}
		$other = array_diff( array_keys( $writes ), $grouped );
		if ( $other ) {
			$groups[ __( 'Additional permissions', 'bitwisecode-agent-tools-for-mcp' ) ] = $other;
		}
		?>
		<div class="wrap bc-mcp-admin" id="bc-mcp-admin">
			<div class="bc-hero">
				<div class="bc-hero-brand"><div class="bc-brand-mark" aria-hidden="true">BC</div><span><?php esc_html_e( 'by BitwiseCode', 'bitwisecode-agent-tools-for-mcp' ); ?></span></div>
				<div class="bc-hero-row">
					<div><h1><?php esc_html_e( 'MCP Abilities', 'bitwisecode-agent-tools-for-mcp' ); ?></h1><p><?php esc_html_e( 'Manage AI connections, permissions, and activity for your WordPress website.', 'bitwisecode-agent-tools-for-mcp' ); ?></p></div>
					<div class="bc-hero-version"><span><?php esc_html_e( 'WordPress integration', 'bitwisecode-agent-tools-for-mcp' ); ?></span></div>
				</div>
			</div>
			<div class="bc-layout">
				<nav class="bc-sidebar" role="tablist" aria-label="<?php esc_attr_e( 'MCP settings sections', 'bitwisecode-agent-tools-for-mcp' ); ?>" aria-orientation="vertical">
					<p class="bc-sidebar-label"><?php esc_html_e( 'WORKSPACE', 'bitwisecode-agent-tools-for-mcp' ); ?></p>
					<button type="button" role="tab" class="bc-tab is-active" id="bc-tab-overview" data-bc-tab="overview" aria-controls="bc-panel-overview" aria-selected="true"><span class="dashicons dashicons-dashboard" aria-hidden="true"></span><?php esc_html_e( 'Overview', 'bitwisecode-agent-tools-for-mcp' ); ?></button>
					<button type="button" role="tab" class="bc-tab" id="bc-tab-connections" data-bc-tab="connections" aria-controls="bc-panel-connections" aria-selected="false"><span class="dashicons dashicons-admin-links" aria-hidden="true"></span><?php esc_html_e( 'Connections', 'bitwisecode-agent-tools-for-mcp' ); ?></button>
					<button type="button" role="tab" class="bc-tab" id="bc-tab-abilities" data-bc-tab="abilities" aria-controls="bc-panel-abilities" aria-selected="false"><span class="dashicons dashicons-admin-settings" aria-hidden="true"></span><?php esc_html_e( 'Abilities & permissions', 'bitwisecode-agent-tools-for-mcp' ); ?></button>
					<button type="button" role="tab" class="bc-tab" id="bc-tab-activity" data-bc-tab="activity" aria-controls="bc-panel-activity" aria-selected="false"><span class="dashicons dashicons-clipboard" aria-hidden="true"></span><?php esc_html_e( 'Activity history', 'bitwisecode-agent-tools-for-mcp' ); ?></button>
					<button type="button" role="tab" class="bc-tab" id="bc-tab-diagnostics" data-bc-tab="diagnostics" aria-controls="bc-panel-diagnostics" aria-selected="false"><span class="dashicons dashicons-list-view" aria-hidden="true"></span><?php esc_html_e( 'Diagnostics', 'bitwisecode-agent-tools-for-mcp' ); ?></button>
					<div class="bc-sidebar-footer"><span class="dashicons dashicons-lock" aria-hidden="true"></span><span><?php esc_html_e( 'Website changes are disabled by default. WordPress user permissions always apply.', 'bitwisecode-agent-tools-for-mcp' ); ?></span></div>
				</nav>
				<main class="bc-workspace">
					<section class="bc-tab-panel" id="bc-panel-overview" role="tabpanel" aria-labelledby="bc-tab-overview">
						<div class="bc-section-header"><div><p class="bc-eyebrow"><?php esc_html_e( 'Overview', 'bitwisecode-agent-tools-for-mcp' ); ?></p><h2><?php esc_html_e( 'Your website at a glance', 'bitwisecode-agent-tools-for-mcp' ); ?></h2><p><?php esc_html_e( 'See your available actions, manage access, and review connection activity in one place.', 'bitwisecode-agent-tools-for-mcp' ); ?></p></div></div>
						<div class="bc-stats">
							<div class="bc-stat"><span class="bc-stat-icon dashicons dashicons-admin-network" aria-hidden="true"></span><strong><?php echo esc_html( (string) $total ); ?></strong><span><?php esc_html_e( 'Available actions', 'bitwisecode-agent-tools-for-mcp' ); ?></span></div>
							<div class="bc-stat"><span class="bc-stat-icon dashicons dashicons-lock" aria-hidden="true"></span><strong><?php echo esc_html( (string) count( $enabled ) ); ?> <small>/ <?php echo esc_html( (string) count( $writes ) ); ?></small></strong><span><?php esc_html_e( 'Enabled editing actions', 'bitwisecode-agent-tools-for-mcp' ); ?></span></div>
							<div class="bc-stat"><span class="bc-stat-icon dashicons dashicons-admin-links" aria-hidden="true"></span><strong><?php echo esc_html( $server_on && $oauth_on ? __( 'Configured', 'bitwisecode-agent-tools-for-mcp' ) : __( 'Not configured', 'bitwisecode-agent-tools-for-mcp' ) ); ?></strong><span><?php esc_html_e( 'Connection settings', 'bitwisecode-agent-tools-for-mcp' ); ?></span></div>
						</div>
						<div class="bc-overview-grid">
							<div class="bc-card">
								<div class="bc-card-title"><h3><?php esc_html_e( 'Connection status', 'bitwisecode-agent-tools-for-mcp' ); ?></h3><p><?php esc_html_e( 'This section shows which connection settings are enabled on your website.', 'bitwisecode-agent-tools-for-mcp' ); ?></p></div>
								<div class="bc-overview-row"><span><?php esc_html_e( 'MCP endpoint', 'bitwisecode-agent-tools-for-mcp' ); ?></span><?php self::status( $server_on ); ?></div>
								<div class="bc-overview-row"><span><?php esc_html_e( 'OAuth authorization', 'bitwisecode-agent-tools-for-mcp' ); ?></span><?php self::status( $oauth_on ); ?></div>
								<div class="bc-overview-row"><span><?php esc_html_e( 'HTTPS website', 'bitwisecode-agent-tools-for-mcp' ); ?></span><?php self::status( is_ssl() ); ?></div>
								<button type="button" class="button bc-outline-button" data-bc-goto="connections"><?php esc_html_e( 'Manage connections', 'bitwisecode-agent-tools-for-mcp' ); ?></button>
							</div>
							<div class="bc-card bc-card-accent">
								<div class="bc-card-title"><h3><?php esc_html_e( 'Manage access', 'bitwisecode-agent-tools-for-mcp' ); ?></h3><p><?php esc_html_e( 'Read-only actions follow WordPress user permissions. Website changes must be enabled separately by an administrator.', 'bitwisecode-agent-tools-for-mcp' ); ?></p></div>
								<p class="bc-spotlight-number"><?php echo esc_html( (string) count( $writes ) ); ?></p>
								<p class="bc-muted"><?php esc_html_e( 'Available editing permissions', 'bitwisecode-agent-tools-for-mcp' ); ?></p>
								<button type="button" class="button button-primary" data-bc-goto="abilities"><?php esc_html_e( 'Manage abilities', 'bitwisecode-agent-tools-for-mcp' ); ?></button>
							</div>
						</div>
						<div class="bc-alert"><span class="dashicons dashicons-info" aria-hidden="true"></span><p><?php esc_html_e( 'For security, enable only the actions you need. Connected assistants can make changes to your website when you grant editing access.', 'bitwisecode-agent-tools-for-mcp' ); ?></p></div>
					</section>
					<section class="bc-tab-panel" id="bc-panel-connections" role="tabpanel" aria-labelledby="bc-tab-connections"><?php self::connections(); ?></section>
					<section class="bc-tab-panel" id="bc-panel-abilities" role="tabpanel" aria-labelledby="bc-tab-abilities">
						<div class="bc-section-header"><div><p class="bc-eyebrow"><?php esc_html_e( 'Access controls', 'bitwisecode-agent-tools-for-mcp' ); ?></p><h2><?php esc_html_e( 'Abilities & permissions', 'bitwisecode-agent-tools-for-mcp' ); ?></h2><p><?php esc_html_e( 'Choose which website changes connected AI assistants are allowed to make.', 'bitwisecode-agent-tools-for-mcp' ); ?></p></div></div>
						<div class="bc-alert"><span class="dashicons dashicons-shield" aria-hidden="true"></span><p><?php esc_html_e( 'Enabling an action allows authorized WordPress users to perform it through connected assistants. No changes are made simply by enabling an action.', 'bitwisecode-agent-tools-for-mcp' ); ?></p></div>
						<?php self::read_only_catalog(); ?>
						<div class="bc-card">
							<form method="post" action="options.php" id="bc-permissions-form">
								<?php settings_fields( 'bc_mcp_abilities' ); ?>
								<input type="hidden" name="<?php echo esc_attr( BC_MCP_Abilities_Admin::OPTION ); ?>" value="" />
								<div class="bc-permissions-toolbar">
									<div class="bc-search-wrap"><span class="dashicons dashicons-search" aria-hidden="true"></span><input type="search" data-bc-search placeholder="<?php esc_attr_e( 'Search abilities…', 'bitwisecode-agent-tools-for-mcp' ); ?>" aria-label="<?php esc_attr_e( 'Search write abilities', 'bitwisecode-agent-tools-for-mcp' ); ?>" /></div>
									<span class="bc-count"><strong data-bc-enabled-count><?php echo esc_html( (string) count( $enabled ) ); ?></strong> / <?php echo esc_html( (string) count( $writes ) ); ?> <?php esc_html_e( 'enabled', 'bitwisecode-agent-tools-for-mcp' ); ?></span>
								</div>
								<?php foreach ( $groups as $title => $slugs ) : ?>
									<?php self::ability_group( $title, $slugs, $writes ); ?>
								<?php endforeach; ?>
								<p class="bc-search-empty" data-bc-no-results hidden><?php esc_html_e( 'No matching permissions found.', 'bitwisecode-agent-tools-for-mcp' ); ?></p>
								<div class="bc-sticky-actions"><p><?php esc_html_e( 'Changes take effect after you save these permissions.', 'bitwisecode-agent-tools-for-mcp' ); ?></p><?php submit_button( __( 'Save permissions', 'bitwisecode-agent-tools-for-mcp' ), 'primary', 'submit', false ); ?></div>
							</form>
						</div>
					</section>
					<section class="bc-tab-panel" id="bc-panel-activity" role="tabpanel" aria-labelledby="bc-tab-activity"><?php self::activity(); ?></section>
					<section class="bc-tab-panel" id="bc-panel-diagnostics" role="tabpanel" aria-labelledby="bc-tab-diagnostics"><?php self::diagnostics(); ?></section>
				</main>
			</div>
		</div>
		<?php
	}
}
