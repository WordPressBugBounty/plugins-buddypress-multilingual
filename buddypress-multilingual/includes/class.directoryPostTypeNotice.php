<?php

namespace WPML\BuddyPress;

class DirectoryPostTypeNotice implements \IWPML_Backend_Action {

	public const DISMISS_ACTION = 'bpml_dismiss_bp_classic_notice';

	public const DISMISSED_META = 'bpml_dismissed_bp_classic_notice';

	public const BP_CLASSIC_FILE = 'bp-classic/class-bp-classic.php';

	private const BP_CLASSIC_SLUG = 'bp-classic';

	private const CAPABILITY = 'install_plugins';

	public function add_hooks(): void {
		add_action( 'admin_notices', [ $this, 'render' ] );
		\BPML\Request\Ajax::register(
			self::DISMISS_ACTION,
			[
				'capability' => self::CAPABILITY,
				'nonce'      => [ self::DISMISS_ACTION, '_wpnonce' ],
			],
			[ $this, 'dismiss' ]
		);
	}

	public static function isNeeded(): bool {
		return function_exists( 'bp_core_get_directory_post_type' )
			&& 'page' !== bp_core_get_directory_post_type();
	}

	public function shouldShow(): bool {
		return current_user_can( self::CAPABILITY )
			&& ! get_user_meta( get_current_user_id(), self::DISMISSED_META, true )
			&& self::isNeeded();
	}

	public function render(): void {
		if ( ! $this->shouldShow() ) {
			return;
		}

		if ( $this->isBpClassicInstalled() ) {
			$remedyUrl   = wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( self::BP_CLASSIC_FILE ) ), 'activate-plugin_' . self::BP_CLASSIC_FILE );
			/* translators: Button in a warning notice in the WordPress admin. It activates the BP Classic plugin, a plugin name that stays in English. */
			$remedyLabel = __( 'Activate BP Classic', 'bpml' );
			/* translators: Last sentence of a warning notice in the WordPress admin, shown when the BP Classic plugin is installed but not active. "BP Classic" is a plugin name and stays in English. */
			$remedyText = __( 'To fix this, activate the BP Classic plugin.', 'bpml' );
		} else {
			$remedyUrl   = wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=' . self::BP_CLASSIC_SLUG ), 'install-plugin_' . self::BP_CLASSIC_SLUG );
			/* translators: Button in a warning notice in the WordPress admin. It installs the BP Classic plugin, a plugin name that stays in English. */
			$remedyLabel = __( 'Install BP Classic', 'bpml' );
			/* translators: Last sentence of a warning notice in the WordPress admin, shown when the BP Classic plugin is not installed. "BP Classic" is a plugin name and stays in English. */
			$remedyText = __( 'To fix this, install and activate the BP Classic plugin.', 'bpml' );
		}

		$dismissUrl = wp_nonce_url(
			add_query_arg( 'action', self::DISMISS_ACTION, admin_url( 'admin-ajax.php' ) ),
			self::DISMISS_ACTION
		);

		printf(
			'<div class="notice notice-warning bpml-bp-classic-notice"><p><strong>%1$s</strong></p><p>%2$s</p><p>%3$s</p><p><a href="%4$s" class="button button-primary">%5$s</a> <a href="%6$s" class="bpml-bp-classic-notice-dismiss">%7$s</a></p></div>',
			/* translators: Title of a warning notice in the WordPress admin. "WPML Multilingual for BuddyPress and BuddyBoss" and "BP Classic" are plugin names and stay in English. */
			esc_html__( 'WPML Multilingual for BuddyPress and BuddyBoss needs the BP Classic plugin', 'bpml' ),
			/* translators: Warning notice in the WordPress admin, shown when BuddyPress 12 or later runs without the BP Classic plugin. "hreflang" is an HTML attribute name and stays in English. */
			esc_html__( 'On member pages and group pages, the language switcher links to the home page of each language. These pages also have no hreflang links.', 'bpml' ),
			esc_html( $remedyText ),
			esc_url( $remedyUrl ),
			esc_html( $remedyLabel ),
			esc_url( $dismissUrl ),
			/* translators: Link in a warning notice in the WordPress admin. It hides the notice for the current user. */
			esc_html__( 'Dismiss', 'bpml' )
		);
	}

	public function dismiss(): void {
		check_ajax_referer( self::DISMISS_ACTION );

		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.' ), 403 );
		}

		update_user_meta( get_current_user_id(), self::DISMISSED_META, 1 );

		wp_safe_redirect( wp_get_referer() ?: admin_url() );
		exit;
	}

	private function isBpClassicInstalled(): bool {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		return array_key_exists( self::BP_CLASSIC_FILE, get_plugins() );
	}

}
