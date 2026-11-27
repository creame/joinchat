<?php
/**
 * The core plugin class.
 *
 * @package    Joinchat
 */

defined( 'WPINC' ) || exit;

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    Joinchat
 * @subpackage Joinchat/includes
 * @author     Creame <hola@crea.me>
 */
class Joinchat {

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      Joinchat_Loader    $loader    Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area and
	 * the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {

		$this->load_dependencies();
		$this->set_locale();
		$this->load_integrations();

		$this->define_tracking_hooks();
		$this->define_admin_hooks();
		$this->define_public_hooks();
		$this->define_premium_hooks();

		// WordPress 5.9 or higher.
		$this->define_gutenberg_hooks();

		add_action( 'joinchat_run_pre', array( $this, 'define_preview_hooks' ) );
	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * Include the following files that make up the plugin:
	 *
	 * - Joinchat_Loader. Orchestrates the hooks of the plugin.
	 * - Joinchat_Common. Defines all common functionality for the plugin.
	 * - Joinchat_i18n. Defines internationalization functionality.
	 * - Joinchat_Integrations. Defines thrid party integrations.
	 * - Joinchat_Util. Defines common utilities.
	 * - Joinchat_Abilities. Manages plugin abilities API.
	 *
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @return   void
	 */
	private function load_dependencies() {

		require_once JOINCHAT_DIR . 'includes/class-joinchat-loader.php';
		require_once JOINCHAT_DIR . 'includes/class-joinchat-common.php';
		require_once JOINCHAT_DIR . 'includes/class-joinchat-i18n.php';
		require_once JOINCHAT_DIR . 'includes/class-joinchat-integrations.php';
		require_once JOINCHAT_DIR . 'includes/class-joinchat-util.php';
		require_once JOINCHAT_DIR . 'includes/class-joinchat-abilities.php';

		$this->loader = new Joinchat_Loader();
		jc_common(); // Instance Joinchat_Common.
		Joinchat_Abilities::init(); // Initialize Abilities API registration.
	}

	/**
	 * Define the locale for this plugin for internationalization.
	 *
	 * Uses the Joinchat_i18n class in order to set the domain and to register the hook
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @return   void
	 */
	private function set_locale() {

		$plugin_i18n = new Joinchat_I18n();

		$this->loader->add_action( 'init', $plugin_i18n, 'init', 11 );
	}

	/**
	 * Load third party plugins integrations
	 *
	 * @since    3.0.0
	 * @access   private
	 * @return   void
	 */
	private function load_integrations() {

		$plugin_integrations = new Joinchat_Integrations();

		// No delegate to $this->loader, use WordPress add_action.
		// At 'plugins_loaded' hook can determine if other plugins are present.
		add_action( 'plugins_loaded', array( $plugin_integrations, 'load_integrations' ) );
	}

	/**
	 * Register all hooks related to click tracking.
	 *
	 * @since    6.2.0
	 * @access   private
	 * @return   void
	 */
	private function define_tracking_hooks() {

		require_once JOINCHAT_DIR . 'includes/class-joinchat-tracking.php';

		$plugin_tracking = new Joinchat_Tracking();

		if ( ! $plugin_tracking->is_enabled() ) {
			return;
		}

		$this->loader->add_action( 'rest_api_init', $plugin_tracking, 'register_rest_routes' );
		$this->loader->add_action( 'wp_dashboard_setup', $plugin_tracking, 'register_dashboard_widget' );
	}

	/**
	 * Register all of the hooks related to gutenberg functionality
	 * of the plugin.
	 *
	 * @since    4.5.0
	 * @access   private
	 * @return   void
	 */
	private function define_gutenberg_hooks() {

		require_once JOINCHAT_DIR . 'gutenberg/class-joinchat-gutenberg.php';

		$plugin_gutenberg = new Joinchat_Gutenberg();

		$this->loader->add_action( 'init', $plugin_gutenberg, 'register_meta', 11 );
		$this->loader->add_action( 'init', $plugin_gutenberg, 'register_blocks', 11 );

		$this->loader->add_action( 'admin_init', $plugin_gutenberg, 'register_patterns' );
		$this->loader->add_action( 'enqueue_block_editor_assets', $plugin_gutenberg, 'enqueue_editor_assets' );

		$this->loader->add_action( 'wp_footer', $plugin_gutenberg, 'root_styles', 100 );
	}

	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @return   void
	 */
	private function define_admin_hooks() {

		if ( ! is_admin() ) {
			return;
		}

		require_once JOINCHAT_DIR . 'admin/class-joinchat-admin.php';
		require_once JOINCHAT_DIR . 'admin/class-joinchat-admin-page.php';
		require_once JOINCHAT_DIR . 'admin/class-joinchat-admin-onboard.php';

		$this->loader->add_filter( 'option_page_capability_joinchat', 'Joinchat_Util', 'capability' );

		$plugin_admin = new Joinchat_Admin();

		$this->loader->add_action( 'admin_init', $plugin_admin, 'register_setting' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'register_styles' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'register_scripts' );
		$this->loader->add_action( 'admin_notices', $plugin_admin, 'notices' );
		$this->loader->add_action( 'wp_ajax_joinchat_notice_dismiss', $plugin_admin, 'ajax_notice_dismiss' );
		$this->loader->add_action( 'in_admin_header', $plugin_admin, 'admin_header' );
		// Post meta.
		$this->loader->add_action( 'add_meta_boxes', $plugin_admin, 'add_meta_boxes' );
		$this->loader->add_action( 'save_post', $plugin_admin, 'save_meta', 10, 2 );
		// Term meta.
		$this->loader->add_action( 'load-term.php', $plugin_admin, 'add_term_meta_boxes' );
		$this->loader->add_action( 'load-edit-tags.php', $plugin_admin, 'save_term_meta' );
		// User meta.
		$this->loader->add_action( 'show_user_profile', $plugin_admin, 'user_meta_box' );
		$this->loader->add_action( 'edit_user_profile', $plugin_admin, 'user_meta_box' );
		$this->loader->add_action( 'personal_options_update', $plugin_admin, 'save_user_meta' );
		$this->loader->add_action( 'edit_user_profile_update', $plugin_admin, 'save_user_meta' );

		$this->loader->add_action( 'update_option_joinchat', $plugin_admin, 'clear_cache', 100 );
		// Plugins page.
		$this->loader->add_filter( 'plugin_action_links_' . JOINCHAT_BASENAME, $plugin_admin, 'settings_link' );
		$this->loader->add_filter( 'plugin_row_meta', $plugin_admin, 'plugin_links', 10, 2 );
		// Privacy Policy Guide.
		$this->loader->add_action( 'admin_init', $plugin_admin, 'add_privacy_message' );
		// Compatibility for legacy Joinchat Premium versions.
		$this->loader->add_filter( 'joinchat_enhanced_phone', $plugin_admin, 'compat_enhanced_phone', 5 );
		$this->loader->add_action( 'admin_notices', $plugin_admin, 'notice_enhanced_phone' );

		$plugin_page = new Joinchat_Admin_Page();

		$this->loader->add_action( 'admin_menu', $plugin_page, 'add_menu' );
		$this->loader->add_action( 'admin_init', $plugin_page, 'setting_fields' );
		$this->loader->add_action( 'load_joinchat_settings_page', $plugin_page, 'page_hooks' );

		$plugin_onboard = new Joinchat_Admin_Onboard();

		$this->loader->add_action( 'admin_menu', $plugin_onboard, 'add_menu' );
		$this->loader->add_action( 'admin_head', $plugin_onboard, 'remove_menu' );
		$this->loader->add_action( 'load_joinchat_onboard_page', $plugin_onboard, 'page_hooks' );
		$this->loader->add_action( 'wp_ajax_joinchat_onboard', $plugin_onboard, 'save' );
	}

	/**
	 * Register all of the hooks related to the public-facing functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @return   void
	 */
	private function define_public_hooks() {

		if ( is_admin() || $this->is_login() || wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		require_once JOINCHAT_DIR . 'includes/class-joinchat-formatter.php';
		Joinchat_Formatter::init();

		require_once JOINCHAT_DIR . 'public/class-joinchat-public.php';

		$plugin_public = new Joinchat_Public();

		$this->loader->add_filter( 'joinchat_settings', $plugin_public, 'get_settings' );
		$this->loader->add_action( 'wp', $plugin_public, 'set_chatbox_content', 100 );
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'register_styles' );
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_scripts' );
		$this->loader->add_action( 'wp_print_styles', $plugin_public, 'above_the_fold_styles' );
		$this->loader->add_action( 'wp_footer', $plugin_public, 'footer_html' );
		$this->loader->add_action( 'wp_footer', $plugin_public, 'enqueue_styles' );
		$this->loader->add_action( 'wp_footer', $plugin_public, 'late_enqueue_styles', 30 );
		$this->loader->add_action( 'wp_footer', $plugin_public, 'enqueue_qr_script' );

		// Actions (only) for preview.
		$this->loader->add_action( 'joinchat_preview_footer', $plugin_public, 'footer_html' );
		$this->loader->add_action( 'joinchat_preview_footer', $plugin_public, 'enqueue_qr_script', 5 );
	}

	/**
	 * Register all of the hooks related to render Joinchat preview.
	 *
	 * Run on "init" to check user capability
	 *
	 * @since    5.0.0
	 * @access   public
	 * @return   void
	 */
	public function define_preview_hooks() {

		if ( ! isset( $_GET['joinchat-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		if ( ! current_user_can( Joinchat_Util::capability() ) ) {
			return;
		}

		require_once JOINCHAT_DIR . 'public/class-joinchat-preview.php';

		$plugin_preview = new Joinchat_Preview();

		$this->loader->add_filter( 'template_include', $plugin_preview, 'blank_template', PHP_INT_MAX );
		$this->loader->add_filter( 'get_post_metadata', $plugin_preview, 'disable_postmeta', 1000, 3 );
		$this->loader->add_filter( 'show_admin_bar', $plugin_preview, 'hide_admin_bar', 1000 );
		$this->loader->add_filter( 'joinchat_show', $plugin_preview, 'always_show', 1000 );
		$this->loader->add_filter( 'joinchat_classes', $plugin_preview, 'preview_classes', 10, 2 );
		$this->loader->add_filter( 'joinchat_template', $plugin_preview, 'preview_template' );
		$this->loader->add_filter( 'joinchat_inline_style', $plugin_preview, 'inline_style' );

		$this->loader->add_action( 'wp_print_scripts', $plugin_preview, 'remove_all_scripts', 1000 );
		$this->loader->add_action( 'wp_print_styles', $plugin_preview, 'remove_all_styles', 1000 );
		$this->loader->add_action( 'joinchat_preview_header', $plugin_preview, 'preview_header' );
	}

	/**
	 * Register all of the hooks related to the premium info.
	 *
	 * @since    5.0.0
	 * @access   private
	 * @return   void
	 */
	private function define_premium_hooks() {

		if ( ! is_admin() ) {
			return;
		}

		require_once JOINCHAT_DIR . 'admin/class-joinchat-premium.php';

		$plugin_premium = new Joinchat_Premium();

		$this->loader->add_filter( 'plugin_action_links_' . JOINCHAT_BASENAME, $plugin_premium, 'action_link' );
		$this->loader->add_filter( 'joinchat_admin_tabs', $plugin_premium, 'admin_tab', 1000 );
		$this->loader->add_filter( 'joinchat_tab_premium_sections', $plugin_premium, 'tab_sections' );
		$this->loader->add_filter( 'joinchat_section_output', $plugin_premium, 'section_ouput', 10, 2 );
		$this->loader->add_filter( 'joinchat_field_output', $plugin_premium, 'field_ads', 10, 3 );

		$this->loader->add_action( 'joinchat_admin_header', $plugin_premium, 'header_coupon' );

		$this->loader->add_action( 'joinchat_dashboard_widget_after_chart', $plugin_premium, 'dashboard_ad' );
		$this->loader->add_action( 'wp_ajax_joinchat_dashboard_ad_dismiss', $plugin_premium, 'ajax_dashboard_ad_dismiss' );
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 *
	 * @since    1.0.0
	 * @since    3.0.0     Added actions
	 * @return   void
	 */
	public function run() {

		do_action( 'joinchat_run_pre', $this );

		$this->loader->run();

		do_action( 'joinchat_run_pos', $this );
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @since     1.0.0
	 * @return    Joinchat_Loader    Orchestrates the hooks of the plugin.
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Check if the current request is for the login page.
	 *
	 * @since    6.0.9
	 * @access   private
	 * @return   bool    True if is login page, false otherwise.
	 */
	private function is_login() {
		if ( function_exists( 'is_login' ) ) {
			return is_login();
		}

		return false !== stripos( wp_login_url(), sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ?? '' ) ) );
	}
}
