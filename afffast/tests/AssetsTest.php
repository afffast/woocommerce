<?php

declare(strict_types=1);

namespace AffFast\WooCommerce\Tests;

use AffFast\WooCommerce\Assets;
use AffFast\WooCommerce\ProgramStore;
use Brain\Monkey\Functions;

final class AssetsTest extends TestCase {
	public function test_the_script_loads_only_when_a_program_is_connected(): void {
		Functions\expect('wp_enqueue_script')->never();

		(new Assets(new ProgramStore()))->enqueue();
	}

	public function test_the_script_gets_the_click_param_and_the_other_channels_and_no_nonce(): void {
		$this->storeProgram();
		Functions\when('plugins_url')->justReturn('https://shop.test/wp-content/plugins/afffast/assets/afffast-click.js');
		Functions\when('rest_url')->justReturn('https://shop.test/wp-json/afffast/v1/click');
		Functions\expect('wp_enqueue_script')
			->once()
			->with('afffast-click', \Mockery::type('string'), array(), '0.0.0-test', array('strategy' => 'defer', 'in_footer' => true));
		Functions\expect('wp_add_inline_script')
			->once()
			->with(
				'afffast-click',
				'window.afffastClick={"restUrl":"https:\/\/shop.test\/wp-json\/afffast\/v1\/click","param":"afclick","otherParams":["gclid","utm_medium=affiliate"]};',
				'before'
			);

		(new Assets(new ProgramStore()))->enqueue();
	}
}
