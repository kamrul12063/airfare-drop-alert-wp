<?php
/**
 * @var array|null $t
 * @var array      $history
 */
defined( 'ABSPATH' ) || exit;
if ( ! $t ) {
	echo '<div class="wrap"><p>Ticket not found.</p></div>';
	return;
}
$labels = wp_json_encode( wp_list_pluck( $history, 'checked_at' ) );
$prices = wp_json_encode( array_map( 'floatval', wp_list_pluck( $history, 'price' ) ) );
?>
<div class="wrap afd">
	<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=afd' ) ); ?>">← All tickets</a></p>
	<h1><?php echo esc_html( "{$t['origin']} → {$t['destination']} · {$t['departure']}" ); ?></h1>
	<p><?php echo esc_html( $t['customer'] . ' · ' . str_replace( ',', ' / ', $t['flights'] ) . ' · ' . $t['cabin'] . ' · paid ' . number_format( (float) $t['paid'] ) . ' ' . $t['currency'] . ' · change fee ' . number_format( (float) $t['change_fee'] ) ); ?></p>
	<div class="afd-card"><canvas id="afd-chart" height="90"></canvas></div>
	<table class="widefat striped">
		<thead><tr><th>Checked</th><th>Price</th><th>Alert</th><th>Message</th></tr></thead>
		<tbody>
		<?php foreach ( array_reverse( $history ) as $h ) : ?>
			<tr>
				<td><?php echo esc_html( $h['checked_at'] ); ?></td>
				<td><?php echo null === $h['price'] ? 'not found' : esc_html( number_format( (float) $h['price'] ) ); ?></td>
				<td><?php echo $h['alerted'] ? '🔔' : ''; ?></td>
				<td><pre class="afd-msg"><?php echo esc_html( (string) $h['message'] ); ?></pre></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
	const paid = <?php echo (float) $t['paid']; ?>;
	const labels = <?php echo $labels; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
	new Chart(document.getElementById('afd-chart'), {
		type: 'line',
		data: { labels, datasets: [
			{ label: 'Price', data: <?php echo $prices; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>, borderColor: '#1f4e78', tension: .2 },
			{ label: 'Paid', data: labels.map(() => paid), borderColor: '#d63638', borderDash: [6, 4], pointRadius: 0 }] },
		options: { animation: false }
	});
});
</script>
