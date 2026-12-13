<?php

declare(strict_types=1);

namespace AffFast\WooCommerce\Tests;

use AffFast\WooCommerce\EventQueue;
use AffFast\WooCommerce\OrderEvents;
use AffFast\WooCommerce\ProgramStore;

final class OrderEventsTest extends TestCase {
	private function events(): OrderEvents {
		if (!isset($this->options['afffast_program'])) {
			$this->storeProgram();
		}
		return new OrderEvents(new ProgramStore(), new EventQueue());
	}

	/** An order: 2 lines (the totals are after the discount, without tax). The order total has tax and shipping. */
	private function paidOrder(): \WC_Order {
		$order          = $this->order(1001, self::MEMBER_CLICK);
		$order->billing_email = 'ana@example.com';
		$order->items   = array(
			new \WC_Order_Item_Product(11, 'A-1', 1, 99.95),
			new \WC_Order_Item_Product(77, '', 2, 30.0),
		);
		$order->coupons = array('WINTER10', 'OTHER');
		$order->total   = 160.0;
		return $order;
	}

	/** @return array<string, mixed> */
	private function body(\WC_Order $order, string $suffix): array {
		$event = EventQueue::events($order)[ 'wc_inst1_' . $order->get_id() . '_' . $suffix ];
		return json_decode($event['body'], true);
	}

	public function test_order_created_has_the_amount_without_tax_and_the_items(): void {
		$order = $this->paidOrder();

		$this->events()->on_paid(1001, $order);

		$this->assertSame(
			array(
				'type' => 'order.created',
				'data' => array(
					'order_id'     => '1001',
					'click_id'     => self::MEMBER_CLICK,
					'customer_ref' => 'cca624ee931f4dabbb9cf2d586421d3e',
					'occurred_at'  => '2026-12-10T12:00:00Z',
					'currency'    => 'EUR',
					'amount'      => '129.95',
					'coupon'      => 'WINTER10',
					'items'       => array(
						array('sku' => 'A-1', 'quantity' => 1, 'amount' => '99.95'),
						array('sku' => '77', 'quantity' => 2, 'amount' => '30.00'),
					),
					'test'        => false,
				),
			),
			$this->body($order, 'created')
		);
		$this->assertSame(array(array('hook' => 'afffast_send_event', 'args' => array(1001, 'wc_inst1_1001_created'), 'at' => null)), $this->actions);
	}

	public function test_order_created_is_sent_one_time(): void {
		$order  = $this->paidOrder();
		$events = $this->events();

		$events->on_paid(1001, $order);
		$events->on_paid(1001, $order);
		$events->on_paid(1001);

		$this->assertCount(1, $this->actions);
		$this->assertCount(1, EventQueue::events($order));
	}

	public function test_an_order_without_coupon_omits_it_and_a_discount_total_is_used_as_is(): void {
		$order        = $this->order();
		$order->items = array(new \WC_Order_Item_Product(11, 'A-1', 1, 90.0));

		$this->events()->on_paid(1001, $order);

		$data = $this->body($order, 'created')['data'];
		$this->assertArrayNotHasKey('coupon', $data);
		$this->assertSame('90.00', $data['amount']);
	}

	/** An order of ana@example.com with no click and no coupon, registered for wc_get_order. */
	private function customerOrder(int $id): \WC_Order {
		$order                = $this->order($id, '');
		$order->billing_email = 'ana@example.com';
		$order->items         = array(new \WC_Order_Item_Product(11, 'A-1', 1, 40.0));
		return $order;
	}

	public function test_the_first_order_of_a_customer_with_no_click_and_no_coupon_sends_nothing(): void {
		$order = $this->customerOrder(1002);

		$this->events()->on_paid(1002, $order);

		$this->assertSame(array(), $this->actions);
		$this->assertSame(array(), EventQueue::events($order));
		$this->assertArrayNotHasKey('_afffast_customer_ref', $order->meta);
	}

	public function test_a_later_order_of_a_customer_with_an_earlier_event_sends_the_customer_ref(): void {
		$events = $this->events();
		$first  = $this->paidOrder();
		$events->on_paid(1001, $first);
		$later = $this->customerOrder(1002);

		$events->on_paid(1002, $later);

		$this->assertSame('cca624ee931f4dabbb9cf2d586421d3e', $first->meta['_afffast_customer_ref']);
		$data = $this->body($later, 'created')['data'];
		$this->assertArrayNotHasKey('click_id', $data);
		$this->assertSame('cca624ee931f4dabbb9cf2d586421d3e', $data['customer_ref']);
		$this->assertSame('40.00', $data['amount']);
	}

	public function test_a_coupon_order_with_no_click_sends_with_the_customer_ref(): void {
		$order          = $this->customerOrder(1002);
		$order->coupons = array('ANA10');

		$this->events()->on_paid(1002, $order);

		$data = $this->body($order, 'created')['data'];
		$this->assertSame('ANA10', $data['coupon']);
		$this->assertSame('cca624ee931f4dabbb9cf2d586421d3e', $data['customer_ref']);
	}

	public function test_an_order_after_a_visit_from_another_paid_channel_says_channel_other(): void {
		$order                           = $this->order(1003, '');
		$order->meta['_afffast_channel'] = 'other';
		$order->coupons                  = array('WINTER10');
		$order->items                    = array(new \WC_Order_Item_Product(11, 'A-1', 1, 40.0));

		$this->events()->on_paid(1003, $order);

		$data = $this->body($order, 'created')['data'];
		$this->assertSame('other', $data['channel']);
		$this->assertArrayNotHasKey('click_id', $data);
		$this->assertArrayNotHasKey('customer_ref', $data);
		$this->assertSame('WINTER10', $data['coupon']);
	}

	public function test_an_other_channel_order_of_a_new_customer_with_no_coupon_sends_nothing(): void {
		$order                           = $this->customerOrder(1003);
		$order->meta['_afffast_channel'] = 'other';

		$this->events()->on_paid(1003, $order);

		$this->assertSame(array(), $this->actions);
		$this->assertSame('other', $order->meta['_afffast_channel']);
	}

	public function test_an_order_with_nothing_to_attribute_or_with_no_program_sends_nothing(): void {
		$events  = $this->events();
		$nothing = new \WC_Order(1);
		$events->on_paid(1, $nothing);
		$events->on_cancelled(1, $nothing);
		unset($this->options['afffast_program']);
		$clicked = $this->order(2);
		(new OrderEvents(new ProgramStore(), new EventQueue()))->on_paid(2, $clicked);

		$this->assertSame(array(), $this->actions);
		$this->assertSame(array(), $nothing->meta);
		$this->assertSame(array('_afffast_click' => self::CLICK), $clicked->meta);
	}

	public function test_a_refund_or_cancel_after_a_connect_to_another_program_sends_nothing(): void {
		$order  = $this->paidOrder();
		$this->events()->on_paid(1001, $order);
		$this->storeProgram(array('id' => 'dpr_2'));
		$refund        = new \WC_Order_Refund(2001);
		$refund->total = -10.0;
		\WC_Registry::$orders[2001] = $refund;

		$events = $this->events();
		$events->on_refunded(1001, 2001);
		$events->on_cancelled(1001, $order);

		$this->assertCount(1, $this->actions);
		$this->assertSame('dpr_1', $order->meta['_afffast_created']);
	}

	public function test_a_refund_with_items_takes_off_the_absolute_item_totals(): void {
		$order  = $this->paidOrder();
		$events = $this->events();
		$events->on_paid(1001, $order);
		$refund        = new \WC_Order_Refund(2001);
		$refund->items = array(new \WC_Order_Item_Product(11, 'A-1', -1, -99.95));
		$refund->total = -120.0;
		\WC_Registry::$orders[2001] = $refund;

		$events->on_refunded(1001, 2001);

		$body = $this->body($order, 'refund_2001');
		$this->assertSame('order.refunded', $body['type']);
		$this->assertSame('2001', $body['data']['refund_id']);
		$this->assertSame('99.95', $body['data']['amount']);
		$this->assertSame(array(array('sku' => 'A-1', 'quantity' => 1, 'amount' => '99.95')), $body['data']['items']);
	}

	public function test_a_refund_without_items_takes_off_a_share_of_the_base_and_never_more_than_is_left(): void {
		$order  = $this->paidOrder();
		$events = $this->events();
		$events->on_paid(1001, $order);
		// Base 129.95 of the order total 160.00. A refund of 80.00 takes off 80 * 129.95 / 160 = 64.975 (the text is 64.98).
		$first        = new \WC_Order_Refund(2001);
		$first->total = -80.0;
		// A second refund of 160.00 would take 129.95. Only 129.95 - 64.98 is left.
		$second        = new \WC_Order_Refund(2002);
		$second->total = -160.0;
		\WC_Registry::$orders[2001] = $first;
		\WC_Registry::$orders[2002] = $second;

		$events->on_refunded(1001, 2001);
		$events->on_refunded(1001, 2002);

		$one = $this->body($order, 'refund_2001')['data'];
		$two = $this->body($order, 'refund_2002')['data'];
		$this->assertSame('64.98', $one['amount']);
		$this->assertArrayNotHasKey('items', $one);
		$this->assertSame('64.97', $two['amount']);
	}

	public function test_a_refund_before_order_created_sends_nothing(): void {
		$order        = $this->paidOrder();
		$refund       = new \WC_Order_Refund(2001);
		$refund->total = -10.0;
		\WC_Registry::$orders[2001] = $refund;

		$this->events()->on_refunded(1001, 2001);
		$this->events()->on_cancelled(1001, $order);

		$this->assertSame(array(), $this->actions);
	}

	public function test_cancel_sends_one_event_after_order_created(): void {
		$order  = $this->paidOrder();
		$events = $this->events();
		$events->on_paid(1001, $order);

		$events->on_cancelled(1001, $order);
		$events->on_cancelled(1001, $order);

		$body = $this->body($order, 'cancelled');
		$this->assertSame('order.cancelled', $body['type']);
		$this->assertSame('1001', $body['data']['order_id']);
		$this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $body['data']['occurred_at']);
		$this->assertCount(2, $this->actions);
	}
}
