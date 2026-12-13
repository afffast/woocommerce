<?php
/**
 * The one program of the shop. It is in the option "afffast_program" (autoload off).
 * A new connect code replaces the program.
 *
 * @package AffFast\WooCommerce
 */

declare(strict_types=1);

namespace AffFast\WooCommerce;

final class ProgramStore {
	public const OPTION  = 'afffast_program';
	public const INSTALL = 'afffast_install_id';
	public const SALT    = 'afffast_customer_salt';

	/**
	 * The fields: id, name, key, events_url, click_param, attribution_days, currency, signing_secret,
	 * other_channel_params, connected_at.
	 *
	 * @return array<string, mixed>|null The program, or null when the shop has no program.
	 */
	public function get(): ?array {
		$value = get_option(self::OPTION, null);
		return is_array($value) && isset($value['id']) ? $value : null;
	}

	/** @param array<string, mixed> $program */
	public function save(array $program): void {
		update_option(self::OPTION, $program, false);
	}

	public function remove(): void {
		delete_option(self::OPTION);
	}

	/** The random ID of this install. It is part of each webhook-id. */
	public function install_id(): string {
		$id = get_option(self::INSTALL, '');
		if (is_string($id) && '' !== $id) {
			return $id;
		}
		$id = self::random_base62(16);
		update_option(self::INSTALL, $id, false);
		return $id;
	}

	/**
	 * The secret salt of the customer_ref hash: 32 random bytes in base64. It stays in the shop. AffFast never gets it,
	 * so AffFast cannot find the email address of a customer_ref.
	 */
	public function customer_salt(): string {
		$salt = get_option(self::SALT, '');
		if (is_string($salt) && '' !== $salt) {
			return $salt;
		}
		$salt = base64_encode(random_bytes(32));
		update_option(self::SALT, $salt, false);
		return $salt;
	}

	public static function random_base62(int $length): string {
		$chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
		$out   = '';
		for ($i = 0; $i < $length; $i++) {
			$out .= $chars[ random_int(0, 61) ];
		}
		return $out;
	}
}
