<?php
defined( 'ABSPATH' ) || exit;
$s = \AFD\Store::settings();
?>
<div class="wrap afd">
	<h1>Airfare Alert Settings</h1>
	<form method="post" action="options.php">
		<?php settings_fields( 'afd_settings' ); ?>
		<table class="form-table">
			<tr><th>API key</th><td><input type="text" class="regular-text" name="afd_settings[api_key]" value="<?php echo esc_attr( $s['api_key'] ); ?>">
				<p class="description">The Python checker sends this in the <code>X-Api-Key</code> header.</p></td></tr>
			<tr><th>Alert when price drops at least (%)</th><td><input type="number" step="0.5" min="0" name="afd_settings[min_pct]" value="<?php echo esc_attr( $s['min_pct'] ); ?>"></td></tr>
			<tr><th>…and net saving at least</th><td><input type="number" step="1" min="0" name="afd_settings[min_net]" value="<?php echo esc_attr( $s['min_net'] ); ?>">
				<p class="description">Net saving = paid − today's price − change fee.</p></td></tr>
		</table>
		<?php submit_button(); ?>
	</form>
	<p>API base: <code><?php echo esc_html( rest_url( \AFD\Rest::NS ) ); ?></code></p>
</div>
