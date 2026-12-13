<?php
/**
 * Standard Webhooks signature: HMAC-SHA256 of "<id>.<timestamp>.<body>" with the decoded secret.
 *
 * @package AffFast\WooCommerce
 */

declare(strict_types=1);

namespace AffFast\WooCommerce;

final class Signer {
	/**
	 * @param string $secret    The secret in the form "whsec_<base64>".
	 * @param string $id        The webhook-id.
	 * @param string $timestamp The webhook-timestamp in Unix seconds.
	 * @param string $body      The raw body.
	 * @return string The header value "v1,<base64>". It is empty when the secret is not valid.
	 */
	public static function sign(string $secret, string $id, string $timestamp, string $body): string {
		if (0 === strpos($secret, 'whsec_')) {
			$secret = substr($secret, 6);
		}
		$key = base64_decode($secret, true);
		if (false === $key || '' === $key) {
			return '';
		}
		return 'v1,' . base64_encode(hash_hmac('sha256', $id . '.' . $timestamp . '.' . $body, $key, true));
	}
}
