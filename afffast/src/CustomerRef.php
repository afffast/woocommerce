<?php
/**
 * The customer_ref of an order: an opaque value, so AffFast can find a later order of the same customer (recurring
 * commission, docs/design/merchant-network.md, section 5.4). The plugin never sends an email address or a name.
 *
 * The value is the HMAC-SHA256 of "email:<billing email in lower case>" with the secret salt of the shop, the first 32
 * hex characters. The email makes the same value for a guest and for an account. An order with no email uses
 * "customer:<customer ID>". The salt stays in the shop, so AffFast cannot find the email of a value.
 *
 * @package AffFast\WooCommerce
 */

declare(strict_types=1);

namespace AffFast\WooCommerce;

final class CustomerRef {
	/** @return string The customer_ref, or an empty text when the order has no email and no customer. */
	public static function of(\WC_Order $order, string $salt): string {
		$email = strtolower(trim((string) $order->get_billing_email()));
		if ('' !== $email) {
			$input = 'email:' . $email;
		} elseif ($order->get_customer_id() > 0) {
			$input = 'customer:' . $order->get_customer_id();
		} else {
			return '';
		}
		return substr(hash_hmac('sha256', $input, $salt), 0, 32);
	}
}
