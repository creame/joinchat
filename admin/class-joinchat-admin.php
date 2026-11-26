<?php
/**
 * The admin common functionality of the plugin.
 *
 * @package    Joinchat
 */

defined( 'WPINC' ) || exit;

/**
 * The admin common functionality of the plugin.
 *
 * @since      1.0.0
 * @since      2.0.0      Added visibility settings
 * @since      3.0.0      More extendable admin via hooks
 * @package    Joinchat
 * @subpackage Joinchat/admin
 * @author     Creame <hola@crea.me>
 */
class Joinchat_Admin {

	const KSES_LINK = array(
		'a' => array(
			'href'   => true,
			'target' => array( 'values' => array( '_blank' ) ),
		),
	);

	/**
	 * Initialize the settings for WordPress admin
	 *
	 * @since    5.0.0 (before on JoinchatAdminPage->settings_init())
	 * @access   public
	 * @return   void
	 */
	public function register_setting() {

		// Register WordPress 'joinchat' setting.
		$args = array(
			'type'              => 'array',
			'label'             => esc_html__( 'Joinchat', 'creame-whatsapp-me' ),
			'description'       => esc_html__( 'Joinchat settings', 'creame-whatsapp-me' ),
			'default'           => jc_common()->defaults(),
			'sanitize_callback' => array( $this, 'setting_validate' ),
		);

		register_setting( JOINCHAT_SLUG, JOINCHAT_SLUG, $args );
	}


	/**
	 * Validate settings, clean and set defaults before save
	 *
	 * @since    5.0.0 (before on JoinchatAdminPage->settings_validate())
	 * @param    array $value  contain keys 'id', 'title' and 'callback'.
	 * @return   array
	 */
	public function setting_validate( $value ) {

		// Prevent bad behavior when validate twice on first save
		// bug (view https://core.trac.wordpress.org/ticket/21989).
		if ( count( wp_list_filter( get_settings_errors( JOINCHAT_SLUG ), array( 'code' => 'settings_updated' ) ) ) ) {
			return $value;
		}

		$util = new Joinchat_Util(); // Shortcut.

		$util::maybe_encode_emoji();

		if ( is_array( $value['color'] ) ) {
			$bg   = preg_match( '/^#[a-f0-9]{6}$/i', $value['color']['bg'] ) ? $value['color']['bg'] : '#25d366';
			$text = '0' === $value['color']['text'] ? '0' : '100'; // '0' => black, '100' => white.
		} elseif ( preg_match( '/^(?<bg>#[a-f0-9]{6})(?:\/(?<text>0|100))?$/i', $value['color'], $color ) ) {
			$bg   = $color['bg'];
			$text = $color['text'] ?? '100';
		} else {
			$bg   = '#25d366';
			$text = '100';
		}

		$optin_tags = array(
			'em'     => array(),
			'strong' => array(),
			'a'      => array( 'href' => true ),
		);

		$value['telephone']     = $util::clean_input( $value['telephone'] );
		$value['mobile_only']   = $util::yes_no( $value, 'mobile_only' );
		$value['button_ico']    = jc_common()->get_icons( $value['button_ico'] ) ? $value['button_ico'] : 'app';
		$value['button_image']  = (int) $value['button_image'] * ( $util::yes_no( $value, 'button_image_fixed' ) === 'yes' ? -1 : 1 );
		$value['button_tip']    = mb_substr( $util::clean_input( $value['button_tip'] ), 0, 40 );
		$value['button_delay']  = (int) $value['button_delay'];
		$value['whatsapp_web']  = $util::yes_no( $value, 'whatsapp_web' );
		$value['qr']            = $util::yes_no( $value, 'qr' );
		$value['message_text']  = $util::clean_input( $value['message_text'] );
		$value['message_badge'] = $util::yes_no( $value, 'message_badge' );
		$value['message_send']  = $util::clean_input( $value['message_send'] );
		$value['message_start'] = mb_substr( $util::clean_input( $value['message_start'] ), 0, 40 );
		$value['message_delay'] = (int) $value['message_delay'] * ( $util::yes_no( $value, 'message_delay_on' ) === 'yes' ? 1 : -1 );
		$value['message_views'] = (int) $value['message_views'] ? (int) $value['message_views'] : 1;
		$value['position']      = 'left' !== $value['position'] ? 'right' : 'left';
		$value['color']         = "$bg/$text";
		$value['dark_mode']     = in_array( $value['dark_mode'], array( 'no', 'yes', 'auto' ), true ) ? $value['dark_mode'] : 'no';
		$value['header']        = '__wa__' === $value['header'] ? $value['header'] : mb_substr( $util::clean_input( $value['header_custom'] ), 0, 40 );
		$value['optin_check']   = $util::yes_no( $value, 'optin_check' );
		$value['optin_text']    = wp_kses( $value['optin_text'], $optin_tags );
		$value['gads']          = is_array( $value['gads'] ) ? sprintf( 'AW-%s/%s', mb_substr( $util::clean_input( $value['gads'][0] ), 0, 12 ), mb_substr( $util::clean_input( $value['gads'][1] ), 0, 22 ) ) : '';
		$value['gads']          = 'AW-/' !== $value['gads'] ? $value['gads'] : '';
		$value['tracking']      = $util::yes_no( $value, 'tracking' );
		$value['custom_css']    = trim( $util::clean_nl( $value['custom_css'] ) );
		$value['clear']         = $util::yes_no( $value, 'clear' );
		$value['show_brand']    = $util::yes_no( $value, 'show_brand' );

		if ( isset( $value['view'] ) ) {
			$value['visibility'] = array_filter(
				$value['view'],
				function ( $v ) {
					return 'yes' === $v || 'no' === $v;
				}
			);
		}

		// Clean input items that are not in settings.
		$value = array_intersect_key( $value, jc_common()->settings );

		// Filter for other validations or extra settings.
		$value = apply_filters( 'joinchat_settings_validate', $value, jc_common()->settings );

		add_settings_error( JOINCHAT_SLUG, 'settings_updated', esc_html__( 'Settings saved', 'creame-whatsapp-me' ), 'updated' );

		// Delete notice option.
		if ( $value['telephone'] ) {
			delete_option( 'joinchat_notice_dismiss' );
		}

		// Extra actions on save.
		// @since 5.1.6 add third param $option_name.
		do_action( 'joinchat_settings_validation', $value, jc_common()->settings, JOINCHAT_SLUG );

		return $value;
	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    3.0.0
	 * @since    4.1.15     Added color picker dependency.
	 * @param    string $hook       The id of the page.
	 * @return   void
	 */
	public function register_styles( $hook ) {

		$min  = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
		$deps = array();

		$iti_version = jc_common()->get_iti_version();
		if ( $iti_version ) {
			$deps[] = 'joinchat-iti';
			wp_register_style( 'joinchat-iti', plugins_url( 'lib/intl-tel-input/css/intlTelInput.min.css', __FILE__ ), array(), $iti_version, 'all' );
		}

		wp_register_style( JOINCHAT_SLUG, plugins_url( "css/joinchat{$min}.css", __FILE__ ), $deps, JOINCHAT_VERSION, 'all' );
	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    3.0.0
	 * @since    4.1.4     Added intlTelInput localize.
	 * @param    string $hook       The id of the page.
	 * @return   void
	 */
	public function register_scripts( $hook ) {

		$min  = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
		$deps = array( 'jquery' );

		$iti_version = jc_common()->get_iti_version();
		if ( $iti_version ) {
			$deps[] = 'joinchat-iti';

			$translations = array(
				// Custom placeholder and countryNameLocale.
				'placeholder'              => esc_attr__( 'e.g.', 'creame-whatsapp-me' ),
				'countryNameLocale'        => strtolower( substr( get_user_locale(), 0, 2 ) ),
				// IntlTelInput UI Translatable keys.
				'selectedCountryAriaLabel' => esc_html_x( 'Change country, selected ${countryName} (${dialCode})', 'IntlTelInput UI', 'creame-whatsapp-me' ),
				'noCountrySelected'        => esc_html_x( 'Select country', 'IntlTelInput UI', 'creame-whatsapp-me' ),
				'countryListAriaLabel'     => esc_html_x( 'List of countries', 'IntlTelInput UI', 'creame-whatsapp-me' ),
				'searchPlaceholder'        => esc_html_x( 'Search', 'IntlTelInput UI', 'creame-whatsapp-me' ),
				'clearSearchAriaLabel'     => esc_html_x( 'Clear search', 'IntlTelInput UI', 'creame-whatsapp-me' ),
				'searchEmptyState'         => esc_html_x( 'No results found', 'IntlTelInput UI', 'creame-whatsapp-me' ),
				'searchSummaryAria'        => array(
					'zero'     => esc_html_x( 'No results found', 'IntlTelInput UI', 'creame-whatsapp-me' ),
					'one'      => esc_html_x( '1 result found', 'IntlTelInput UI', 'creame-whatsapp-me' ),
					'multiple' => esc_html_x( '${count} results found', 'IntlTelInput UI', 'creame-whatsapp-me' ),
				),
			);

			wp_register_script( 'joinchat-iti-core', plugins_url( 'lib/intl-tel-input/js/intlTelInputWithUtils.min.js', __FILE__ ), array(), $iti_version, true );
			wp_register_script( 'joinchat-iti', plugins_url( "js/joinchat-iti{$min}.js", __FILE__ ), array( 'joinchat-iti-core' ), JOINCHAT_VERSION, true );
			wp_add_inline_script( 'joinchat-iti', 'var joinchat_iti_l10n = ' . wp_json_encode( $translations ) . ';' );
		}

		wp_register_script( JOINCHAT_SLUG, plugins_url( "js/joinchat{$min}.js", __FILE__ ), $deps, JOINCHAT_VERSION, true );
	}

	/**
	 * Show admin notices
	 *
	 * @since    4.2.0
	 * @access   public
	 * @return   void
	 */
	public function notices() {

		if ( defined( 'DISABLE_NAG_NOTICES' ) && DISABLE_NAG_NOTICES ) {
			return;
		}

		// If no phone number defined.
		if ( empty( jc_common()->settings['telephone'] )
			&& current_user_can( Joinchat_Util::capability() )
			&& ! Joinchat_Util::is_admin_screen( true )
			&& time() >= (int) get_option( 'joinchat_notice_dismiss' )
		) {

			printf(
				'<div class="notice notice-info is-dismissible" id="joinchat-empty-phone"><p><strong>Joinchat</strong>&nbsp;&nbsp;%s %s</p></div>',
				esc_html__( 'You only need to add your WhatsApp number to contact with your users.', 'creame-whatsapp-me' ),
				sprintf( '<a href="%s"><strong>%s</strong></a>', esc_url( Joinchat_Util::admin_url() ), esc_html__( 'Go to settings', 'creame-whatsapp-me' ) )
			);

			printf(
				'<script>jQuery("#joinchat-empty-phone").on("click", ".notice-dismiss", function () {' .
				'jQuery.post(ajaxurl, { action: "joinchat_notice_dismiss", nonce: "%s"}, null, "json");' .
				'});</script>',
				esc_js( wp_create_nonce( 'joinchat_nonce' ) )
			);
		}
	}

	/**
	 * Notice Dismiss
	 *
	 * @since    4.3.1
	 * @access   public
	 * @return   void
	 */
	public function ajax_notice_dismiss() {

		check_ajax_referer( 'joinchat_nonce', 'nonce', true );
		update_option( 'joinchat_notice_dismiss', time() + MONTH_IN_SECONDS, true );
		wp_send_json_success();
	}

	/**
	 * Add link to options page on plugins page
	 *
	 * @since    1.0.0
	 * @access   public
	 * @param    array $links       current plugin links.
	 * @return   array
	 */
	public function settings_link( $links ) {

		$settings_link = sprintf( '<a href="%s">%s</a>', Joinchat_Util::admin_url(), esc_html__( 'Settings', 'creame-whatsapp-me' ) );

		array_unshift( $links, $settings_link );

		return $links;
	}

	/**
	 * Add plugin meta links
	 *
	 * @since    4.0.0
	 * @access   public
	 * @param    array  $plugin_meta       current plugin row meta.
	 * @param    string $plugin_file       plugin file.
	 * @return   array
	 */
	public function plugin_links( $plugin_meta, $plugin_file ) {

		if ( JOINCHAT_BASENAME === $plugin_file ) {
			$plugin_meta[] = sprintf( '<a href="%1$s" target="_blank">%2$s</a>', esc_url( Joinchat_Util::link( 'docs', 'plugins' ) ), esc_html__( 'Documentation', 'creame-whatsapp-me' ) );
			$plugin_meta[] = sprintf( '<a href="%1$s" target="_blank">%2$s</a>', esc_url( Joinchat_Util::link( 'support', 'plugins' ) ), esc_html__( 'Support', 'creame-whatsapp-me' ) );
		}

		return $plugin_meta;
	}

	/**
	 * Add Meta Box for all the public post types
	 *
	 * @since    1.1.0
	 * @since    4.5.0   Added back_compat to disable in block editor
	 * @access   public
	 * @return   void
	 */
	public function add_meta_boxes() {

		$post_types  = jc_common()->get_public_post_types();
		$back_compat = apply_filters( 'joinchat_gutenberg_sidebar', true );

		foreach ( $post_types as $post_type ) {
			add_meta_box(
				JOINCHAT_SLUG,
				__( 'Joinchat', 'creame-whatsapp-me' ),
				array( $this, 'meta_box' ),
				$post_type,
				'side',
				'default',
				array( '__back_compat_meta_box' => $back_compat && post_type_supports( $post_type, 'custom-fields' ) )
			);
		}
	}

	/**
	 * Generate Meta Box html
	 *
	 * @since    1.1.0     (previously named "add_meta_box")
	 * @since    2.0.0     Now can set as [show, hide, default]
	 * @since    2.2.0     Enqueue scripts/styles. Added "telephone"
	 * @since    3.0.3     Capture and filter output
	 * @since    3.2.0     Added filter 'joinchat_metabox_placeholders'
	 * @access   public
	 * @param  WP_Post $post Current post object.
	 * @return void
	 */
	public function meta_box( $post ) {

		// Enqueue assets.
		wp_enqueue_script( JOINCHAT_SLUG );
		wp_enqueue_style( JOINCHAT_SLUG );

		$metadata = get_post_meta( $post->ID, '_joinchat', true );
		$metadata = array_merge(
			array(
				'telephone'    => '',
				'message_text' => '',
				'message_send' => '',
				'view'         => '',
			),
			is_array( $metadata ) ? $metadata : array()
		);

		$placeholders = jc_common()->get_obj_placeholders( $post );
		$metabox_vars = jc_common()->get_obj_vars( $post );

		ob_start();
		include __DIR__ . '/partials/post-meta-box.php';
		$metabox_output = ob_get_clean();

		echo apply_filters( 'joinchat_metabox_output', $metabox_output, $post, $metadata ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Save meta data from "Joinchat"
	 *
	 * @since    4.3.0
	 * @access   public
	 * @param  int                 $id post|term|user ID.
	 * @param  WP_Post|WP_User|int $arg current post, user or term taxonomy id.
	 * @return void
	 */
	public function save_meta( $id, $arg ) {

		if ( ! isset( $_POST['joinchat_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['joinchat_nonce'] ), 'joinchat_data' ) ) {
			return;
		}

		if ( $arg instanceof WP_Post ) {
			$type = 'post';
		} elseif ( $arg instanceof WP_User ) {
			$type = 'user';
		} else {
			$type = 'term';
		}

		if ( 'post' === $type && wp_is_post_autosave( $id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_' . $type, $id ) ) {
			return;
		}

		Joinchat_Util::maybe_encode_emoji();

		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$metadata = array(
			'telephone'    => $_POST['joinchat_telephone'] ?? '',
			'message_text' => $_POST['joinchat_message'] ?? '',
			'message_send' => $_POST['joinchat_message_send'] ?? '',
			'view'         => $_POST['joinchat_view'] ?? '',
		);
		// phpcs:enable

		// Clean and delete empty/false fields.
		$metadata = array_filter( Joinchat_Util::clean_input( $metadata ) );

		$metadata = apply_filters( 'joinchat_metabox_save', $metadata, $id, $type );

		if ( count( $metadata ) ) {
			update_metadata( $type, $id, '_joinchat', $metadata );
		} else {
			delete_metadata( $type, $id, '_joinchat' );
		}
	}

	/**
	 * Generate user edit form fields html
	 *
	 * @since    6.4.0
	 * @access   public
	 * @param  WP_User $user Current user object.
	 * @return void
	 */
	public function user_meta_box( $user ) {

		if ( ! $this->can_edit_user_meta( $user->ID ) ) {
			return;
		}

		// Enqueue assets.
		wp_enqueue_script( JOINCHAT_SLUG );
		wp_enqueue_style( JOINCHAT_SLUG );

		$metadata = get_user_meta( $user->ID, '_joinchat', true );
		$metadata = array_merge(
			array(
				'telephone'    => '',
				'message_text' => '',
				'message_send' => '',
				'view'         => '',
			),
			is_array( $metadata ) ? $metadata : array()
		);

		$placeholders = jc_common()->get_obj_placeholders( $user );
		$metabox_vars = jc_common()->get_obj_vars( $user );

		ob_start();
		include __DIR__ . '/partials/user-meta-box.php';
		$metabox_output = ob_get_clean();

		echo apply_filters( 'joinchat_user_metabox_output', $metabox_output, $user, $metadata ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Save user meta data from "Joinchat"
	 *
	 * User profile update hooks only pass the user ID, so this
	 * wrapper resolves WP_User and delegates to save_meta().
	 *
	 * @since    6.4.0
	 * @access   public
	 * @param  int $id User ID.
	 * @return void
	 */
	public function save_user_meta( $id ) {

		$user = get_user_by( 'id', (int) $id );

		if ( ! $user instanceof WP_User || ! $this->can_edit_user_meta( $user->ID ) ) {
			return;
		}

		$this->save_meta( (int) $id, $user );
	}

	/**
	 * Check if current user can edit Joinchat settings of a user profile
	 *
	 * User settings are shown on the public author archive, so only users who
	 * can publish content are allowed to set them (not subscribers or contributors).
	 *
	 * @since    6.4.5
	 * @access   private
	 * @param  int $user_id User ID.
	 * @return bool
	 */
	private function can_edit_user_meta( $user_id ) {

		$capability = apply_filters( 'joinchat_user_meta_capability', 'publish_posts', $user_id );

		return current_user_can( 'edit_user', $user_id ) && current_user_can( $capability );
	}

	/**
	 * Add term edit form meta fields
	 *
	 * @since    4.3.0
	 * @access   public
	 * @return void
	 */
	public function add_term_meta_boxes() {

		$taxonomies = jc_common()->get_public_taxonomies();

		foreach ( $taxonomies as $taxonomy ) {
			add_action( "{$taxonomy}_edit_form_fields", array( $this, 'term_meta_box' ), 10, 2 );
		}
	}

	/**
	 * Generate term edit form fields html
	 *
	 * @since    4.3.0
	 * @access   public
	 * @param  WP_Term $term Current taxonomy term object.
	 * @param  string  $taxonomy Current taxonomy slug.
	 * @return void
	 */
	public function term_meta_box( $term, $taxonomy ) {

		// Enqueue assets.
		wp_enqueue_script( JOINCHAT_SLUG );
		wp_enqueue_style( JOINCHAT_SLUG );

		$metadata = get_term_meta( $term->term_id, '_joinchat', true );
		$metadata = array_merge(
			array(
				'telephone'    => '',
				'message_text' => '',
				'message_send' => '',
				'view'         => '',
			),
			is_array( $metadata ) ? $metadata : array()
		);

		$placeholders = jc_common()->get_obj_placeholders( $term );
		$metabox_vars = jc_common()->get_obj_vars( $term );

		ob_start();
		include __DIR__ . '/partials/term-meta-box.php';
		$metabox_output = ob_get_clean();

		echo apply_filters( 'joinchat_term_metabox_output', $metabox_output, $term, $metadata, $taxonomy ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Add term save meta fields
	 *
	 * @since    5.0.9
	 * @access   public
	 * @return void
	 */
	public function save_term_meta() {

		$taxonomies = jc_common()->get_public_taxonomies();

		foreach ( $taxonomies as $taxonomy ) {
			add_action( "edited_{$taxonomy}", array( $this, 'save_meta' ), 10, 2 );
		}
	}

	/**
	 * Clear third party cache plugins if joinchat option changed
	 *
	 * @since    4.0.5
	 * @access   public
	 * @return   void
	 */
	public static function clear_cache() {

		// TODO: Prevent Autoptimize clear many times.

		/**
		 * List of callable functions or actions by third party plugins.
		 * format: string callable or array( string callable or hook, [, mixed $parameter [, mixed $... ]] )
		 */
		$cache_plugins = apply_filters(
			'joinchat_cache_plugins',
			array(
				'autoptimizeCache::clearall_actionless', // Autoptimize https://wordpress.org/plugins/autoptimize/.
				'cache_enabler_clear_complete_cache',    // Cache Enabler https://wordpress.org/plugins/cache-enabler/.
				'cachify_flush_cache',                   // Cachify https://wordpress.org/plugins/cachify/.
				'LiteSpeed_Cache_API::purge_all',        // LiteSpeed Cache https://wordpress.org/plugins/litespeed-cache/.
				'sg_cachepress_purge_cache',             // SG Optimizer https://es.wordpress.org/plugins/sg-cachepress/.
				array( 'wpfc_clear_all_cache', true ),   // WP Fastest Cache https://es.wordpress.org/plugins/wp-fastest-cache/.
				'rocket_clean_minify',                   // WP Rocket https://wp-rocket.me.
				'rocket_clean_domain',
				'wp_cache_clear_cache',                  // WP Super Cache https://wordpress.org/plugins/wp-super-cache/.
				'w3tc_flush_all',                        // W3 Total Cache https://wordpress.org/plugins/w3-total-cache/.
			)
		);

		foreach ( $cache_plugins as $callable ) {
			$callable = (array) $callable;

			if ( is_callable( $callable[0] ) ) {
				$callback = array_shift( $callable );
				$callback( ...$callable );
			} elseif ( has_action( $callable[0] ) ) {
				do_action( ...$callable );
			}
		}
	}

	/**
	 * Adds the privacy message.
	 *
	 * @since    5.1.0
	 * @return void
	 */
	public function add_privacy_message() {

		if ( jc_common()->settings['message_delay'] < 0 ) {

			$message = '<p class="privacy-policy-tutorial">' . esc_html__( 'With the current Joinchat settings, no data is collected in the browser.', 'creame-whatsapp-me' ) . '</p>';

		} else {
			$message = '' .
				'<p class="privacy-policy-tutorial">' . esc_html__( 'Joinchat can use LocalStorage to control when the chat window should be shown automatically.', 'creame-whatsapp-me' ) . '</p>' .
				'<p><strong class="privacy-policy-tutorial">' . esc_html__( 'Suggested text:' ) . '</strong> ' . // phpcs:ignore WordPress.WP.I18n.MissingArgDomain
					esc_html__( 'This website may use LocalStorage to control when the contact floating button chat window should be automatically displayed.', 'creame-whatsapp-me' ) . ' ' .
					/* translators: %s: localStorage data names. */
					sprintf( esc_html__( 'These LocalStorage entries (%s) do not contain personal data and do not expire.', 'creame-whatsapp-me' ), '"joinchat_views", "joinchat_hashes"' ) .
				'</p>';
		}

		wp_add_privacy_policy_content( 'Joinchat', apply_filters( 'joinchat_privacy_message', $message ) );
	}

	/**
	 * Custom admin header with Joinchat logo
	 *
	 * @since 6.2.0
	 * @return void
	 */
	public function admin_header() {

		if ( ! Joinchat_Util::is_admin_screen( true ) ) {
			return;
		}

		?>
		<div id="jcadminbar">
			<div class="joinchat-header">
				<h1>
					<img src="<?php echo esc_url( plugin_dir_url( JOINCHAT_FILE ) . '/admin/img/joinchat-icon.svg' ); ?>" width="36" height="36" alt="">
					<img src="<?php echo esc_url( plugin_dir_url( JOINCHAT_FILE ) . '/admin/img/joinchat-logo.svg' ); ?>" width="117" height="26" alt="Joinchat">
				</h1>
				<?php do_action( 'joinchat_admin_header' ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Compatibility for legacy Joinchat Premium versions.
	 *
	 * @since 6.3.0
	 * @param string|false $iti_version IntlTelInput version.
	 * @return string|false
	 */
	public function compat_enhanced_phone( $iti_version ) {

		$premium_version = defined( 'JOINCHAT_PREMIUM_VERSION' ) ? (string) JOINCHAT_PREMIUM_VERSION : false;

		if ( ! $premium_version || version_compare( $premium_version, '6.8', '>=' ) ) {
			return $iti_version;
		}

		return false;
	}

	/**
	 * Print compatibility notice in admin.
	 *
	 * @since 6.3.0
	 * @return void
	 */
	public function notice_enhanced_phone() {

		if ( defined( 'DISABLE_NAG_NOTICES' ) && DISABLE_NAG_NOTICES ) {
			return;
		}

		if ( ! current_user_can( Joinchat_Util::capability() ) || ! Joinchat_Util::is_admin_screen( true ) ) {
			return;
		}

		$premium_version = defined( 'JOINCHAT_PREMIUM_VERSION' ) ? (string) JOINCHAT_PREMIUM_VERSION : false;

		if ( ! $premium_version || version_compare( $premium_version, '6.8', '>=' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
			esc_html__( 'Joinchat Premium is not compatible with current Joinchat enhanced phone input. You can continue using the basic phone input. Please update Joinchat Premium to version 6.8 or later.', 'creame-whatsapp-me' )
		);
	}
}
