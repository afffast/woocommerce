<?php

declare(strict_types=1);

namespace AffFast\WooCommerce\Tests;

use AffFast\WooCommerce\CustomerRef;
use AffFast\WooCommerce\ProgramStore;

final class CustomerRefTest extends TestCase {
	private function customerOrder(string $email = '', int $customer = 0): \WC_Order {
		$order                = new \WC_Order(7);
		$order->billing_email = $email;
		$order->customer_id   = $customer;
		return $order;
	}

	public function test_the_ref_is_a_keyed_hash_of_the_email_and_never_the_email(): void {
		$ref = CustomerRef::of($this->customerOrder('ana@example.com'), self::SALT);

		// A fixed vector: the HMAC-SHA256 of "email:ana@example.com" with the salt, the first 32 hex characters.
		$this->assertSame('cca624ee931f4dabbb9cf2d586421d3e', $ref);
		$this->assertStringNotContainsString('ana', $ref);
	}

	public function test_the_same_customer_gets_the_same_ref_also_as_a_guest(): void {
		$account = CustomerRef::of($this->customerOrder('ana@example.com', 42), self::SALT);
		$guest   = CustomerRef::of($this->customerOrder(' Ana@Example.COM '), self::SALT);

		$this->assertSame($account, $guest);
		$this->assertNotSame($account, CustomerRef::of($this->customerOrder('bob@example.com'), self::SALT));
	}

	public function test_another_salt_gives_another_ref(): void {
		$this->assertNotSame(
			CustomerRef::of($this->customerOrder('ana@example.com'), self::SALT),
			CustomerRef::of($this->customerOrder('ana@example.com'), 'another-salt')
		);
	}

	public function test_an_order_with_no_email_uses_the_customer_id_and_else_has_no_ref(): void {
		$by_id = CustomerRef::of($this->customerOrder('', 42), self::SALT);

		$this->assertSame(substr(hash_hmac('sha256', 'customer:42', self::SALT), 0, 32), $by_id);
		$this->assertSame('', CustomerRef::of($this->customerOrder(), self::SALT));
	}

	public function test_the_salt_is_made_one_time_stays_in_the_shop_and_has_no_autoload(): void {
		$store = new ProgramStore();

		$salt = $store->customer_salt();

		$this->assertSame(44, strlen($salt));
		$this->assertSame(32, strlen((string) base64_decode($salt, true)));
		$this->assertSame($salt, $store->customer_salt());
		$this->assertFalse($this->autoload['afffast_customer_salt']);
	}
}
