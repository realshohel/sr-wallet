<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="srw-wallet-page">
	<div class="srw-wallet-balance-card">
		<div class="srw-wallet-balance-label"><?php echo esc_html__( 'Wallet Balance', 'sr-wallet' ); ?></div>
		<div class="srw-wallet-balance-amount"><?php echo wp_kses_post( wc_price( $balance ) ); ?></div>
		<div class="srw-wallet-note"><?php echo esc_html__( 'Wallet funds can only be added or deducted by the site administrator.', 'sr-wallet' ); ?></div>
	</div>

	<div class="srw-wallet-transactions-card">
		<div class="srw-wallet-card-heading">
			<h3><?php echo esc_html__( 'Transaction History', 'sr-wallet' ); ?></h3>
		</div>

		<?php if ( ! empty( $transactions ) ) : ?>
			<div class="srw-wallet-table-wrap">
				<table class="srw-wallet-table">
					<thead>
						<tr>
							<th><?php echo esc_html__( 'Date', 'sr-wallet' ); ?></th>
							<th><?php echo esc_html__( 'Details', 'sr-wallet' ); ?></th>
							<th><?php echo esc_html__( 'Amount', 'sr-wallet' ); ?></th>
							<th><?php echo esc_html__( 'Balance', 'sr-wallet' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ( $transactions as $transaction ) : ?>
						<?php
						$is_credit = 'credit' === $transaction['type'];
						$sign      = $is_credit ? '+' : '-';
						$class     = $is_credit ? 'is-credit' : 'is-debit';
						?>
						<tr>
							<td data-label="<?php echo esc_attr__( 'Date', 'sr-wallet' ); ?>"><?php echo esc_html( get_date_from_gmt( $transaction['created_at'], get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ); ?></td>
							<td data-label="<?php echo esc_attr__( 'Details', 'sr-wallet' ); ?>">
								<div class="srw-wallet-reason"><?php echo esc_html( $transaction['reason'] ); ?></div>
								<?php if ( ! empty( $transaction['order_id'] ) ) : ?>
									<div class="srw-wallet-order">Order #<?php echo absint( $transaction['order_id'] ); ?></div>
								<?php endif; ?>
							</td>
							<td data-label="<?php echo esc_attr__( 'Amount', 'sr-wallet' ); ?>" class="<?php echo esc_attr( $class ); ?>">
								<?php echo esc_html( $sign ); ?><?php echo wp_kses_post( wc_price( (float) $transaction['amount'] ) ); ?>
							</td>
							<td data-label="<?php echo esc_attr__( 'Balance', 'sr-wallet' ); ?>">
								<?php echo wp_kses_post( wc_price( (float) $transaction['balance_after'] ) ); ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php else : ?>
			<div class="srw-wallet-empty"><?php echo esc_html__( 'No transactions yet.', 'sr-wallet' ); ?></div>
		<?php endif; ?>
	</div>
</div>
