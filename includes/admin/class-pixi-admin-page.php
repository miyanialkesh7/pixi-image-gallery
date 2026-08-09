<?php
/**
 * Admin Dashboard Page
 *
 * Adds a top-level "Pixi Gallery" admin page that shows:
 * - Required plugin status (Elementor: not installed / installed-inactive / active)
 * - A premium upgrade section (powered by Freemius)
 *
 * @package    Pixi_Image_Gallery
 * @subpackage Pixi_Image_Gallery/includes/admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Renders the "Pixi Gallery" top-level admin page.
 *
 * @since 1.0.0
 */
class Pixi_Image_Gallery_Admin_Page {

	/**
	 * Slug used for the admin menu page.
	 *
	 * @var string
	 */
	const MENU_SLUG = 'pixi-image-gallery';

	/**
	 * Register hooks.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Register the top-level admin menu page.
	 *
	 * @since 1.0.0
	 */
	public function register_admin_menu() {

		add_menu_page(
			esc_html__( 'Pixi Image Gallery', 'pixi-image-gallery' ),
			esc_html__( 'Pixi Gallery', 'pixi-image-gallery' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_admin_page' ),
			'dashicons-format-gallery',
			59
		);

		add_submenu_page(
			self::MENU_SLUG,
			esc_html__( 'Dashboard', 'pixi-image-gallery' ),
			esc_html__( 'Dashboard', 'pixi-image-gallery' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_admin_page' )
		);
	}

	/**
	 * Enqueue admin-only CSS for this screen.
	 *
	 * @since 1.0.0
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_assets( $hook ) {

		if ( strpos( $hook, self::MENU_SLUG ) === false ) {
			return;
		}

		wp_register_style( 'pixi-admin-page', false, array(), PIXI_IMAGE_GALLERY_VERSION );
		wp_enqueue_style( 'pixi-admin-page' );
		wp_add_inline_style( 'pixi-admin-page', $this->admin_inline_css() );
	}

	/**
	 * Whether Elementor is installed (regardless of active state).
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	private function is_elementor_installed() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$all_plugins = get_plugins();
		return isset( $all_plugins['elementor/elementor.php'] );
	}

	/**
	 * Whether Elementor is installed AND active.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	private function is_elementor_active() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		return is_plugin_active( 'elementor/elementor.php' );
	}

	/**
	 * Render the requirement status row for Elementor.
	 *
	 * @since 1.0.0
	 */
	private function render_elementor_status_row() {

		if ( $this->is_elementor_active() ) {
			$status_label = esc_html__( 'Active', 'pixi-image-gallery' );
			$status_class = 'pixi-status--active';
			$action_html  = '';
		} elseif ( $this->is_elementor_installed() ) {
			$status_label = esc_html__( 'Installed, not activated', 'pixi-image-gallery' );
			$status_class = 'pixi-status--warning';

			$activate_url = wp_nonce_url(
				admin_url( 'plugins.php?action=activate&plugin=elementor/elementor.php' ),
				'activate-plugin_elementor/elementor.php'
			);

			$action_html = sprintf(
				'<a href="%s" class="button button-secondary">%s</a>',
				esc_url( $activate_url ),
				esc_html__( 'Activate Elementor', 'pixi-image-gallery' )
			);
		} else {
			$status_label = esc_html__( 'Not installed', 'pixi-image-gallery' );
			$status_class = 'pixi-status--error';

			$install_url = wp_nonce_url(
				self_admin_url( 'update.php?action=install-plugin&plugin=elementor' ),
				'install-plugin_elementor'
			);

			$action_html = sprintf(
				'<a href="%s" class="button button-primary">%s</a>',
				esc_url( $install_url ),
				esc_html__( 'Install Elementor', 'pixi-image-gallery' )
			);
		}

		?>
		<tr>
			<td class="pixi-req-name">
				<strong><?php esc_html_e( 'Elementor', 'pixi-image-gallery' ); ?></strong>
				<p class="description"><?php esc_html_e( 'Required to build and display galleries with the Pixi widgets.', 'pixi-image-gallery' ); ?></p>
			</td>
			<td class="pixi-req-status">
				<span class="pixi-status-badge <?php echo esc_attr( $status_class ); ?>"><?php echo esc_html( $status_label ); ?></span>
			</td>
			<td class="pixi-req-action">
				<?php echo $action_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_url()/esc_html() pieces above. ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Render the premium upgrade section, powered by Freemius.
	 *
	 * @since 1.0.0
	 */
	private function render_upgrade_section() {

		if ( ! function_exists( 'pxel_fs' ) ) {
			return;
		}

		$fs = pxel_fs();

		// Already on premium / paying — no need to show the upgrade pitch.
		if ( $fs->is_paying() || $fs->is_premium() ) {
			?>
			<div class="pixi-upgrade-box pixi-upgrade-box--active">
				<h2><?php esc_html_e( 'You\'re on Premium 🎉', 'pixi-image-gallery' ); ?></h2>
				<p><?php esc_html_e( 'Thanks for supporting Pixi Image Gallery! All premium layouts and filters are unlocked.', 'pixi-image-gallery' ); ?></p>
			</div>
			<?php
			return;
		}

		?>
		<div class="pixi-upgrade-box">
			<h2><?php esc_html_e( 'Unlock Premium Features', 'pixi-image-gallery' ); ?></h2>
			<p><?php esc_html_e( 'Get advanced layouts, AJAX filters, and priority support with Pixi Image Gallery Premium.', 'pixi-image-gallery' ); ?></p>
			<?php
			// Freemius's own pricing/checkout URL — handles plans, currency, and checkout for you.
			$upgrade_url = $fs->get_upgrade_url();
			?>
			<a href="<?php echo esc_url( $upgrade_url ); ?>"
				class="button button-primary button-hero pixi-upgrade-btn"
				target="_top">
				<?php esc_html_e( 'Upgrade to Premium', 'pixi-image-gallery' ); ?>
			</a>
		</div>
		<?php
	}

	/**
	 * Render the full admin page.
	 *
	 * @since 1.0.0
	 */
	public function render_admin_page() {

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap pixi-admin-wrap">
			<h1><?php esc_html_e( 'Pixi Image Gallery', 'pixi-image-gallery' ); ?></h1>
			<p class="pixi-version">
				<?php
				printf(
					/* translators: %s: plugin version */
					esc_html__( 'Version %s', 'pixi-image-gallery' ),
					esc_html( defined( 'PIXI_IMAGE_GALLERY_VERSION' ) ? PIXI_IMAGE_GALLERY_VERSION : '' )
				);
				?>
			</p>

			<h2 class="pixi-section-title"><?php esc_html_e( 'Required Plugins', 'pixi-image-gallery' ); ?></h2>
			<table class="widefat pixi-requirements-table" cellspacing="0">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Plugin', 'pixi-image-gallery' ); ?></th>
						<th><?php esc_html_e( 'Status', 'pixi-image-gallery' ); ?></th>
						<th><?php esc_html_e( 'Action', 'pixi-image-gallery' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php $this->render_elementor_status_row(); ?>
				</tbody>
			</table>

			<?php $this->render_upgrade_section(); ?>

		</div>
		<?php
	}

	/**
	 * Inline CSS for the admin page (kept inline/self-contained to avoid an extra asset file).
	 *
	 * @since 1.0.0
	 * @return string
	 */
	private function admin_inline_css() {
		return '
			.pixi-admin-wrap { max-width: 900px; }
			.pixi-version { color: #646970; margin-top: -8px; }
			.pixi-section-title { margin-top: 28px; }
			.pixi-requirements-table { margin-top: 10px; border: 1px solid #dcdcde; }
			.pixi-requirements-table th, .pixi-requirements-table td { padding: 14px 16px; vertical-align: middle; }
			.pixi-req-name .description { margin: 4px 0 0; }
			.pixi-status-badge { display: inline-block; padding: 4px 10px; border-radius: 3px; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .02em; }
			.pixi-status-badge.pixi-status--active { background: #edfaef; color: #1a7f37; }
			.pixi-status-badge.pixi-status--warning { background: #fff8e5; color: #9a6700; }
			.pixi-status-badge.pixi-status--error { background: #fdeded; color: #c4264e; }
			.pixi-upgrade-box { margin-top: 28px; padding: 28px; background: linear-gradient(135deg,#1d2327 0%,#3c434a 100%); border-radius: 6px; color: #fff; }
			.pixi-upgrade-box h2 { color: #fff; margin-top: 0; }
			.pixi-upgrade-box p { color: #d3d5d9; max-width: 560px; }
			.pixi-upgrade-box--active { background: linear-gradient(135deg,#1a7f37 0%,#2ea043 100%); }
			.pixi-upgrade-btn { margin-top: 6px; }
		';
	}
}
