<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SRW_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_post_srw_adjust_wallet', array( __CLASS__, 'handle_adjustment' ) );
		add_action( 'admin_notices', array( __CLASS__, 'maybe_show_notice' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	public static function add_menu() {
		add_menu_page(
			__( 'SR Wallet', 'sr-wallet' ),
			__( 'SR Wallet', 'sr-wallet' ),
			'manage_woocommerce',
			'srw-wallet',
			array( __CLASS__, 'render_page' ),
			'dashicons-money-alt',
			56
		);
	}

	public static function enqueue_assets( $hook_suffix ) {
		if ( 'toplevel_page_srw-wallet' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'srw-admin',
			SRW_URL . 'assets/css/admin.css',
			array(),
			SRW_VERSION
		);
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'sr-wallet' ) );
		}

		$users = get_users(
			array(
				'fields'  => array( 'ID', 'display_name', 'user_login', 'user_email' ),
				'orderby' => 'display_name',
				'order'   => 'ASC',
				'number'  => 500,
			)
		);

		$recent = SRW_Wallet::get_recent_transactions( 25 );
		?>
		<div class="wrap srw-admin-wrap">
			<h1><?php echo esc_html__( 'SR Wallet', 'sr-wallet' ); ?></h1>
			<p><?php echo esc_html__( 'Manual wallet management only. No customer top-up, automatic refund, bonus, affiliate, or automatic credit is performed by this plugin.', 'sr-wallet' ); ?></p>

			<div class="srw-admin-card srw-admin-card-form">
				<h2 style="margin-top:0;"><?php echo esc_html__( 'Add / Deduct Wallet Balance', 'sr-wallet' ); ?></h2>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="srw_adjust_wallet">
					<?php wp_nonce_field( 'srw_adjust_wallet_action', 'srw_nonce' ); ?>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="srw_user_id"><?php echo esc_html__( 'Customer', 'sr-wallet' ); ?></label></th>
							<td>
								<select name="user_id" id="srw_user_id" class="srw-admin-select" required>
									<option value=""><?php echo esc_html__( 'Select customer', 'sr-wallet' ); ?></option>
									<?php foreach ( $users as $user ) : ?>
										<option value="<?php echo esc_attr( $user->ID ); ?>">
											<?php echo esc_html( $user->display_name . ' — ' . $user->user_login . ' — ' . $user->user_email ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="srw_amount"><?php echo esc_html__( 'Amount', 'sr-wallet' ); ?></label></th>
							<td><input type="number" name="amount" id="srw_amount" step="0.01" min="0.01" required class="srw-admin-amount"></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Action', 'sr-wallet' ); ?></th>
							<td>
								<label><input type="radio" name="type" value="credit" checked> <?php echo esc_html__( 'Add / Credit', 'sr-wallet' ); ?></label>
								&nbsp;&nbsp;
								<label><input type="radio" name="type" value="debit"> <?php echo esc_html__( 'Deduct / Debit', 'sr-wallet' ); ?></label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="srw_reason"><?php echo esc_html__( 'Reason', 'sr-wallet' ); ?></label></th>
							<td><textarea name="reason" id="srw_reason" rows="4" class="srw-admin-textarea" maxlength="255" required></textarea></td>
						</tr>
					</table>

					<?php submit_button( __( 'Save Wallet Adjustment', 'sr-wallet' ) ); ?>
				</form>
			</div>

			<div class="srw-admin-card srw-admin-card-transactions">
				<h2 style="margin-top:0;"><?php echo esc_html__( 'Recent Wallet Transactions', 'sr-wallet' ); ?></h2>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php echo esc_html__( 'Date', 'sr-wallet' ); ?></th>
							<th><?php echo esc_html__( 'Customer', 'sr-wallet' ); ?></th>
							<th><?php echo esc_html__( 'Type', 'sr-wallet' ); ?></th>
							<th><?php echo esc_html__( 'Amount', 'sr-wallet' ); ?></th>
							<th><?php echo esc_html__( 'Balance After', 'sr-wallet' ); ?></th>
							<th><?php echo esc_html__( 'Reason', 'sr-wallet' ); ?></th>
							<th><?php echo esc_html__( 'Order', 'sr-wallet' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php if ( $recent ) : ?>
						<?php foreach ( $recent as $row ) : ?>
							<tr>
								<td><?php echo esc_html( get_date_from_gmt( $row['created_at'], get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ); ?></td>
								<td>
									<strong><?php echo esc_html( $row['display_name'] ? $row['display_name'] : $row['user_login'] ); ?></strong><br>
									<small><?php echo esc_html( $row['user_login'] ); ?></small>
								</td>
								<td><?php echo 'credit' === $row['type'] ? esc_html__( 'Credit', 'sr-wallet' ) : esc_html__( 'Debit', 'sr-wallet' ); ?></td>
								<td><?php echo wp_kses_post( wc_price( (float) $row['amount'] ) ); ?></td>
								<td><?php echo wp_kses_post( wc_price( (float) $row['balance_after'] ) ); ?></td>
								<td><?php echo esc_html( $row['reason'] ); ?></td>
								<td>
									<?php if ( ! empty( $row['order_id'] ) ) : ?>
										<?php $order = wc_get_order( absint( $row['order_id'] ) ); ?>
										<?php if ( $order ) : ?>
											<a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>">#<?php echo absint( $row['order_id'] ); ?></a>
										<?php else : ?>
											#<?php echo absint( $row['order_id'] ); ?>
										<?php endif; ?>
									<?php else : ?>
										—
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php else : ?>
						<tr><td colspan="7"><?php echo esc_html__( 'No wallet transactions found yet.', 'sr-wallet' ); ?></td></tr>
					<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}

	public static function handle_adjustment() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'sr-wallet' ) );
		}

		if ( ! isset( $_POST['srw_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['srw_nonce'] ) ), 'srw_adjust_wallet_action' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'sr-wallet' ) );
		}

		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$amount  = isset( $_POST['amount'] ) ? (float) wc_format_decimal( wp_unslash( $_POST['amount'] ), 4 ) : 0;
		$type    = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
		$reason  = isset( $_POST['reason'] ) ? sanitize_textarea_field( wp_unslash( $_POST['reason'] ) ) : '';

		if ( ! $user_id || $amount <= 0 || ! in_array( $type, array( 'credit', 'debit' ), true ) || '' === $reason ) {
			self::redirect_with_notice( 'error', __( 'Please complete all wallet adjustment fields correctly.', 'sr-wallet' ) );
		}

		$result = SRW_Wallet::adjust_balance( $user_id, $amount, $type, $reason, 0, get_current_user_id() );

		if ( is_wp_error( $result ) ) {
			self::redirect_with_notice( 'error', $result->get_error_message() );
		}

		self::redirect_with_notice( 'success', __( 'Wallet balance updated successfully.', 'sr-wallet' ) );
	}

	private static function redirect_with_notice( $type, $message ) {
		$url = add_query_arg(
			array(
				'page' => 'srw-wallet',
				'srw_notice' => rawurlencode( $message ),
				'srw_notice_type' => sanitize_key( $type ),
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $url );
		exit;
	}

	public static function maybe_show_notice() {
		if ( ! is_admin() || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		if ( empty( $_GET['srw_notice'] ) ) {
			return;
		}

		$message = sanitize_text_field( wp_unslash( $_GET['srw_notice'] ) );
		$type    = ! empty( $_GET['srw_notice_type'] ) ? sanitize_key( wp_unslash( $_GET['srw_notice_type'] ) ) : 'success';
		$class   = 'success' === $type ? 'notice-success' : 'notice-error';

		printf( '<div class="notice %1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $class ), esc_html( rawurldecode( $message ) ) );
	}
}
