<?php

declare(strict_types=1);

namespace AffFast\WooCommerce\Tests;

use AffFast\WooCommerce\Connector;
use AffFast\WooCommerce\ProgramStore;

final class ConnectorTest extends TestCase {
	private function connector(): Connector {
		return new Connector(new ProgramStore(), 'https://api.test/');
	}

	private function answer(array $override = array()): string {
		return (string) json_encode(
			$override + array(
				'object'               => 'direct_connection',
				'direct_program'       => 'dpr_1',
				'name'                 => 'Winter shop',
				'key'                  => 'K3fQ9xZa',
				'events_url'           => 'https://api.test/direct/dpr_1/events',
				'click_param'          => 'afclick',
				'attribution_days'     => 30,
				'currency'             => 'EUR',
				'signing_secret'       => self::SECRET,
				'other_channel_params' => array('awc', 'gclid', 'utm_medium=affiliate'),
			)
		);
	}

	public function test_a_200_stores_the_one_program_without_autoload(): void {
		$this->answers[] = $this->reply(200, $this->answer());

		$result = $this->connector()->connect(' dpc_abc12345 ');

		$this->assertTrue($result['ok']);
		$this->assertSame('https://api.test/direct/connect', $this->posts[0]['url']);
		$this->assertSame(15, $this->posts[0]['args']['timeout']);
		$this->assertSame('{"code":"dpc_abc12345"}', $this->posts[0]['args']['body']);
		$stored = $this->options['afffast_program'];
		$this->assertSame('dpr_1', $stored['id']);
		$this->assertSame(self::SECRET, $stored['signing_secret']);
		$this->assertSame('K3fQ9xZa', $stored['key']);
		$this->assertSame(30, $stored['attribution_days']);
		$this->assertSame(array('awc', 'gclid', 'utm_medium=affiliate'), $stored['other_channel_params']);
		$this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $stored['connected_at']);
		$this->assertFalse($this->autoload['afffast_program']);
	}

	public function test_a_new_code_replaces_the_connected_program(): void {
		$this->storeProgram(array('id' => 'dpr_old', 'name' => 'Old shop', 'attribution_days' => 7));
		$this->answers[] = $this->reply(200, $this->answer(array('name' => 'New name', 'other_channel_params' => array())));

		$this->connector()->connect('dpc_abc12345');

		$this->assertSame('dpr_1', $this->options['afffast_program']['id']);
		$this->assertSame('New name', $this->options['afffast_program']['name']);
		$this->assertSame(30, $this->options['afffast_program']['attribution_days']);
		$this->assertSame(array(), $this->options['afffast_program']['other_channel_params']);
	}

	public function test_a_401_shows_an_error_and_keeps_the_connected_program(): void {
		$this->storeProgram(array('id' => 'dpr_old'));
		$this->answers[] = $this->reply(401, '{"error":{"code":"connect_code_invalid"}}');

		$result = $this->connector()->connect('dpc_abc12345');

		$this->assertFalse($result['ok']);
		$this->assertStringContainsString('not valid', $result['message']);
		$this->assertSame('dpr_old', $this->options['afffast_program']['id']);
	}

	public function test_other_failures_show_an_error_and_store_nothing(): void {
		$bad = array(
			'429'                       => $this->reply(429),
			'500'                       => $this->reply(500),
			'network error'             => new \WP_Error('http_request_failed', 'timeout'),
			'not JSON'                  => $this->reply(200, 'oops'),
			'secret is not whsec'       => $this->reply(200, $this->answer(array('signing_secret' => 'abc'))),
			'bad click param'           => $this->reply(200, $this->answer(array('click_param' => 'Bad Param'))),
			'bad key'                   => $this->reply(200, $this->answer(array('key' => 'a-b'))),
			'key of 7 characters'       => $this->reply(200, $this->answer(array('key' => 'K3fQ9xZ'))),
			'no other channel list'     => $this->reply(200, $this->answer(array('other_channel_params' => null))),
			'other channel not text'    => $this->reply(200, $this->answer(array('other_channel_params' => array(12)))),
			'other channel too long'    => $this->reply(200, $this->answer(array('other_channel_params' => array(str_repeat('a', 101))))),
		);
		foreach ($bad as $label => $answer) {
			$this->answers[] = $answer;
			$result          = $this->connector()->connect('dpc_abc12345');
			$this->assertFalse($result['ok'], (string) $label);
		}
		$this->assertArrayNotHasKey('afffast_program', $this->options);
	}

	public function test_a_code_with_a_wrong_shape_makes_no_request(): void {
		$this->assertFalse($this->connector()->connect('')['ok']);
		$this->assertFalse($this->connector()->connect('abc')['ok']);
		$this->assertSame(array(), $this->posts);
	}

	public function test_the_default_base_is_the_api_host(): void {
		$this->assertSame('https://api.afffast.com', Connector::default_base());
	}
}
