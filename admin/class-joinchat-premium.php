<?php
/**
 * The Joinchat Premium upsell functionality of the plugin.
 *
 * @package    Joinchat
 */

defined( 'WPINC' ) || exit;

/**
 * The Joinchat Premium upsell functionality of the plugin.
 *
 * @since      5.0.0
 * @package    Joinchat
 * @subpackage Joinchat/admin
 * @author     Creame <hola@crea.me>
 */
class Joinchat_Premium {

	/**
	 * User meta key used to store dashboard ads state.
	 */
	const DASHBOARD_AD_META = 'joinchat_dashboard_ad';

	/**
	 * Total clicks milestones for the dashboard ad.
	 */
	const CLICK_MILESTONES = array( 100, 250, 500, 1000, 2000, 3000, 5000, 10000, 25000, 50000, 100000 );

	/**
	 * Days since the first tracked click to show the reminder ad.
	 */
	const REMINDER_MIN_DAYS = 14;

	/**
	 * Add link to options page on plugins page
	 *
	 * @since    5.0.0
	 * @access   public
	 * @param    array $links       current plugin links.
	 * @return   array
	 */
	public function action_link( $links ) {

		$links['premium'] = sprintf(
			'<a href="%1$s" target="_blank" style="font-weight:bold;color:#f9603a;">%2$s</a>',
			esc_url( Joinchat_Util::link( 'premium', 'action' ) ),
			esc_html__( 'Premium', 'creame-whatsapp-me' )
		);

		return $links;
	}

	/**
	 * Add Premium admin tab
	 *
	 * @since    5.0.0
	 * @param    array $tabs       current admin tabs.
	 * @return   array
	 */
	public function admin_tab( $tabs ) {

		$tabs['premium'] = esc_html__( 'Go Premium', 'creame-whatsapp-me' );

		return $tabs;
	}

	/**
	 * Premium sections and fields for 'joinchat_tab_premium'
	 *
	 * @since    5.0.0
	 * @param    array $sections       current tab sections and fields.
	 * @return   array
	 */
	public function tab_sections( $sections ) {

		return array( 'info' => array() );
	}

	/**
	 * Premium sections HTML output
	 *
	 * @since    5.0.0
	 * @param    string $output       current section output.
	 * @param    string $section_id   current section id.
	 * @return   string
	 */
	public function section_ouput( $output, $section_id ) {

		if ( 'joinchat_tab_premium__info' === $section_id ) {
			ob_start();
			include __DIR__ . '/partials/premium.php';
			$output = ob_get_clean();

			return $output;
		}

		if ( 'joinchat_tab_visibility__global' === $section_id ) {
			$ad = sprintf(
				'<a class="joinchat-ad" href="#go-premium" aria-hidden="true">%s <span>Premium</span></a>',
				esc_html__( 'Add visibility by country', 'creame-whatsapp-me' )
			);

			return str_replace( '</a>', '</a> ' . $ad, $output );
		}

		return $output;
	}

	/**
	 * Show header coupon
	 *
	 * @since  5.0.12
	 * @return void
	 */
	public function header_coupon() {

		printf(
			'<a class="joinchat-coupon joinchat-coupon--ai" href="%s" target="_blank" aria-hidden="true">%s</a>',
			esc_url( Joinchat_Util::link( 'wp-try-ai', 'coupon' ) ),
			esc_html__( 'AI AGENT. Try it free for 15 days', 'creame-whatsapp-me' )
		);

		printf(
			'<a class="joinchat-coupon" href="%s" target="_blank" aria-hidden="true">%s</a>',
			esc_url( Joinchat_Util::link( 'wp-coupon', 'coupon' ) ),
			esc_html__( 'Unlock Premium. NOW ON SALE', 'creame-whatsapp-me' )
		);
	}

	/**
	 * Add premium ads to specific fields.
	 *
	 * @since  6.4.0
	 * @param  string $output    current field output.
	 * @param  string $field_id  current field id.
	 * @param  array  $settings  current field settings.
	 * @return string
	 */
	public function field_ads( $output, $field_id, $settings ) {

		if ( 'telephone' === $field_id ) {
			$ad = sprintf(
				'<a class="joinchat-ad" href="#go-premium" aria-hidden="true">%s <span>Premium</span></a>',
				esc_html__( 'Add more phones', 'creame-whatsapp-me' )
			);

			return str_replace( '<p class="description"', $ad . '<p class="description"', $output );
		}

		if ( 'button_ico' === $field_id ) {
			$ad = sprintf(
				'<a class="joinchat-ad" href="#go-premium" aria-hidden="true">%s <span>Premium</span></a>',
				esc_html__( 'Add more channels', 'creame-whatsapp-me' )
			);

			return str_replace( '<p class="description"', $ad . '<p class="description"', $output );
		}

		if ( 'message_text' === $field_id ) {
			$ad = sprintf(
				'<a class="joinchat-ad" href="#go-premium" aria-hidden="true">%s <span>Premium</span></a>',
				esc_html__( 'Automates support', 'creame-whatsapp-me' )
			);

			return str_replace( '<p class="description"', $ad . '<p class="description"', $output );
		}

		if ( 'gads' === $field_id ) {
			$ad = sprintf(
				'<a class="joinchat-ad" href="#go-premium" aria-hidden="true">%s <span>Premium</span></a>',
				esc_html__( 'Advanced tracking on GA4/GTM', 'creame-whatsapp-me' )
			);

			return str_replace( '</p>', ' ' . $ad . '</p>', $output );
		}

		return $output;
	}

	/**
	 * Show dashboard widget ad (after chart)
	 *
	 * @since  6.4.5
	 * @param  array $stats  click stats.
	 * @return void
	 */
	public function dashboard_ad( $stats ) {

		$ad = $this->get_dashboard_ad( $stats );

		if ( $ad ) {
			$this->render_dashboard_ad( $ad );
		}
	}

	/**
	 * Ajax dismiss dashboard ad
	 *
	 * @since  6.4.5
	 * @return void
	 */
	public function ajax_dashboard_ad_dismiss() {

		check_ajax_referer( 'joinchat_dashboard_ad', 'nonce' );

		$type  = isset( $_POST['ad'] ) ? sanitize_key( wp_unslash( $_POST['ad'] ) ) : '';
		$state = $this->get_dashboard_ad_state();

		if ( 'milestone' === $type ) {
			$state['milestone'] = isset( $_POST['value'] ) ? absint( $_POST['value'] ) : 0;
		} elseif ( 'reminder' === $type ) {
			$state['reminder'] = time() + MONTH_IN_SECONDS;
		} else {
			wp_send_json_error();
		}

		$state['dismissed'] = time();

		update_user_meta( get_current_user_id(), self::DASHBOARD_AD_META, $state );

		wp_send_json_success();
	}

	/**
	 * Get the dashboard ad to show (only one at a time)
	 *
	 * Milestone ad: when total clicks reach a new milestone not dismissed yet.
	 * Reminder ad: some days after the first tracked click, one week after
	 * the last dismiss and snoozed for a month when dismissed.
	 *
	 * @since  6.4.5
	 * @param  array $stats  click stats.
	 * @return array|false
	 */
	private function get_dashboard_ad( $stats ) {

		if ( defined( 'JOINCHAT_PREMIUM_VERSION' ) || ! current_user_can( 'manage_options' ) ) {
			return false;
		}

		$state = $this->get_dashboard_ad_state();
		$total = isset( $stats['total'] ) ? (int) $stats['total'] : 0;

		$milestone = 0;
		foreach ( self::CLICK_MILESTONES as $value ) {
			if ( $total >= $value ) {
				$milestone = $value;
			}
		}

		if ( $milestone > $state['milestone'] ) {
			return array(
				'type'  => 'milestone',
				'value' => $milestone,
			);
		}

		if ( time() < $state['reminder'] || time() < $state['dismissed'] + WEEK_IN_SECONDS ) {
			return false;
		}

		// Only with clicks in the last 30 days.
		$recent = isset( $stats['rows'] ) ? array_sum( array_column( (array) $stats['rows'], 'clicks' ) ) : 0;

		if ( ! $recent ) {
			return false;
		}

		$clicks = get_option( 'joinchat_tracking_clicks', array() );
		$first  = is_array( $clicks ) && ! empty( $clicks ) ? (string) min( array_keys( $clicks ) ) : '';

		if ( ! preg_match( '/^\d{8}$/', $first ) ) {
			return false;
		}

		$days = ( strtotime( current_time( 'Y-m-d' ) ) - strtotime( $first ) ) / DAY_IN_SECONDS;

		return $days >= self::REMINDER_MIN_DAYS ? array( 'type' => 'reminder' ) : false;
	}

	/**
	 * Get current user dashboard ads state
	 *
	 * @since  6.4.5
	 * @return array
	 */
	private function get_dashboard_ad_state() {

		$state = get_user_meta( get_current_user_id(), self::DASHBOARD_AD_META, true );

		return array_map(
			'intval',
			array_merge(
				array(
					'milestone' => 0,  // Last dismissed milestone.
					'reminder'  => 0,  // Reminder ad snoozed until (timestamp).
					'dismissed' => 0,  // Last dismiss (timestamp).
				),
				is_array( $state ) ? $state : array()
			)
		);
	}

	/**
	 * Render dashboard ad
	 *
	 * @since  6.4.5
	 * @param  array $ad  ad data.
	 * @return void
	 */
	private function render_dashboard_ad( $ad ) {

		$is_milestone = 'milestone' === $ad['type'];
		$link         = Joinchat_Util::link( 'premium', 'dashboard-' . $ad['type'] );
		$dismiss      = array(
			'action' => 'joinchat_dashboard_ad_dismiss',
			'nonce'  => wp_create_nonce( 'joinchat_dashboard_ad' ),
			'ad'     => $ad['type'],
			'value'  => $is_milestone ? $ad['value'] : 0,
		);

		?>
		<style>
			.joinchat-dash-ad { --c:#f9603a; --c-text:#c62c06; --c-hover:#a32405; margin:12px 0 0; padding:16px; border:1px solid #fdc3b5; border-radius:4px; background:#fff3f0; color:#3c434a; }
			.joinchat-dash-ad__title { display:flex; align-items:center; gap:10px; margin:0 0 10px; color:#1d2327; font-size:14px; font-weight:600 !important; line-height:1.4; }
			.joinchat-dash-ad p { margin:0 0 14px; }
			.joinchat-dash-ad__actions { display:flex; flex-wrap:wrap; align-items:center; gap:8px 20px; }
			.joinchat-dash-ad__cta { display:inline-block; padding:8px 16px; border-radius:3px; background:var(--c-text); color:#fff !important; font-weight:600; text-decoration:none; }
			.joinchat-dash-ad__cta:hover, .joinchat-dash-ad__cta:focus { background:var(--c-hover); }
			.joinchat-dash-ad__dismiss { padding:0; border:0; background:none; color:#3c434a; text-decoration:underline; cursor:pointer; }
			.joinchat-dash-ad--reminder { display:flex; align-items:flex-start; gap:8px; padding:8px 10px; }
			.joinchat-dash-ad--reminder > svg { flex:none; margin-top:3px; color:var(--c); }
			.joinchat-dash-ad--reminder p { flex:1; margin:0; }
			.joinchat-dash-ad--reminder a { color:var(--c-text); font-weight:600; }
			.joinchat-dash-ad--reminder a:hover, .joinchat-dash-ad--reminder a:focus { color:var(--c-hover); }
			.joinchat-dash-ad--reminder .joinchat-dash-ad__dismiss { flex:none; width:20px; height:20px; margin:-1px -4px 0 0; color:#8c8f94; font-size:18px; line-height:20px; text-decoration:none; }
			.joinchat-dash-ad--reminder .joinchat-dash-ad__dismiss:hover { color:#1d2327; }
		</style>
		<div class="joinchat-dash-ad joinchat-dash-ad--<?php echo esc_attr( $ad['type'] ); ?>" id="joinchat-dash-ad">
		<?php if ( $is_milestone ) : ?>
			<h3 class="joinchat-dash-ad__title">
				<?php
				/* translators: %s: number of clicks. */
				echo esc_html( sprintf( __( 'You have passed %s clicks on WhatsApp', 'creame-whatsapp-me' ), number_format_i18n( $ad['value'] ) ) );
				?>
			</h3>
			<p>
				<?php
				printf(
					/* translators: %s: Joinchat Premium. */
					esc_html__( 'How many came at night or on a weekend, when nobody could answer? With %s, a Chat Funnel attends, qualifies and saves every contact while you are away.', 'creame-whatsapp-me' ),
					'<strong>Joinchat Premium</strong>'
				);
				?>
			</p>
			<div class="joinchat-dash-ad__actions">
				<a class="joinchat-dash-ad__cta" href="<?php echo esc_url( $link ); ?>" target="_blank"><?php esc_html_e( 'Stop losing customers', 'creame-whatsapp-me' ); ?></a>
				<button type="button" class="joinchat-dash-ad__dismiss"><?php esc_html_e( 'Not now', 'creame-whatsapp-me' ); ?></button>
			</div>
		<?php else : ?>
			<p>
				<?php esc_html_e( 'Who answers your WhatsApp when you are closed?', 'creame-whatsapp-me' ); ?>
				<a href="<?php echo esc_url( $link ); ?>" target="_blank"><?php esc_html_e( 'Discover Premium', 'creame-whatsapp-me' ); ?>&nbsp;&rarr;</a>
			</p>
			<button type="button" class="joinchat-dash-ad__dismiss" aria-label="<?php esc_attr_e( 'Not now', 'creame-whatsapp-me' ); ?>">&times;</button>
		<?php endif; ?>
		</div>
		<script>
			jQuery( '#joinchat-dash-ad' ).on( 'click', '.joinchat-dash-ad__dismiss', function () {
				jQuery.post( ajaxurl, <?php echo wp_json_encode( $dismiss ); ?> );
				jQuery( '#joinchat-dash-ad' ).slideUp( 200 );
			} );
		</script>
		<?php
	}
}
