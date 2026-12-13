<?php
/**
 * Sends one event to the program. It signs at send time: a new timestamp for each attempt and the same webhook-id.
 * It retries on a network error, 408, 429 and 5xx. Other answers stop the event.
 *
 * @package AffFast\WooCommerce
 */

declare(strict_types=1);

namespace AffFast\WooCommerce;

final class Sender {
	/** The delay in seconds before each retry: 1 min, 5 min, 30 min, 2 h, 6 h, 12 h, 24 h. */
	public const RETRY_DELAYS = array(60, 300, 1800, 7200, 21600, 43200, 86400);

	public function __construct(private ProgramStore $store) {}

	/** The hook "afffast_send_event". @param mixed $order_id @param mixed $webhook_id */
	public function handle($order_id, $webhook_id): void {
		$order = wc_get_order((int) $order_id);
		if (!$order instanceof \WC_Order || !is_string($webhook_id)) {
			return;
		}
		$events = EventQueue::events($order);
		$event  = $events[ $webhook_id ] ?? null;
		if (null === $event || 'pending' !== ($event['status'] ?? '')) {
			return;
		}
		$program = $this->store->get();
		// An event of a program that is not connected now never goes to the program of a new connect code.
		if (null === $program || (string) $program['id'] !== (string) ($event['program'] ?? '')) {
			$event = $this->finish($event, 'failed', 'program_removed');
		} else {
			$event = $this->attempt($order, $webhook_id, $event, $program);
		}
		$events[ $webhook_id ] = $event;
		$order->update_meta_data(EventQueue::META, $events);
		$order->save_meta_data();
	}

	/**
	 * @param array<string, mixed> $event
	 * @param array<string, mixed> $program
	 * @return array<string, mixed>
	 */
	private function attempt(\WC_Order $order, string $webhook_id, array $event, array $program): array {
		$event['attempts'] = (int) ($event['attempts'] ?? 0) + 1;
		$answer            = $this->post($program, $webhook_id, (string) $event['body']);
		$code              = $answer['code'];
		if (null !== $code && $code >= 200 && $code < 300) {
			Log::info('Event ' . $webhook_id . ' sent (' . $code . ').');
			return $this->finish($event, 'sent', (string) $code);
		}
		$retry = null === $code || 408 === $code || 429 === $code || $code >= 500;
		if (!$retry) {
			Log::error('Event ' . $webhook_id . ' failed. The program answered ' . $code . '.');
			return $this->finish($event, 'failed', (string) $code);
		}
		$delay = self::RETRY_DELAYS[ $event['attempts'] - 1 ] ?? null;
		if (null === $delay) {
			Log::error('Event ' . $webhook_id . ' failed after ' . $event['attempts'] . ' attempts.');
			return $this->finish($event, 'failed', 'retries_exhausted');
		}
		$event['last'] = $answer['error'] ?? (string) $code;
		Log::info('Event ' . $webhook_id . ' will retry in ' . $delay . ' seconds (' . $event['last'] . ').');
		if (function_exists('as_schedule_single_action')) {
			as_schedule_single_action(time() + $delay, EventQueue::HOOK, array($order->get_id(), $webhook_id), EventQueue::GROUP);
		}
		return $event;
	}

	/**
	 * @param array<string, mixed> $event
	 * @return array<string, mixed>
	 */
	private function finish(array $event, string $status, string $detail): array {
		$event['status'] = $status;
		$event['last']   = $detail;
		return $event;
	}

	/**
	 * Sign and POST a body once.
	 *
	 * @param array<string, mixed> $program
	 * @return array{code: int|null, error: string|null}
	 */
	public function post(array $program, string $webhook_id, string $body): array {
		$timestamp = (string) time();
		$response  = wp_remote_post(
			(string) $program['events_url'],
			array(
				'timeout' => 15,
				'headers' => array(
					'Content-Type'      => 'application/json',
					'webhook-id'        => $webhook_id,
					'webhook-timestamp' => $timestamp,
					'webhook-signature' => Signer::sign((string) $program['signing_secret'], $webhook_id, $timestamp, $body),
				),
				'body'    => $body,
			)
		);
		if (is_wp_error($response)) {
			return array('code' => null, 'error' => $response->get_error_message());
		}
		return array('code' => (int) wp_remote_retrieve_response_code($response), 'error' => null);
	}
}
