<?php

declare(strict_types=1);

namespace AffFast\WooCommerce\Tests;

use AffFast\WooCommerce\ProgramStore;
use AffFast\WooCommerce\Sender;
use AffFast\WooCommerce\Signer;
use PHPUnit\Framework\Attributes\DataProvider;

final class SenderTest extends TestCase {
	private const ID = 'wc_inst1_1001_created';

	private function pendingOrder(): \WC_Order {
		$this->storeProgram();
		$order = $this->order();
		$order->meta['_afffast_events'] = array(
			self::ID => array('program' => 'dpr_1', 'type' => 'order.created', 'amount' => '1.00', 'body' => '{"type":"order.created"}', 'attempts' => 0, 'status' => 'pending'),
		);
		return $order;
	}

	/** @return array<string, mixed> */
	private function event(\WC_Order $order): array {
		return $order->meta['_afffast_events'][ self::ID ];
	}

	private function dispatch(): void {
		(new Sender(new ProgramStore()))->handle(1001, self::ID);
	}

	public function test_a_202_marks_the_event_sent_and_signs_the_body(): void {
		$order = $this->pendingOrder();
		$this->answers[] = $this->reply(202);

		$this->dispatch();

		$this->assertSame('sent', $this->event($order)['status']);
		$this->assertSame(1, $this->event($order)['attempts']);
		$this->assertSame(array(), $this->actions);
		$post    = $this->posts[0];
		$headers = $post['args']['headers'];
		$this->assertSame('https://api.test/direct/dpr_1/events', $post['url']);
		$this->assertSame(15, $post['args']['timeout']);
		$this->assertSame(self::ID, $headers['webhook-id']);
		$this->assertSame(Signer::sign(self::SECRET, self::ID, $headers['webhook-timestamp'], '{"type":"order.created"}'), $headers['webhook-signature']);
	}

	/** @return array<string, array{int}> */
	public static function retryable(): array {
		return array('503' => array(503), '500' => array(500), '429' => array(429), '408' => array(408));
	}

	#[DataProvider('retryable')]
	public function test_a_retryable_answer_schedules_the_first_delay(int $code): void {
		$order = $this->pendingOrder();
		$this->answers[] = $this->reply($code);
		$before = time();

		$this->dispatch();

		$this->assertSame('pending', $this->event($order)['status']);
		$this->assertCount(1, $this->actions);
		$this->assertSame(array(1001, self::ID), $this->actions[0]['args']);
		$this->assertEqualsWithDelta($before + 60, $this->actions[0]['at'], 5);
	}

	public function test_the_delays_grow_with_each_attempt_and_the_event_fails_after_the_last(): void {
		$order = $this->pendingOrder();
		$ats   = array();
		for ($i = 0; $i < 8; $i++) {
			$this->answers[] = new \WP_Error('http_request_failed', 'timeout');
			$this->actions   = array();
			$this->dispatch();
			$ats[] = $this->actions[0]['at'] ?? null;
		}

		$this->assertSame(array(60, 300, 1800, 7200, 21600, 43200, 86400), Sender::RETRY_DELAYS);
		foreach (Sender::RETRY_DELAYS as $i => $delay) {
			$this->assertEqualsWithDelta(time() + $delay, $ats[ $i ], 5);
		}
		$this->assertNull($ats[7]);
		$this->assertSame('failed', $this->event($order)['status']);
		$this->assertSame('retries_exhausted', $this->event($order)['last']);
		$this->assertSame(8, $this->event($order)['attempts']);
	}

	public function test_a_retry_signs_again_with_the_same_webhook_id(): void {
		$this->pendingOrder();
		$this->answers = array($this->reply(503), $this->reply(202));

		$this->dispatch();
		$this->dispatch();

		$this->assertSame(self::ID, $this->posts[0]['args']['headers']['webhook-id']);
		$this->assertSame(self::ID, $this->posts[1]['args']['headers']['webhook-id']);
		$this->assertSame($this->posts[0]['args']['body'], $this->posts[1]['args']['body']);
	}

	/** @return array<string, array{int}> */
	public static function final_errors(): array {
		return array('400' => array(400), '401' => array(401), '422' => array(422));
	}

	#[DataProvider('final_errors')]
	public function test_another_4xx_stops_the_event_with_its_code(int $code): void {
		$order = $this->pendingOrder();
		$this->answers[] = $this->reply($code);

		$this->dispatch();

		$this->assertSame('failed', $this->event($order)['status']);
		$this->assertSame((string) $code, $this->event($order)['last']);
		$this->assertSame(array(), $this->actions);
	}

	public function test_a_sent_or_failed_event_or_an_unknown_one_is_not_sent_again(): void {
		$order = $this->pendingOrder();
		$order->meta['_afffast_events'][ self::ID ]['status'] = 'sent';

		$this->dispatch();
		(new Sender(new ProgramStore()))->handle(1001, 'wc_inst1_1001_other');
		(new Sender(new ProgramStore()))->handle(999, self::ID);

		$this->assertSame(array(), $this->posts);
	}

	public function test_an_event_of_a_program_that_is_not_connected_now_fails_without_a_request(): void {
		foreach (array('disconnected' => null, 'another program' => 'dpr_2') as $label => $now) {
			$this->posts = array();
			$order       = $this->pendingOrder();
			if (null === $now) {
				unset($this->options['afffast_program']);
			} else {
				$this->storeProgram(array('id' => $now));
			}

			$this->dispatch();

			$this->assertSame('program_removed', $this->event($order)['last'], $label);
			$this->assertSame(array(), $this->posts, $label);
		}
	}
}
