<?php

declare(strict_types=1);

namespace AffFast\WooCommerce\Tests;

use AffFast\WooCommerce\ProgramStore;
use AffFast\WooCommerce\Sender;
use AffFast\WooCommerce\Signer;
use AffFast\WooCommerce\TestEvent;

final class TestEventTest extends TestCase {
	public function test_the_test_event_is_a_signed_test_order_with_a_click_of_the_program(): void {
		$this->storeProgram();
		$this->answers[] = $this->reply(202);
		$store           = new ProgramStore();

		$result = (new TestEvent($store, new Sender($store)))->send();

		$this->assertTrue($result['ok']);
		$this->assertStringContainsString('202', $result['message']);
		$post = $this->posts[0];
		$body = json_decode($post['args']['body'], true);
		$this->assertSame('order.created', $body['type']);
		$this->assertTrue($body['data']['test']);
		$this->assertMatchesRegularExpression('/^test-\d+$/', $body['data']['order_id']);
		$this->assertMatchesRegularExpression('/^K3fQ9xZa-[0-9A-Za-z]{12}$/', $body['data']['click_id']);
		$headers = $post['args']['headers'];
		$this->assertSame(Signer::sign(self::SECRET, $headers['webhook-id'], $headers['webhook-timestamp'], $post['args']['body']), $headers['webhook-signature']);
	}

	public function test_an_error_answer_and_no_program_show_a_message(): void {
		$this->storeProgram();
		$store         = new ProgramStore();
		$test          = new TestEvent($store, new Sender($store));
		$this->answers = array($this->reply(401), new \WP_Error('http_request_failed', 'timeout'));

		$this->assertStringContainsString('401', $test->send()['message']);
		$this->assertStringContainsString('timeout', $test->send()['message']);
		unset($this->options['afffast_program']);
		$this->assertFalse($test->send()['ok']);
	}
}
