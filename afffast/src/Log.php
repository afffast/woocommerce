<?php
/**
 * Writes to the WooCommerce log with the source "afffast". It never gets a secret.
 *
 * @package AffFast\WooCommerce
 */

declare(strict_types=1);

namespace AffFast\WooCommerce;

final class Log {
	public static function info(string $message): void {
		self::write('info', $message);
	}

	public static function error(string $message): void {
		self::write('error', $message);
	}

	private static function write(string $level, string $message): void {
		if (function_exists('wc_get_logger')) {
			wc_get_logger()->log($level, $message, array('source' => 'afffast'));
		}
	}
}
