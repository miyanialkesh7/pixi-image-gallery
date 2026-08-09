<?php
/**
 * The main plugin bootstrap class.
 *
 * @package Pixi_Image_Gallery
 */

namespace Pixi_Image_Gallery;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Plugin class.
 *
 * The main class that initiates and runs the addon.
 *
 * @since 1.0.0
 */
final class Plugin {

	/**
	 * Addon Version
	 *
	 * @since 1.0.0
	 * @var string The addon version.
	 */
	const VERSION = '1.0.0';

	/**
	 * Minimum Elementor Version
	 *
	 * @since 1.0.0
	 * @var string Minimum Elementor version required to run the addon.
	 */
	const MINIMUM_ELEMENTOR_VERSION = '3.5.0';

	/**
	 * Minimum PHP Version
	 *
	 * @since 1.0.0
	 * @var string Minimum PHP version required to run the addon.
	 */
	const MINIMUM_PHP_VERSION = '7.2';

	/**
	 * Instance
	 *
	 * @since 1.0.0
	 * @access private
	 * @static
	 * @var \Pixi_Image_Gallery\Plugin The single instance of the class.
	 */
	private static $instance = null;

	/**
	 * Instance
	 *
	 * Ensures only one instance of the class is loaded or can be loaded.
	 *
	 * @since 1.0.0
	 * @access public
	 * @static
	 * @return \Pixi_Image_Gallery\Plugin An instance of the class.
	 */
	public static function instance() {

		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 *
	 * Perform some compatibility checks to make sure basic requirements are meet.
	 * If all compatibility checks pass, initialize the functionality.
	 *
	 * @since 1.0.0
	 * @access public
	 */
	public function __construct() {

		add_action( 'wp_ajax_pixi_dismiss_elementor_notice', array( $this, 'ajax_dismiss_elementor_notice' ) );

		if ( $this->is_compatible() ) {
			add_action( 'elementor/init', array( $this, 'init' ) );
		}
	}

	/**
	 * AJAX handler: permanently dismiss the "Elementor required" notice
	 * for the current user.
	 *
	 * @since 1.0.0
	 * @access public
	 */
	public function ajax_dismiss_elementor_notice() {

		check_ajax_referer( 'pixi_dismiss_elementor_notice', 'nonce' );

		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_send_json_error();
		}

		update_user_meta( get_current_user_id(), 'pixi_dismissed_elementor_notice', 1 );

		wp_send_json_success();
	}

	/**
	 * Compatibility Checks
	 *
	 * Checks whether the site meets the addon requirement.
	 *
	 * @since 1.0.0
	 * @access public
	 */
	public function is_compatible() {

		// Check if Elementor installed and activated.
		if ( ! did_action( 'elementor/loaded' ) ) {
			add_action( 'admin_notices', array( $this, 'admin_notice_missing_main_plugin' ) );
			return false;
		}

		// Check for required Elementor version.
		if ( ! version_compare( ELEMENTOR_VERSION, self::MINIMUM_ELEMENTOR_VERSION, '>=' ) ) {
			add_action( 'admin_notices', array( $this, 'admin_notice_minimum_elementor_version' ) );
			return false;
		}

		// Check for required PHP version.
		if ( version_compare( PHP_VERSION, self::MINIMUM_PHP_VERSION, '<' ) ) {
			add_action( 'admin_notices', array( $this, 'admin_notice_minimum_php_version' ) );
			return false;
		}

		return true;
	}

	/**
	 * Admin notice
	 *
	 * Warning when the site doesn't have Elementor installed or activated.
	 * Includes a one-click Install/Activate button, and is permanently
	 * dismissible (per-user) via the standard WP notice dismiss button.
	 *
	 * @since 1.0.0
	 * @access public
	 */
	public function admin_notice_missing_main_plugin() {

		// Not a form submission and no state change; only clearing a local copy of the query var.
		if ( isset( $_GET['activate'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			unset( $_GET['activate'] );
		}

		// Respect a permanent per-user dismissal.
		if ( get_user_meta( get_current_user_id(), 'pixi_dismissed_elementor_notice', true ) ) {
			return;
		}

		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$all_plugins         = get_plugins();
		$elementor_installed = isset( $all_plugins['elementor/elementor.php'] );

		if ( $elementor_installed ) {
			$action_url   = wp_nonce_url(
				admin_url( 'plugins.php?action=activate&plugin=elementor/elementor.php' ),
				'activate-plugin_elementor/elementor.php'
			);
			$button_label = __( 'Activate Elementor', 'pixi-image-gallery' );
		} else {
			$action_url   = wp_nonce_url(
				self_admin_url( 'update.php?action=install-plugin&plugin=elementor' ),
				'install-plugin_elementor'
			);
			$button_label = __( 'Install Elementor', 'pixi-image-gallery' );
		}

		$message = sprintf(
			/* translators: 1: Plugin name 2: Elementor */
			esc_html__( '"%1$s" requires "%2$s" to be installed and activated.', 'pixi-image-gallery' ),
			'<strong>' . esc_html__( 'Pixi Image Gallery', 'pixi-image-gallery' ) . '</strong>',
			'<strong>' . esc_html__( 'Elementor', 'pixi-image-gallery' ) . '</strong>'
		);

		$dismiss_nonce = wp_create_nonce( 'pixi_dismiss_elementor_notice' );

		?>
		<div class="notice notice-warning is-dismissible pixi-elementor-notice" data-nonce="<?php echo esc_attr( $dismiss_nonce ); ?>">
			<p><?php echo $message; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped pieces above. ?></p>
			<p>
				<a href="<?php echo esc_url( $action_url ); ?>" class="button button-primary"><?php echo esc_html( $button_label ); ?></a>
			</p>
		</div>
		<script>
		jQuery( function( $ ) {
			$( document ).on( 'click', '.pixi-elementor-notice .notice-dismiss', function () {
				var notice = $( this ).closest( '.pixi-elementor-notice' );
				$.post( ajaxurl, {
					action: 'pixi_dismiss_elementor_notice',
					nonce: notice.data( 'nonce' )
				} );
			} );
		} );
		</script>
		<?php
	}

	/**
	 * Admin notice
	 *
	 * Warning when the site doesn't have a minimum required Elementor version.
	 *
	 * @since 1.0.0
	 * @access public
	 */
	public function admin_notice_minimum_elementor_version() {

		// Not a form submission and no state change; only clearing a local copy of the query var.
		if ( isset( $_GET['activate'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			unset( $_GET['activate'] );
		}

		$message = sprintf(
			/* translators: 1: Plugin name 2: Elementor 3: Required Elementor version */
			esc_html__( '"%1$s" requires "%2$s" version %3$s or greater.', 'pixi-image-gallery' ),
			'<strong>' . esc_html__( 'Pixi Image Gallery', 'pixi-image-gallery' ) . '</strong>',
			'<strong>' . esc_html__( 'Elementor', 'pixi-image-gallery' ) . '</strong>',
			self::MINIMUM_ELEMENTOR_VERSION
		);

		printf( '<div class="notice notice-warning is-dismissible"><p>%1$s</p></div>', $message ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped pieces above.
	}

	/**
	 * Admin notice
	 *
	 * Warning when the site doesn't have a minimum required PHP version.
	 *
	 * @since 1.0.0
	 * @access public
	 */
	public function admin_notice_minimum_php_version() {

		// Not a form submission and no state change; only clearing a local copy of the query var.
		if ( isset( $_GET['activate'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			unset( $_GET['activate'] );
		}

		$message = sprintf(
			/* translators: 1: Plugin name 2: PHP 3: Required PHP version */
			esc_html__( '"%1$s" requires "%2$s" version %3$s or greater.', 'pixi-image-gallery' ),
			'<strong>' . esc_html__( 'Pixi Image Gallery', 'pixi-image-gallery' ) . '</strong>',
			'<strong>' . esc_html__( 'PHP', 'pixi-image-gallery' ) . '</strong>',
			self::MINIMUM_PHP_VERSION
		);

		printf( '<div class="notice notice-warning is-dismissible"><p>%1$s</p></div>', $message ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped pieces above.
	}

	/**
	 * Initialize
	 *
	 * Load the addons functionality only after Elementor is initialized.
	 *
	 * Fired by `elementor/init` action hook.
	 *
	 * @since 1.0.0
	 * @access public
	 */
	public function init() {

		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );

		add_action( 'elementor/elements/categories_registered', array( $this, 'custom_pixi_widget_categories' ) );

		add_action( 'elementor/frontend/after_enqueue_styles', array( $this, 'pixi_frontend_stylesheets' ) );

		add_action( 'elementor/frontend/after_register_scripts', array( $this, 'pixi_frontend_scripts' ) );
	}

	/**
	 * Register Widgets
	 *
	 * Load widgets files and register new Elementor widgets.
	 *
	 * Fired by `elementor/widgets/register` action hook.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
	 */
	public function register_widgets( $widgets_manager ) {

		require_once __DIR__ . '/widgets/pixi-gallery.php';
		require_once __DIR__ . '/widgets/pixi-gallery-filter.php';
		require_once __DIR__ . '/widgets/pixi-gallery-custom-filter.php';

		$widgets_manager->register( new \Pixi_Image_Gallery\Pixi_Image_Gallery_Lite() );
		$widgets_manager->register( new \Pixi_Image_Gallery\Pixi_Image_Gallery_Filter() );
		$widgets_manager->register( new \Pixi_Image_Gallery\Pixi_Image_Gallery_Custom_Filter() );
	}


	/**
	 * Enqueue/Registers styles.
	 */
	public function pixi_frontend_stylesheets() {
		wp_enqueue_style( 'gallery-common-style', plugins_url( 'assets/css/common.css', __FILE__ ), array(), PIXI_IMAGE_GALLERY_VERSION );
		wp_enqueue_style( 'bootstrap-style', plugins_url( 'assets/css/bootstrap.min.css', __FILE__ ), array(), PIXI_IMAGE_GALLERY_VERSION );
		wp_enqueue_style( 'animate', plugins_url( 'assets/css/animate.css', __FILE__ ), array(), PIXI_IMAGE_GALLERY_VERSION );
		wp_enqueue_style( 'venobox', plugins_url( 'assets/css/venobox.min.css', __FILE__ ), array(), PIXI_IMAGE_GALLERY_VERSION );
	}


	/**
	 * Enqueue/Registers scripts.
	 */
	public function pixi_frontend_scripts() {
		wp_enqueue_script( 'venobox', plugins_url( 'assets/js/venobox.min.js', __FILE__ ), array( 'jquery' ), PIXI_IMAGE_GALLERY_VERSION, true );
		wp_enqueue_script( 'isotope', plugins_url( 'assets/js/isotope.pkgd.min.js', __FILE__ ), array( 'jquery' ), PIXI_IMAGE_GALLERY_VERSION, true );
		wp_enqueue_script( 'image-loaded', plugins_url( 'assets/js/imagesloaded.pkgd.min.js', __FILE__ ), array( 'isotope', 'jquery' ), PIXI_IMAGE_GALLERY_VERSION, true );
		wp_enqueue_script( 'pixi-filter', plugins_url( 'assets/js/pixi-filter-gallery.js', __FILE__ ), array( 'isotope', 'jquery', 'image-loaded' ), PIXI_IMAGE_GALLERY_VERSION, true );
		wp_enqueue_script( 'pixi-custom-post-filter', plugins_url( 'assets/js/pixi-custom-filter-gallery.js', __FILE__ ), array( 'isotope', 'jquery', 'image-loaded' ), PIXI_IMAGE_GALLERY_VERSION, true );
		wp_enqueue_script( 'main-scripts', plugins_url( 'assets/js/main.js', __FILE__ ), array( 'jquery' ), PIXI_IMAGE_GALLERY_VERSION, true );
		wp_enqueue_script( 'popup-script', plugins_url( 'assets/js/popup-script.js', __FILE__ ), array( 'jquery' ), PIXI_IMAGE_GALLERY_VERSION, true );
	}

	/**
	 * Register Custom Category
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elementor elements manager.
	 */
	public function custom_pixi_widget_categories( $elements_manager ) {

		$categories                  = array();
		$categories['pixi-category'] =
			array(
				'title' => esc_html__( 'Pixi Image Gallery', 'pixi-image-gallery' ),
				'icon'  => 'fa fa-plug',
			);

		$old_categories = $elements_manager->get_categories();
		$categories     = array_merge( $categories, $old_categories );

		$set_categories = function ( $categories ) {
			$this->categories = $categories;
		};

		$set_categories->call( $elements_manager, $categories );
	}
}
