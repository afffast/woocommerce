<?php

declare(strict_types=1);

namespace AffFast\WooCommerce\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;

abstract class TestCase extends PHPUnitTestCase {
	use MockeryPHPUnitIntegration;

	public const SECRET = 'whsec_dGVzdC1zZWNyZXQtZm9yLWRpcmVjdC1wcm9ncmFtcyE=';
	public const KEY    = 'K3fQ9xZa';
	public const CLICK  = 'K3fQ9xZa-0VxQm3a8KfZ2';
	/** A click value with the key of a membership: the plugin does not know this key. */
	public const MEMBER_CLICK = 'Mb7Pq2Wn-AAAABBBBCCCC';
	public const SALT   = 'c2FsdC1vZi10aGUtc2hvcC1mb3ItdGhlLWN1c3RvbWVyLXJlZg==';

	/** @var array<string, mixed> */
	protected array $options = array();
	/** @var array<string, bool> The autoload flag of each option that update_option wrote. */
	protected array $autoload = array();
	/** @var list<array{hook: string, args: array<int, mixed>, at: int|null}> */
	protected array $actions = array();
	/** @var list<array{url: string, args: array<string, mixed>}> */
	protected array $posts = array();
	/** @var list<mixed> The answers of wp_remote_post, first in, first out. */
	protected array $answers = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		\WC_Registry::$orders = array();
		$_COOKIE              = array();

		Functions\stubs(
			array(
				'wp_json_encode'  => static fn($v) => json_encode($v),
				'wp_parse_url'    => static fn($u, $c = -1) => parse_url($u, $c),
				'wp_unslash'      => static fn($v) => $v,
				'sanitize_text_field' => static fn($v) => trim((string) $v),
				'esc_url_raw'     => static fn($v) => $v,
				'is_ssl'          => true,
				'home_url'        => 'https://shop.test',
				'wc_get_price_decimals' => 2,
				'wc_format_decimal' => static fn($v, $d) => number_format((float) $v, (int) $d, '.', ''),
				'wc_get_order'    => static fn($id) => \WC_Registry::$orders[ (int) $id ] ?? false,
				// The orders with each meta of a meta query, as IDs. Only the arguments that the plugin uses.
				'wc_get_orders'   => static function (array $args): array {
					$ids = array();
					foreach (\WC_Registry::$orders as $id => $order) {
						$match = true;
						foreach ($args['meta_query'] ?? array() as $clause) {
							$match = $match && ($order->meta[ $clause['key'] ] ?? null) === $clause['value'];
						}
						if ($match) {
							$ids[] = $id;
						}
					}
					return array_slice($ids, 0, (int) ($args['limit'] ?? 10));
				},
				'is_wp_error'     => static fn($v) => $v instanceof \WP_Error,
				'wp_remote_retrieve_response_code' => static fn($r) => $r['response']['code'] ?? '',
				'wp_remote_retrieve_body' => static fn($r) => $r['body'] ?? '',
			)
		);
		Functions\when('get_option')->alias(fn(string $name, $default = false) => $this->options[ $name ] ?? $default);
		Functions\when('update_option')->alias(
			function (string $name, $value, $autoload = null): bool {
				$this->options[ $name ]  = $value;
				$this->autoload[ $name ] = (bool) $autoload;
				return true;
			}
		);
		Functions\when('as_enqueue_async_action')->alias(
			function (string $hook, array $args = array(), string $group = ''): int {
				$this->actions[] = array('hook' => $hook, 'args' => $args, 'at' => null);
				return 1;
			}
		);
		Functions\when('as_schedule_single_action')->alias(
			function (int $at, string $hook, array $args = array(), string $group = ''): int {
				$this->actions[] = array('hook' => $hook, 'args' => $args, 'at' => $at);
				return 1;
			}
		);
		Functions\when('wp_remote_post')->alias(
			function (string $url, array $args) {
				$this->posts[] = array('url' => $url, 'args' => $args);
				return array_shift($this->answers) ?? $this->reply(202);
			}
		);
		$logger = \Mockery::mock();
		$logger->shouldReceive('log')->zeroOrMoreTimes();
		Functions\when('wc_get_logger')->justReturn($logger);
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/** @return array{response: array{code: int}, body: string} */
	protected function reply(int $code, string $body = '{}'): array {
		return array('response' => array('code' => $code), 'body' => $body);
	}

	/** @return array<string, mixed> */
	protected function program(array $override = array()): array {
		return $override + array(
			'id'               => 'dpr_1',
			'name'             => 'Winter shop',
			'key'              => self::KEY,
			'events_url'       => 'https://api.test/direct/dpr_1/events',
			'click_param'      => 'afclick',
			'attribution_days' => 30,
			'currency'         => 'EUR',
			'signing_secret'   => self::SECRET,
			'other_channel_params' => array('gclid', 'utm_medium=affiliate'),
			'connected_at'     => '2026-12-10T12:00:00Z',
		);
	}

	protected function storeProgram(array $override = array()): void {
		$this->options['afffast_program']       = $this->program($override);
		$this->options['afffast_install_id']    = 'inst1';
		$this->options['afffast_customer_salt'] = self::SALT;
	}

	/** An order with a click, registered for wc_get_order. An empty click gives an order without a click. */
	protected function order(int $id = 1001, string $click = self::CLICK): \WC_Order {
		$order = new \WC_Order($id);
		if ('' !== $click) {
			$order->meta['_afffast_click'] = $click;
		}
		\WC_Registry::$orders[ $id ]   = $order;
		return $order;
	}
}
