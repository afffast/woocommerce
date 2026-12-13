<?php
/**
 * Makes the events of an order: order.created, order.refunded and order.cancelled.
 * AffFast attributes an order by the click value, else by a coupon code of a publisher, else by a known customer_ref
 * (docs/design/merchant-network.md, section 5.4). The plugin sends only the orders that AffFast can attribute: a paid
 * order sends order.created when it has a click value or a coupon code, or when an earlier order of the same
 * customer_ref sent order.created. The plugin never sends the other orders of the shop (data minimization).
 * An order after a visit from another paid channel has "channel": "other" and no click value: AffFast then makes no
 * conversion. Amounts are the line item totals after discounts, without tax, fees and shipping.
 *
 * @package AffFast\WooCommerce
 */

declare(strict_types=1);

namespace AffFast\WooCommerce;

final class OrderEvents {
	/** The ID of the program that got the order.created of the order. */
	public const CREATED_FLAG = '_afffast_created';
	/** The customer_ref of an order that sent order.created. A later order of the same customer finds it. */
	public const CUSTOMER_REF = '_afffast_customer_ref';

	public function __construct(private ProgramStore $store, private EventQueue $queue) {}

	/** Hook: the order status is processing or completed. @param mixed $order */
	public function on_paid(int $order_id, $order = null): void {
		$order = $this->order($order_id, $order);
		if (null === $order || '' !== (string) $order->get_meta(self::CREATED_FLAG, true)) {
			return;
		}
		$program = $this->store->get();
		if (null === $program) {
			return;
		}
		$data = array('order_id' => (string) $order->get_id()) + $this->attribution($order) + array(
			'occurred_at' => self::utc($order->get_date_created()),
			'currency'    => $order->get_currency(),
			'amount'      => self::money($this->base($order)),
		);
		$coupon = $order->get_coupon_codes()[0] ?? '';
		if ('' !== $coupon) {
			$data['coupon'] = $coupon;
		}
		$data['items'] = $this->items($order->get_items());
		$data['test']  = false;
		$ref = (string) ($data['customer_ref'] ?? '');
		if (!isset($data['click_id']) && '' === $coupon && !$this->known_customer($ref)) {
			return;
		}
		$order->update_meta_data(self::CREATED_FLAG, (string) $program['id']);
		if ('' !== $ref) {
			$order->update_meta_data(self::CUSTOMER_REF, $ref);
		}
		$this->queue->queue($order, $program, $this->id($order->get_id(), 'created'), 'order.created', $data);
	}

	/**
	 * The fields that AffFast attributes the order with: click_id or channel, and customer_ref. A field with no value is
	 * not in the list.
	 *
	 * @return array<string, string>
	 */
	private function attribution(\WC_Order $order): array {
		$data  = array();
		$click = (string) $order->get_meta(OrderMeta::CLICK, true);
		if (Click::is_valid($click)) {
			$data['click_id'] = $click;
		} elseif (ClickCookie::OTHER === (string) $order->get_meta(OrderMeta::CHANNEL, true)) {
			$data['channel'] = ClickCookie::OTHER;
		}
		$ref = CustomerRef::of($order, $this->store->customer_salt());
		if ('' !== $ref) {
			$data['customer_ref'] = $ref;
		}
		return $data;
	}

	/** Hook: the order status is cancelled. @param mixed $order */
	public function on_cancelled(int $order_id, $order = null): void {
		$order   = $this->order($order_id, $order);
		$program = null === $order ? null : $this->program_when_created($order);
		if (null === $order || null === $program) {
			return;
		}
		$data = array(
			'order_id'    => (string) $order->get_id(),
			'occurred_at' => self::utc(null),
		);
		$this->queue->queue($order, $program, $this->id($order->get_id(), 'cancelled'), 'order.cancelled', $data);
	}

	/** Hook: a refund was made. */
	public function on_refunded(int $order_id, int $refund_id): void {
		$order  = $this->order($order_id, null);
		$refund = wc_get_order($refund_id);
		$program = null === $order ? null : $this->program_when_created($order);
		if (null === $order || null === $program || !$refund instanceof \WC_Abstract_Order) {
			return;
		}
		$items = $this->items($refund->get_items(), true);
		if (array() !== $items) {
			$amount = array_sum(array_map(static fn(array $i): float => (float) $i['amount'], $items));
		} else {
			$amount = $this->prorated($order, $refund);
		}
		if (round($amount, wc_get_price_decimals()) <= 0.0) {
			return;
		}
		$data = array(
			'order_id'    => (string) $order->get_id(),
			'refund_id'   => (string) $refund_id,
			'occurred_at' => self::utc($refund->get_date_created()),
			'currency'    => $order->get_currency(),
			'amount'      => self::money($amount),
		);
		if (array() !== $items) {
			$data['items'] = $items;
		}
		$this->queue->queue($order, $program, $this->id($order->get_id(), 'refund_' . $refund_id), 'order.refunded', $data);
	}

	/** A refund with no line items takes off a share of the base, at most what is left of the base. */
	private function prorated(\WC_Order $order, \WC_Abstract_Order $refund): float {
		$total = (float) $order->get_total();
		if ($total <= 0.0) {
			return 0.0;
		}
		$base      = $this->base($order);
		$refunded  = 0.0;
		foreach (EventQueue::events($order) as $event) {
			if ('order.refunded' === ($event['type'] ?? '')) {
				$refunded += (float) ($event['amount'] ?? 0);
			}
		}
		$amount = abs((float) $refund->get_total()) * $base / $total;
		return max(0.0, min($amount, $base - $refunded));
	}

	/** The commission base: the sum of the line item totals, after discounts, without tax. */
	private function base(\WC_Order $order): float {
		$sum = 0.0;
		foreach ($order->get_items() as $item) {
			$sum += (float) $item->get_total();
		}
		return $sum;
	}

	/**
	 * @param iterable<\WC_Order_Item_Product> $line_items
	 * @return list<array{sku: string, quantity: int, amount: string}>
	 */
	private function items(iterable $line_items, bool $absolute = false): array {
		$items = array();
		foreach ($line_items as $item) {
			$product = $item->get_product();
			$sku     = $product ? (string) $product->get_sku() : '';
			$total   = (float) $item->get_total();
			$qty     = (int) $item->get_quantity();
			$items[] = array(
				'sku'      => '' !== $sku ? $sku : (string) $item->get_product_id(),
				'quantity' => $absolute ? abs($qty) : $qty,
				'amount'   => self::money($absolute ? abs($total) : $total),
			);
		}
		return $items;
	}

	/** @param mixed $order */
	private function order(int $order_id, $order): ?\WC_Order {
		$order = $order instanceof \WC_Order ? $order : wc_get_order($order_id);
		return $order instanceof \WC_Order ? $order : null;
	}

	/**
	 * True when an earlier order of the shop with this customer_ref sent order.created. It uses the WC_Order API (HPOS).
	 * The order itself gets the meta only after this check, so the query does not exclude it.
	 */
	private function known_customer(string $ref): bool {
		if ('' === $ref) {
			return false;
		}
		$found = wc_get_orders(
			array(
				'limit'      => 1,
				'return'     => 'ids',
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one indexed lookup for each paid order without a click.
					array(
						'key'   => self::CUSTOMER_REF,
						'value' => $ref,
					),
				),
			)
		);
		return is_array($found) && array() !== $found;
	}

	/** A refund or a cancel only follows an order.created that this plugin queued for the connected program. @return array<string, mixed>|null */
	private function program_when_created(\WC_Order $order): ?array {
		$program = $this->store->get();
		$created = (string) $order->get_meta(self::CREATED_FLAG, true);
		return null !== $program && '' !== $created && (string) $program['id'] === $created ? $program : null;
	}

	private function id(int $order_id, string $suffix): string {
		return 'wc_' . $this->store->install_id() . '_' . $order_id . '_' . $suffix;
	}

	public static function money(float $value): string {
		return (string) wc_format_decimal($value, wc_get_price_decimals());
	}

	/** @param mixed $date A WC_DateTime or null. */
	private static function utc($date): string {
		$ts = is_object($date) && method_exists($date, 'getTimestamp') ? (int) $date->getTimestamp() : time();
		return gmdate('Y-m-d\TH:i:s\Z', $ts);
	}
}
