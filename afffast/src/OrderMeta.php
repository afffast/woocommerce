<?php
/**
 * Copies the click cookie to the order meta. It uses the WC_Order API only (HPOS).
 * A click value goes to "_afffast_click". A visit from another paid channel sets "_afffast_channel" to "other".
 *
 * @package AffFast\WooCommerce
 */

declare(strict_types=1);

namespace AffFast\WooCommerce;

final class OrderMeta {
	public const CLICK   = '_afffast_click';
	public const CHANNEL = '_afffast_channel';

	public function __construct(private ProgramStore $store, private ClickCookie $cookie) {}

	/** Classic checkout. The checkout saves the order after this hook. */
	public function classic(\WC_Order $order): void {
		$this->copy($order);
	}

	/** Block checkout. */
	public function block(\WC_Order $order): void {
		if ($this->copy($order)) {
			$order->save();
		}
	}

	private function copy(\WC_Order $order): bool {
		$value = $this->cookie->read();
		if ('' === $value || null === $this->store->get()) {
			return false;
		}
		if (ClickCookie::OTHER === $value) {
			$order->update_meta_data(self::CHANNEL, ClickCookie::OTHER);
		} else {
			$order->update_meta_data(self::CLICK, $value);
		}
		return true;
	}
}
