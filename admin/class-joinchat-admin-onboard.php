<?php
/**
 * Onboard page of the plugin.
 *
 * @package    Joinchat
 */

defined( 'WPINC' ) || exit;

/**
 * Onboard page of the plugin.
 *
 * @since      5.0.0
 * @package    Joinchat
 * @subpackage Joinchat/admin
 * @author     Creame <hola@crea.me>
 */
class Joinchat_Admin_Onboard {

	/**
	 * ChatFunnel demo request endpoint.
	 *
	 * @since    6.4.5
	 */
	const CHATFUNNEL_ENDPOINT = 'https://eu5-api.connectif.cloud:443/integration-type/system/scrippet-notification/03362af2-f194-457a-a5c7-5b7d94f29cb6?eventId=64903bd547fb425e8608f3b3';

	/**
	 * Add onboard submenu in the WordPress admin
	 *
	 * @since    5.0.0
	 * @access   public
	 * @return   void
	 */
	public function add_menu() {

		$title = esc_html__( 'Welcome to Joinchat', 'creame-whatsapp-me' );

		if ( Joinchat_Util::options_submenu() ) {
			$page_hook = add_options_page( $title, $title, Joinchat_Util::capability(), 'joinchat-onboard', array( $this, 'options_page' ) );
		} else {
			$page_hook = add_submenu_page( JOINCHAT_SLUG, $title, $title, Joinchat_Util::capability(), 'joinchat-onboard', array( $this, 'options_page' ) );
		}

		add_action( "load-{$page_hook}", function() { do_action( 'load_joinchat_onboard_page' ); } ); // phpcs:ignore
	}

	/**
	 * Remove onboard submenu in the WordPress admin
	 *
	 * We need register the page but don't want it on wp-admin menu.
	 *
	 * @since    5.0.0
	 * @access   public
	 * @return   void
	 */
	public function remove_menu() {

		global $submenu;

		if ( Joinchat_Util::options_submenu() ) {
			remove_submenu_page( 'options-general.php', 'joinchat-onboard' );
		} else {
			remove_submenu_page( JOINCHAT_SLUG, 'joinchat-onboard' );

			if ( isset( $submenu[ JOINCHAT_SLUG ] ) && 1 === count( $submenu[ JOINCHAT_SLUG ] ) ) {
				remove_submenu_page( JOINCHAT_SLUG, JOINCHAT_SLUG );
			}
		}
	}

	/**
	 * Add settings page hooks
	 *
	 * @since    5.0.0
	 * @return void
	 */
	public function page_hooks() {

		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		add_filter( 'admin_title', array( $this, 'admin_title' ) );
		add_filter( 'submenu_file', array( $this, 'submenu_file' ) );
	}


	/**
	 * Generate the options page in the WordPress admin
	 *
	 * @since    5.0.0
	 * @access   public
	 * @return   void
	 */
	public function options_page() {

		?>
			<div class="wrap">
				<div class="wp-header-end"></div>

				<div>
					<?php esc_html_e( 'Exit the wizard and', 'creame-whatsapp-me' ); ?>
					<a href="<?php echo esc_url( add_query_arg( 'onboard', 'no', Joinchat_Util::admin_url() ) ); ?>"><?php esc_html_e( 'go to Joinchat Settings', 'creame-whatsapp-me' ); ?></a>
				</div>

				<div id="joinchat_onboard">
					<div class="joinchat__dialog"></div>
				</div>
				<svg style="width:0;height:0;position:absolute"><defs><clipPath id="joinchat__peak_l"><path d="M17 25V0C17 12.877 6.082 14.9 1.031 15.91c-1.559.31-1.179 2.272.004 2.272C9.609 18.182 17 18.088 17 25z"/></clipPath><clipPath id="joinchat__peak_r"><path d="M0 25.68V0c0 13.23 10.92 15.3 15.97 16.34 1.56.32 1.18 2.34 0 2.34-8.58 0-15.97-.1-15.97 7Z"/></clipPath></defs></svg>

			</div>
		<?php
	}

	/**
	 * Update admin title
	 *
	 * @since    5.0.0
	 * @param    string $admin_title  current admin title.
	 * @return   string
	 */
	public static function admin_title( $admin_title ) {

		return sprintf( '%s &lsaquo; %s', esc_html__( 'Welcome to Joinchat', 'creame-whatsapp-me' ), esc_html( get_bloginfo( 'name' ) ) );
	}

	/**
	 * Set Joinchat submenu selected on onboard
	 *
	 * @since    5.0.0
	 * @param    string $submenu_file Submenu item.
	 * @return   string
	 */
	public function submenu_file( $submenu_file ) {

		return JOINCHAT_SLUG;
	}

	/**
	 * Enqueue styles & scripts for onboard page
	 *
	 * @since    5.0.0
	 * @access   public
	 * @return   void
	 */
	public function enqueue_assets() {

		$handle   = 'joinchat-onboard';
		$min      = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
		$js_deps  = array( 'jquery' );
		$css_deps = array();

		// Enqueue IntlTelInput assets.
		if ( jc_common()->get_iti_version() ) {
			$js_deps[]  = 'joinchat-iti';
			$css_deps[] = 'joinchat-iti';
		}

		// Enqueue styles.
		wp_enqueue_style( $handle, plugins_url( "css/joinchat-onboard{$min}.css", __FILE__ ), $css_deps, JOINCHAT_VERSION, 'all' );

		$user = wp_get_current_user();

		$config = array(
			'settings_url' => add_query_arg( 'onboard', 'no', Joinchat_Util::admin_url() ),
			'img_base'     => plugins_url( 'img/', __FILE__ ),
			'home_url'     => home_url( '/' ),
			'user_email'   => '',
			'nonce'        => wp_create_nonce( 'joinchat_onboard' ),
		);

		$cta_img   = plugin_dir_url( JOINCHAT_FILE ) . 'public/img/joinchat-ok.webm';
		$cta_value = __( "Hello 👋, welcome to *{SITE}*\n===\nCan we help you?", 'creame-whatsapp-me' ) . "\n===\n{IMG " . $cta_img . ' 180}';

		$l10n = array(
			'step_hi'          => sprintf(
				wp_kses( /* translators: %s: User display name. */
					_x( "Hey, <em>%s</em>. Let's set up <strong>Joinchat</strong> in less than 2 minutes.", 'onboard', 'creame-whatsapp-me' ),
					array(
						'em'     => array(),
						'strong' => array(),
					)
				),
				esc_html( $user->display_name )
			),
			'step_hi_next'     => _x( "👌 OK, let's start.", 'onboard', 'creame-whatsapp-me' ),
			'step_phone'       => _x( 'Please tell me your WhatsApp number', 'onboard', 'creame-whatsapp-me' ),
			'step_phone_next'  => _x( "Done, let's continue", 'onboard', 'creame-whatsapp-me' ),
			'step_msg'         => _x( 'Add the text for the first message that users will send you via WhatsApp.', 'onboard', 'creame-whatsapp-me' ),
			'step_msg_field'   => __( 'Message', 'creame-whatsapp-me' ),
			'step_msg_value'   => esc_textarea( __( "Hi *{SITE}*! I need more info about {TITLE} {URL}\n\n_Sent with Joinchat_", 'creame-whatsapp-me' ) ),
			'step_msg_yes'     => _x( 'Continue with this text', 'onboard', 'creame-whatsapp-me' ),
			'step_msg_no'      => _x( "I don't want a message", 'onboard', 'creame-whatsapp-me' ),
			'step_cta'         => _x( 'Define a Call to Action message to prompt users to interact.', 'onboard', 'creame-whatsapp-me' ),
			'step_cta_field'   => __( 'Call to Action', 'creame-whatsapp-me' ),
			'step_cta_value'   => esc_textarea( $cta_value ),
			'step_cta_yes'     => _x( 'Continue with this text', 'onboard', 'creame-whatsapp-me' ),
			'step_cta_no'      => _x( "I don't want a CTA", 'onboard', 'creame-whatsapp-me' ),
			'step_cf_intro'    => _x( 'One more thing before we finish 🎁', 'onboard', 'creame-whatsapp-me' ),
			'step_cf_pitch'    => wp_kses( _x( "We'll build a <strong>custom ChatFunnel for your website</strong>: an assistant that qualifies your visitors and serves them 24/7, even when you're away.", 'onboard', 'creame-whatsapp-me' ), array( 'strong' => array() ) ),
			'step_cf_caption'  => wp_kses( _x( 'This is how <strong>Ducati</strong> serves its customers with Joinchat.', 'onboard', 'creame-whatsapp-me' ), array( 'strong' => array() ) ),
			'step_cf_form'     => _x( 'Where should we send you the demo?', 'onboard', 'creame-whatsapp-me' ),
			'step_cf_web'      => _x( 'Your website', 'onboard', 'creame-whatsapp-me' ),
			'step_cf_web_help' => _x( "It's the website where you installed Joinchat. If the demo is for another one, change it.", 'onboard', 'creame-whatsapp-me' ),
			'step_cf_phone'    => _x( 'Your WhatsApp', 'onboard', 'creame-whatsapp-me' ),
			'step_cf_email'    => _x( 'Your email', 'onboard', 'creame-whatsapp-me' ),
			'step_cf_email_ph' => _x( 'you@email.com', 'onboard', 'creame-whatsapp-me' ),
			'step_cf_terms'    => sprintf( /* translators: %s: Terms of Use link. */
				wp_kses( _x( 'I accept the <a href="%s" target="_blank">terms of use and privacy policy</a>', 'onboard', 'creame-whatsapp-me' ), Joinchat_Admin::KSES_LINK ),
				esc_url( Joinchat_Util::link( 'terms', 'onboard' ) )
			),
			'step_cf_value'    => '⏱️ ' . wp_kses( _x( 'Valued at €90. <strong>Free if you activate Joinchat Premium within 3 days of receiving your demo.</strong>', 'onboard', 'creame-whatsapp-me' ), array( 'strong' => array() ) ),
			'step_cf_yes'      => _x( '🎁 I want my ChatFunnel', 'onboard', 'creame-whatsapp-me' ),
			'step_cf_no'       => _x( 'Not now, thanks', 'onboard', 'creame-whatsapp-me' ),
			/* translators: %s: website domain. */
			'step_cf_done'     => wp_kses( _x( "Done! 🙌 We're already preparing your ChatFunnel for <strong>%s</strong>.", 'onboard', 'creame-whatsapp-me' ), array( 'strong' => array() ) ),
			'step_cf_when'     => wp_kses( _x( "Within 24 hours you'll receive the demo on WhatsApp so you can try it. From then on you'll have <strong>3 days</strong> to activate it for free with Joinchat Premium.", 'onboard', 'creame-whatsapp-me' ), array( 'strong' => array() ) ),
			'step_cf_later'    => _x( 'Changed your mind? You can request your ChatFunnel from Settings.', 'onboard', 'creame-whatsapp-me' ),
			'step_success'     => _x( '🥳 Great, <strong>Joinchat</strong> is up and running.', 'onboard', 'creame-whatsapp-me' ),
			'step_fail'        => _x( '😖 Sorry, something went wrong.', 'onboard', 'creame-whatsapp-me' ),
			'step_settings'    => ucfirst( __( 'go to Joinchat Settings', 'creame-whatsapp-me' ) ),
			'step_view'        => _x( 'See my button on the website', 'onboard', 'creame-whatsapp-me' ),
		);

		// Enqueue scripts.
		wp_enqueue_script( $handle, plugins_url( "js/joinchat-onboard{$min}.js", __FILE__ ), $js_deps, JOINCHAT_VERSION, true );
		wp_add_inline_script( $handle, 'var joinchat_settings = ' . wp_json_encode( $config ) . ';', 'before' );
		wp_localize_script( $handle, 'joinchat_l10n', $l10n );
	}

	/**
	 * Save onboard settings
	 *
	 * @since    5.0.0
	 * @access   public
	 * @return   void
	 */
	public function save() {

		check_ajax_referer( 'joinchat_onboard', 'nonce', true );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$data = isset( $_POST['data'] ) ? Joinchat_Util::clean_input( (array) $_POST['data'] ) : array();

		// ChatFunnel demo request (not a setting).
		$chatfunnel = isset( $data['chatfunnel'] ) && is_array( $data['chatfunnel'] ) ? $data['chatfunnel'] : array();
		unset( $data['chatfunnel'] );

		// Save settings.
		$settings = array_merge( jc_common()->settings, $data );
		$updated  = update_option( JOINCHAT_SLUG, $settings, true );

		$requested = true;

		if ( ! empty( $chatfunnel ) && self::CHATFUNNEL_ENDPOINT ) {
			$body = array(
				'web'   => esc_url_raw( $chatfunnel['web'] ?? '' ),
				'phone' => Joinchat_Util::clean_whatsapp( $chatfunnel['phone'] ?? '' ),
				'email' => sanitize_email( $chatfunnel['email'] ?? '' ),
				'site'  => get_site_url(),
				'lang'  => get_bloginfo( 'language' ),
			);

			$response = wp_remote_post(
				self::CHATFUNNEL_ENDPOINT,
				array(
					'headers' => array( 'Content-Type' => 'application/json' ),
					'body'    => wp_json_encode( $body ),
					'timeout' => 10,
				)
			);

			$requested = ! is_wp_error( $response ) && wp_remote_retrieve_response_code( $response ) < 400;
		}

		if ( ! $updated || ! $requested ) {
			wp_send_json_error();
		} else {
			wp_send_json_success();
		}
	}
}
