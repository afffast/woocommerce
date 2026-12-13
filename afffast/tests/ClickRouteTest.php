<?php

declare(strict_types=1);

namespace AffFast\WooCommerce\Tests;

use AffFast\WooCommerce\ClickCookie;
use AffFast\WooCommerce\ClickRoute;
use AffFast\WooCommerce\ProgramStore;
use PHPUnit\Framework\Attributes\DataProvider;

final class ClickRouteTest extends TestCase {
	/** @var list<array{string, string, array<string, mixed>}> */
	private array $cookies = array();

	private function route(bool $connected = true): ClickRoute {
		if ($connected) {
			$this->storeProgram(array('attribution_days' => 30));
		}
		$writer = function (string $name, string $value, array $options): bool {
			$this->cookies[] = array($name, $value, $options);
			return true;
		};
		return new ClickRoute(new ProgramStore(), new ClickCookie($writer));
	}

	public function test_a_click_value_of_a_membership_sets_the_cookie_and_answers_204(): void {
		$before   = time();
		$response = $this->route()->handle(new \WP_REST_Request(array('origin' => 'https://shop.test', 'sec_fetch_site' => 'same-origin'), array('value' => self::MEMBER_CLICK)));

		$this->assertInstanceOf(\WP_REST_Response::class, $response);
		$this->assertSame(204, $response->status);
		[$name, $value, $options] = $this->cookies[0];
		$this->assertSame('afffast_click', $name);
		$this->assertSame(self::MEMBER_CLICK, $value);
		$this->assertEqualsWithDelta($before + 30 * 86400, $options['expires'], 5);
		$this->assertSame('/', $options['path']);
		$this->assertSame('shop.test', $options['domain']);
		$this->assertTrue($options['secure']);
		$this->assertTrue($options['httponly']);
		$this->assertSame('Lax', $options['samesite']);
	}

	public function test_a_visit_from_another_paid_channel_replaces_the_click_value(): void {
		$route = $this->route();
		$route->handle(new \WP_REST_Request(array(), array('value' => self::MEMBER_CLICK)));

		$response = $route->handle(new \WP_REST_Request(array(), array('channel' => 'other')));

		$this->assertSame(204, $response->status);
		$this->assertSame(array('afffast_click', 'other'), array($this->cookies[1][0], $this->cookies[1][1]));
		$this->assertEqualsWithDelta(time() + 30 * 86400, $this->cookies[1][2]['expires'], 5);
		$this->assertSame('other', (new ClickCookie())->read());
	}

	/** @return array<string, array{\WP_REST_Request, int}> */
	public static function refused(): array {
		return array(
			'bad shape'            => array(new \WP_REST_Request(array(), array('value' => 'K3fQ9xZa-short')), 400),
			'key of 7 characters'  => array(new \WP_REST_Request(array(), array('value' => 'K3fQ9xZ-0VxQm3a8KfZ2')), 400),
			'unknown channel'      => array(new \WP_REST_Request(array(), array('channel' => 'affiliate')), 400),
			'no value'             => array(new \WP_REST_Request(array(), array('other' => 'x')), 400),
			'cross-site origin'    => array(new \WP_REST_Request(array('origin' => 'https://evil.test'), array('value' => self::CLICK)), 403),
			'origin null'          => array(new \WP_REST_Request(array('origin' => 'null'), array('value' => self::CLICK)), 403),
			'sec-fetch cross-site' => array(new \WP_REST_Request(array('sec_fetch_site' => 'cross-site'), array('value' => self::CLICK)), 403),
			'no JSON type'         => array(new \WP_REST_Request(array(), array('value' => self::CLICK), 'text/plain'), 415),
			'no content type'      => array(new \WP_REST_Request(array(), array('value' => self::CLICK), null), 415),
		);
	}

	#[DataProvider('refused')]
	public function test_a_bad_request_is_refused_and_sets_no_cookie(\WP_REST_Request $request, int $status): void {
		$response = $this->route()->handle($request);

		$this->assertInstanceOf(\WP_Error::class, $response);
		$this->assertSame($status, $response->data['status']);
		$this->assertSame(array(), $this->cookies);
	}

	public function test_a_shop_with_no_program_sets_no_cookie(): void {
		$response = $this->route(false)->handle(new \WP_REST_Request(array(), array('value' => self::CLICK)));

		$this->assertInstanceOf(\WP_Error::class, $response);
		$this->assertSame(409, $response->data['status']);
		$this->assertSame(array(), $this->cookies);
	}

	public function test_the_last_click_wins(): void {
		$route = $this->route();
		$route->handle(new \WP_REST_Request(array(), array('value' => self::CLICK)));
		$route->handle(new \WP_REST_Request(array(), array('value' => self::MEMBER_CLICK)));

		$this->assertSame(self::MEMBER_CLICK, $this->cookies[1][1]);
		$this->assertSame(self::MEMBER_CLICK, $_COOKIE['afffast_click']);
	}

	public function test_it_registers_a_public_post_route(): void {
		\Brain\Monkey\Functions\expect('register_rest_route')
			->once()
			->with('afffast/v1', '/click', \Mockery::on(static fn(array $a): bool => 'POST' === $a['methods'] && '__return_true' === $a['permission_callback']));

		$this->route()->register();
	}
}
