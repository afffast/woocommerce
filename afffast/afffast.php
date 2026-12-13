<?php
/**
 * Plugin Name:       AffFast
 * Plugin URI:        https://afffast.com
 * Description:       Run your affiliate program on AffFast. Sends your WooCommerce orders to AffFast, so your publishers get their commission.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.2
 * Author:            AffFast
 * Author URI:        https://afffast.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       afffast
 *
 * @package AffFast\WooCommerce
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

define('AFFFAST_WC_VERSION', '0.1.0');
define('AFFFAST_WC_FILE', __FILE__);
define('AFFFAST_WC_DIR', plugin_dir_path(__FILE__));

// A shop has no Composer autoloader. This small PSR-4 loader reads the folder src/.
spl_autoload_register(
	static function (string $class): void {
		$prefix = 'AffFast\\WooCommerce\\';
		if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
			return;
		}
		$file = AFFFAST_WC_DIR . 'src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
		if (is_readable($file)) {
			require_once $file;
		}
	}
);

add_action(
	'before_woocommerce_init',
	static function (): void {
		if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', AFFFAST_WC_FILE, true);
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', AFFFAST_WC_FILE, true);
		}
	}
);

register_activation_hook(
	__FILE__,
	static function (): void {
		(new \AffFast\WooCommerce\ProgramStore())->install_id();
	}
);

add_action(
	'plugins_loaded',
	static function (): void {
		if (class_exists('WooCommerce')) {
			\AffFast\WooCommerce\Plugin::boot(plugin_basename(AFFFAST_WC_FILE));
		}
	}
);
