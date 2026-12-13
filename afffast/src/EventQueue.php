<?php
/**
 * Keeps an event in the order meta and queues the send job in Action Scheduler.
 * The meta "_afffast_events" holds the body and the attempt count of each event, by webhook-id.
 * The job gets only the order ID and the webhook-id.
 *
 * @package AffFast\WooCommerce
 */

declare(strict_types=1);

namespace AffFast\WooCommerce;

final class EventQueue {
	public const META  = '_afffast_events';
	public const HOOK  = 'afffast_send_event';
	public const GROUP = 'afffast';

	/**
	 * @param array<string, mixed> $program
	 * @param array<string, mixed> $data
	 * @return bool False when the webhook-id is known already.
	 */
	public function queue(\WC_Order $order, array $program, string $webhook_id, string $type, array $data): bool {
		$events = self::events($order);
		if (isset($events[ $webhook_id ])) {
			return false;
		}
		$events[ $webhook_id ] = array(
			'program'  => (string) $program['id'],
			'type'     => $type,
			'amount'   => (string) ($data['amount'] ?? ''),
			'body'     => (string) wp_json_encode(array('type' => $type, 'data' => $data)),
			'attempts' => 0,
			'status'   => 'pending',
		);
		$order->update_meta_data(self::META, $events);
		$order->save_meta_data();
		if (!function_exists('as_enqueue_async_action')) {
			Log::error('Action Scheduler is not available. The event ' . $webhook_id . ' stays pending.');
			return true;
		}
		as_enqueue_async_action(self::HOOK, array($order->get_id(), $webhook_id), self::GROUP);
		return true;
	}

	/** @return array<string, array<string, mixed>> */
	public static function events(\WC_Order $order): array {
		$events = $order->get_meta(self::META, true);
		return is_array($events) ? $events : array();
	}
}
