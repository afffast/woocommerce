<?php
/**
 * Test bootstrap. The plugin has no Composer autoloader of its own, so the tests load src/ here.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once __DIR__ . '/stubs.php';

define('AFFFAST_WC_FILE', dirname(__DIR__) . '/afffast.php');
define('AFFFAST_WC_VERSION', '0.0.0-test');
define('COOKIEPATH', '/');
define('COOKIE_DOMAIN', 'shop.test');

spl_autoload_register(
	static function (string $class): void {
		$prefix = 'AffFast\\WooCommerce\\';
		if (strncmp($class, $prefix, strlen($prefix)) === 0 && !str_starts_with($class, $prefix . 'Tests\\')) {
			require_once dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
		}
	}
);
