<?php
/**
 * The first-party cookie "afffast_click". The server sets it, so Safari keeps it for the full attribution window.
 * The value is a click value, or "other" after a visit from another paid channel. The last visit wins.
 *
 * @package AffFast\WooCommerce
 */

declare(strict_types=1);

namespace AffFast\WooCommerce;

final class ClickCookie {
	public const NAME = 'afffast_click';
	/** The value after a visit from another paid channel. */
	public const OTHER = 'other';

	/** @var callable */
	private $writer;

	/** @param callable|null $writer Replaces setcookie in tests. */
	public function __construct(?callable $writer = null) {
		$this->writer = $writer ?? 'setcookie';
	}

	public function set(string $value, int $days): void {
		$path   = defined('COOKIEPATH') && '' !== COOKIEPATH ? COOKIEPATH : '/';
		$domain = defined('COOKIE_DOMAIN') && is_string(COOKIE_DOMAIN) ? COOKIE_DOMAIN : '';
		($this->writer)(
			self::NAME,
			$value,
			array(
				'expires'  => time() + $days * 86400,
				'path'     => $path,
				'domain'   => $domain,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
		$_COOKIE[ self::NAME ] = $value;
	}

	/** A valid click value, "other", or an empty text. */
	public function read(): string {
		$value = isset($_COOKIE[ self::NAME ]) && is_string($_COOKIE[ self::NAME ]) ? sanitize_text_field(wp_unslash($_COOKIE[ self::NAME ])) : '';
		return self::OTHER === $value || Click::is_valid($value) ? $value : '';
	}
}
