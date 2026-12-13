<?php
/**
 * The test event of the settings page: an order.created with "test": true. The outcome in AffFast is "test".
 *
 * @package AffFast\WooCommerce
 */

declare(strict_types=1);

namespace AffFast\WooCommerce;

final class TestEvent {
	public function __construct(private ProgramStore $store, private Sender $sender) {}

	/**
	 * @return array{ok: bool, message: string}
	 */
	public function send(): array {
		$program = $this->store->get();
		if (null === $program) {
			return array('ok' => false, 'message' => 'The program is not connected.');
		}
		$now  = time();
		$body = (string) wp_json_encode(
			array(
				'type' => 'order.created',
				'data' => array(
					'order_id'    => 'test-' . $now,
					'click_id'    => $program['key'] . '-' . ProgramStore::random_base62(12),
					'occurred_at' => gmdate('Y-m-d\TH:i:s\Z', $now),
					'currency'    => $program['currency'],
					'amount'      => OrderEvents::money(10.0),
					'test'        => true,
				),
			)
		);
		$id     = 'wc_' . $this->store->install_id() . '_test_' . $now;
		$answer = $this->sender->post($program, $id, $body);
		if (null === $answer['code']) {
			return array('ok' => false, 'message' => 'The test event failed: ' . (string) $answer['error']);
		}
		$ok = $answer['code'] >= 200 && $answer['code'] < 300;
		return array(
			'ok'      => $ok,
			'message' => 'The test event got the HTTP answer ' . $answer['code'] . ( $ok ? '. AffFast shows it with the outcome "test".' : '.' ),
		);
	}
}
