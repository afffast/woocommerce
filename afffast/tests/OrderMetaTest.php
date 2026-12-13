<?php

declare(strict_types=1);

namespace AffFast\WooCommerce\Tests;

use AffFast\WooCommerce\ClickCookie;
use AffFast\WooCommerce\OrderMeta;
use AffFast\WooCommerce\ProgramStore;

final class OrderMetaTest extends TestCase {
	private function meta(): OrderMeta {
		$this->storeProgram();
		return new OrderMeta(new ProgramStore(), new ClickCookie());
	}

	public function test_classic_checkout_copies_the_cookie_and_leaves_the_save_to_checkout(): void {
		$_COOKIE['afffast_click'] = self::MEMBER_CLICK;
		$order                   = new \WC_Order(5);

		$this->meta()->classic($order);

		$this->assertSame(array('_afffast_click' => self::MEMBER_CLICK), $order->meta);
		$this->assertSame(0, $order->saves);
	}

	public function test_block_checkout_copies_the_cookie_and_saves_the_order(): void {
		$_COOKIE['afffast_click'] = self::CLICK;
		$order                   = new \WC_Order(5);

		$this->meta()->block($order);

		$this->assertSame(self::CLICK, $order->meta['_afffast_click']);
		$this->assertSame(1, $order->saves);
	}

	public function test_a_visit_from_another_paid_channel_marks_the_order(): void {
		$_COOKIE['afffast_click'] = 'other';
		$order                   = new \WC_Order(5);

		$this->meta()->classic($order);

		$this->assertSame(array('_afffast_channel' => 'other'), $order->meta);
	}

	public function test_a_missing_or_bad_cookie_or_no_program_sets_no_meta(): void {
		$meta = $this->meta();
		foreach (array(null, 'bad value', 'K3fQ9xZa-short') as $cookie) {
			$_COOKIE = null === $cookie ? array() : array('afffast_click' => $cookie);
			$order   = new \WC_Order(5);
			$meta->classic($order);
			$meta->block($order);
			$this->assertSame(array(), $order->meta);
			$this->assertSame(0, $order->saves);
		}
		unset($this->options['afffast_program']);
		$_COOKIE = array('afffast_click' => self::CLICK);
		$order   = new \WC_Order(5);
		$meta->classic($order);
		$this->assertSame(array(), $order->meta);
	}
}
