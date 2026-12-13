<?php
/**
 * The settings page: WooCommerce, Settings, Integrations, AffFast.
 * The page shows the connected program, never a secret. It has the actions connect, test and disconnect.
 *
 * @package AffFast\WooCommerce
 */

declare(strict_types=1);

namespace AffFast\WooCommerce;

final class Integration extends \WC_Integration {
	private const NONCE = 'afffast_settings';

	public function __construct() {
		$this->id                 = 'afffast';
		$this->method_title       = __('AffFast', 'afffast');
		$this->method_description = __('Send the orders of your AffFast affiliate program to AffFast.', 'afffast');
		add_action('woocommerce_update_options_integration_' . $this->id, array($this, 'process_admin_options'));
	}

	/** Handles the buttons. WooCommerce checked its own nonce. This method checks the capability and its own nonce. */
	public function process_admin_options() {
		if (!current_user_can('manage_woocommerce')) {
			return false;
		}
		$nonce = isset($_POST['afffast_nonce']) ? sanitize_text_field(wp_unslash($_POST['afffast_nonce'])) : '';
		if (!wp_verify_nonce($nonce, self::NONCE)) {
			\WC_Admin_Settings::add_error(__('The page is out of date. Reload it and try again.', 'afffast'));
			return false;
		}
		$action = isset($_POST['afffast_action']) ? sanitize_key(wp_unslash($_POST['afffast_action'])) : '';
		$store  = new ProgramStore();
		$result = null;
		if ('connect' === $action) {
			$code   = isset($_POST['afffast_connect_code']) ? sanitize_text_field(wp_unslash($_POST['afffast_connect_code'])) : '';
			$result = (new Connector($store, Connector::default_base()))->connect($code);
		} elseif ('disconnect' === $action) {
			$store->remove();
			$result = array('ok' => true, 'message' => __('The program is disconnected. The plugin sends no more events.', 'afffast'));
		} elseif ('test' === $action) {
			$result = (new TestEvent($store, new Sender($store)))->send();
		}
		if (null !== $result) {
			$result['ok'] ? \WC_Admin_Settings::add_message(esc_html($result['message'])) : \WC_Admin_Settings::add_error(esc_html($result['message']));
		}
		return true;
	}

	public function admin_options() {
		// WooCommerce reads this global to hide its Save button. The name is the name of WooCommerce.
		$GLOBALS['hide_save_button'] = true; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
		$program                     = (new ProgramStore())->get();
		echo '<h2>' . esc_html__('AffFast', 'afffast') . '</h2>';
		echo '<p>' . esc_html($this->method_description) . '</p>';
		wp_nonce_field(self::NONCE, 'afffast_nonce');
		echo '<table class="form-table"><tr><th scope="row"><label for="afffast_connect_code">' . esc_html__('Connect code', 'afffast') . '</label></th><td>';
		echo '<input type="text" class="regular-text" id="afffast_connect_code" name="afffast_connect_code" autocomplete="off" placeholder="dpc_..." /> ';
		echo '<button type="submit" class="button button-primary" name="afffast_action" value="connect">' . esc_html__('Connect', 'afffast') . '</button>';
		echo '<p class="description">' . esc_html__('Make the code in your AffFast program. A code works one time. A new code replaces the connected program.', 'afffast') . '</p>';
		echo '</td></tr></table>';
		echo '<h3>' . esc_html__('Connected program', 'afffast') . '</h3>';
		if (null === $program) {
			echo '<p>' . esc_html__('No program is connected.', 'afffast') . '</p>';
			return;
		}
		$others = (array) $program['other_channel_params'];
		$rows   = array(
			__('Program', 'afffast')             => (string) $program['name'],
			__('Program key', 'afffast')         => (string) $program['key'],
			__('Click parameter', 'afffast')     => (string) $program['click_param'],
			__('Attribution days', 'afffast')    => (string) $program['attribution_days'],
			__('Currency', 'afffast')            => (string) $program['currency'],
			__('Other paid channels', 'afffast') => array() === $others ? __('None', 'afffast') : implode(', ', $others),
			__('Connected', 'afffast')           => (string) $program['connected_at'],
		);
		echo '<table class="form-table">';
		foreach ($rows as $label => $value) {
			echo '<tr><th scope="row">' . esc_html($label) . '</th><td><code>' . esc_html($value) . '</code></td></tr>';
		}
		echo '</table>';
		echo '<p class="description">' . esc_html__('A visit with a parameter of another paid channel clears the AffFast click. Change the list in your AffFast program, then connect again.', 'afffast') . '</p>';
		echo '<p><button type="submit" class="button" name="afffast_action" value="test">' . esc_html__('Send a test event', 'afffast') . '</button> ';
		echo '<button type="submit" class="button-link-delete" name="afffast_action" value="disconnect">' . esc_html__('Disconnect', 'afffast') . '</button></p>';
	}
}
