<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce -> GSTSnap admin page:
 * Store GST settings page.
 */
class GSTSnap_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_post_gstsnap_save_settings', array( __CLASS__, 'handle_save_settings' ) );
	}

	public static function register_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'GSTSnap — India GST', 'gstsnap-india-gst' ),
			__( 'GSTSnap (India GST)', 'gstsnap-india-gst' ),
			'manage_woocommerce',
			'gstsnap-india-gst',
			array( __CLASS__, 'render_page' )
		);
	}

	public static function handle_save_settings() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'gstsnap-india-gst' ), 403 );
		}
		check_admin_referer( 'gstsnap_save_settings_nonce' );

		$gstin = isset( $_POST['store_gstin'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['store_gstin'] ) ) ) : '';
		$msg   = 'saved';
		if ( '' !== $gstin && ! GSTSnap_GST::is_valid_gstin( $gstin ) ) {
			$msg = 'bad_gstin';
		}

		$new_settings = array(
			'legal_name'     => isset( $_POST['legal_name'] ) ? sanitize_text_field( wp_unslash( $_POST['legal_name'] ) ) : get_bloginfo( 'name' ),
			'store_gstin'    => $gstin,
			'store_state'    => isset( $_POST['store_state'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['store_state'] ) ) ) : 'MH',
			'default_hsn'    => isset( $_POST['default_hsn'] ) ? preg_replace( '/[^0-9A-Za-z]/', '', sanitize_text_field( wp_unslash( $_POST['default_hsn'] ) ) ) : '9983',
			'invoice_prefix' => isset( $_POST['invoice_prefix'] ) ? sanitize_text_field( wp_unslash( $_POST['invoice_prefix'] ) ) : 'INV-',
			'signatory'      => isset( $_POST['signatory'] ) ? sanitize_text_field( wp_unslash( $_POST['signatory'] ) ) : 'Authorized Signatory',
		);
		update_option( 'gstsnap_settings', $new_settings );

		wp_safe_redirect( admin_url( 'admin.php?page=gstsnap-india-gst&gstsnap_msg=' . rawurlencode( $msg ) ) );
		exit;
	}

	public static function render_page() {
		$settings = GSTSnap_GST::get_settings();
		$states   = GSTSnap_GST::states_map();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$msg      = isset( $_GET['gstsnap_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['gstsnap_msg'] ) ) : '';
		?>
		<div class="wrap">
			<h1>GSTSnap — India GST Invoices</h1>

			<?php if ( 'saved' === $msg ) : ?>
				<div class="notice notice-success"><p>GSTSnap store settings saved.</p></div>
			<?php elseif ( 'bad_gstin' === $msg ) : ?>
				<div class="notice notice-warning"><p>Settings saved, but your Store GSTIN failed official Mod-36 checksum validation — please double-check all 15 characters.</p></div>
			<?php endif; ?>

			<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:20px;margin-top:16px;">
				<div class="card" style="max-width:none;margin:0;padding:18px;">
					<h2 style="margin-top:0;">1. Store GST Profile</h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="gstsnap_save_settings" />
						<?php wp_nonce_field( 'gstsnap_save_settings_nonce' ); ?>
						<table class="form-table">
							<tr>
								<th><label for="legal_name">Legal Business Name</label></th>
								<td><input id="legal_name" name="legal_name" type="text" class="regular-text" value="<?php echo esc_attr( $settings['legal_name'] ); ?>" required /></td>
							</tr>
							<tr>
								<th><label for="store_gstin">Store GSTIN (15 chars)</label></th>
								<td><input id="store_gstin" name="store_gstin" type="text" class="regular-text" maxlength="15" placeholder="27AAPFU0939F1ZV" value="<?php echo esc_attr( $settings['store_gstin'] ); ?>" /></td>
							</tr>
							<tr>
								<th><label for="store_state">Registered State / UT</label></th>
								<td>
									<select id="store_state" name="store_state">
										<?php foreach ( $states as $wc_code => $st ) : ?>
											<option value="<?php echo esc_attr( $wc_code ); ?>" <?php selected( $settings['store_state'], $wc_code ); ?>>
												<?php echo esc_html( $st['code'] . ' — ' . $st['name'] . ' (' . $wc_code . ')' ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</td>
							</tr>
							<tr>
								<th><label for="default_hsn">Default HSN / SAC Code</label></th>
								<td><input id="default_hsn" name="default_hsn" type="text" value="<?php echo esc_attr( $settings['default_hsn'] ); ?>" /></td>
							</tr>
							<tr>
								<th><label for="invoice_prefix">Invoice Prefix</label></th>
								<td><input id="invoice_prefix" name="invoice_prefix" type="text" value="<?php echo esc_attr( $settings['invoice_prefix'] ); ?>" /></td>
							</tr>
							<tr>
								<th><label for="signatory">Authorized Signatory</label></th>
								<td><input id="signatory" name="signatory" type="text" value="<?php echo esc_attr( $settings['signatory'] ); ?>" /></td>
							</tr>
						</table>
						<?php submit_button( 'Save GST Settings' ); ?>
					</form>
				</div>

				<div style="display:flex;flex-direction:column;gap:20px;">
					<?php
					/**
					 * Lets separately installed add-ons render extra admin cards.
					 */
					do_action( 'gstsnap_admin_cards' );
					?>
					<?php if ( ! has_action( 'gstsnap_admin_cards' ) ) : ?>
						<div class="card" style="max-width:none;margin:0;padding:18px;">
							<h2 style="margin-top:0;">Need GSTR-1 CSV files?</h2>
							<p>Monthly GSTR-1 B2B, B2CS and HSN summary CSV exports are provided by a separate add-on plugin, GSTSnap Pro. Everything in this plugin works fully without it.</p>
							<p><a href="<?php echo esc_url( 'https://swarajt2.github.io/gstsnap/' ); ?>" target="_blank" rel="noopener noreferrer">Learn more</a></p>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}
}
