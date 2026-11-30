<?php
/**
 * @var array $rows
 */
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.Security.NonceVerification.Recommended
$msg = isset( $_GET['afd_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['afd_msg'] ) ) : '';
$err = isset( $_GET['afd_err'] ) ? sanitize_text_field( wp_unslash( $_GET['afd_err'] ) ) : '';
// phpcs:enable
?>
<div class="wrap afd">
	<h1>✈️ Airfare Alerts</h1>
	<?php if ( $msg ) : ?><div class="notice notice-success"><p><?php echo esc_html( $msg ); ?></p></div><?php endif; ?>
	<?php if ( $err ) : ?><div class="notice notice-error"><p><?php echo esc_html( $err ); ?></p></div><?php endif; ?>

	<table class="widefat striped">
		<thead><tr><th>Customer</th><th>Route</th><th>Departure</th><th>Flights</th><th>Paid</th><th>Latest price</th><th>Net saving</th><th>Alerts</th><th></th></tr></thead>
		<tbody>
		<?php if ( ! $rows ) : ?>
			<tr><td colspan="9">No tickets yet. Add one below.</td></tr>
		<?php endif; ?>
		<?php foreach ( $rows as $r ) : ?>
			<?php
			$last = null === $r['last_price'] ? null : (float) $r['last_price'];
			$eval = \AFD\Logic::evaluate( (float) $r['paid'], $last, (float) $r['change_fee'] );
			$past = $r['departure'] < current_time( 'Y-m-d' );
			?>
			<tr class="<?php echo $past ? 'afd-past' : ''; ?>">
				<td><?php echo esc_html( $r['customer'] ); ?></td>
				<td><strong><?php echo esc_html( $r['origin'] . ' → ' . $r['destination'] ); ?></strong></td>
				<td><?php echo esc_html( $r['departure'] ); ?></td>
				<td><code><?php echo esc_html( str_replace( ',', ' / ', $r['flights'] ) ); ?></code></td>
				<td><?php echo esc_html( number_format( (float) $r['paid'] ) . ' ' . $r['currency'] ); ?></td>
				<td><?php echo null === $last ? '–' : esc_html( number_format( $last ) . ' ' . $r['currency'] ); ?></td>
				<td class="<?php echo $eval['net_saving'] > 0 ? 'afd-good' : ''; ?>"><?php echo null === $last ? '–' : esc_html( number_format( $eval['net_saving'] ) ); ?></td>
				<td><?php echo esc_html( $r['alerts'] ); ?></td>
				<td class="afd-actions">
					<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=afd&ticket=' . $r['id'] ) ); ?>">History</a>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'afd_delete' ); ?>
						<input type="hidden" name="action" value="afd_delete">
						<input type="hidden" name="id" value="<?php echo esc_attr( $r['id'] ); ?>">
						<button class="button-link-delete">Remove</button>
					</form>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>

	<h2>Track a new ticket</h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="afd-form">
		<?php wp_nonce_field( 'afd_add' ); ?>
		<input type="hidden" name="action" value="afd_add">
		<input type="text" name="customer" placeholder="Customer name" required>
		<input type="text" name="telegram_chat" placeholder="Telegram chat ID (optional)">
		<input type="text" name="origin" placeholder="From (DAC)" maxlength="3" required>
		<input type="text" name="destination" placeholder="To (YYZ)" maxlength="3" required>
		<input type="date" name="departure" required>
		<input type="text" name="flights" placeholder="Flights EK585,EK241" required>
		<select name="cabin"><option>ECONOMY</option><option>PREMIUM_ECONOMY</option><option>BUSINESS</option><option>FIRST</option></select>
		<input type="number" name="paid" step="1" min="0" placeholder="Paid" required>
		<input type="text" name="currency" value="USD" maxlength="3">
		<input type="number" name="change_fee" step="1" min="0" placeholder="Change fee">
		<button class="button button-primary">Add ticket</button>
	</form>
</div>
