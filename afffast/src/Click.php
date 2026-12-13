<?php
/**
 * The click value: "<key>-<click ID>". The key has 8 characters: the key of a membership, or the key of the program
 * for a test click of the merchant. The click ID has 12 characters. Only AffFast knows the keys of the memberships, so
 * the plugin checks the shape only.
 *
 * @package AffFast\WooCommerce
 */

declare(strict_types=1);

namespace AffFast\WooCommerce;

final class Click {
	public const PATTERN = '/^[0-9A-Za-z]{8}-[0-9A-Za-z]{12}$/';

	public static function is_valid(string $value): bool {
		return 1 === preg_match(self::PATTERN, $value);
	}
}
