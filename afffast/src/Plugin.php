<?php
/**
 * Registers the hooks of the plugin.
 *
 * @package AffFast\WooCommerce
 */

declare(strict_types=1);

namespace AffFast\WooCommerce;

final class Plugin {
	public static function boot(string $basename): void {
		$store  = new ProgramStore();
		$cookie = new ClickCookie();
		$events = new OrderEvents($store, new EventQueue());
		$meta   = new OrderMeta($store, $cookie);
		$route  = new ClickRoute($store, $cookie);
		$assets = new Assets($store);
		$sender = new Sender($store);

		add_filter(
			'woocommerce_integrations',
			static function (array $integrations): array {
				$integrations[] = Integration::class;
				return $integrations;
			}
		);
		add_action('rest_api_init', array($route, 'register'));
		add_action('wp_enqueue_scripts', array($assets, 'enqueue'));
		add_action('woocommerce_checkout_create_order', array($meta, 'classic'), 10, 1);
		add_action('woocommerce_store_api_checkout_update_order_meta', array($meta, 'block'), 10, 1);
		add_action('woocommerce_order_status_processing', array($events, 'on_paid'), 10, 2);
		add_action('woocommerce_order_status_completed', array($events, 'on_paid'), 10, 2);
		add_action('woocommerce_order_status_cancelled', array($events, 'on_cancelled'), 10, 2);
		add_action('woocommerce_order_refunded', array($events, 'on_refunded'), 10, 2);
		add_action(EventQueue::HOOK, array($sender, 'handle'), 10, 2);

		// The WP Consent API: tell it that the plugin supports it, and describe the cookie.
		add_filter('wp_consent_api_registered_' . $basename, '__return_true');
		add_action('init', array(self::class, 'register_cookie_info'));
	}

	public static function register_cookie_info(): void {
		if (function_exists('wp_add_cookie_info')) {
			wp_add_cookie_info(
				ClickCookie::NAME,
				'AffFast',
				'marketing',
				__('The attribution window of the program', 'afffast'),
				__('Keeps the ID of an affiliate click, or the mark of a visit from another paid channel, so AffFast can attribute an order.', 'afffast')
			);
		}
	}
}
