<?php
/**
 * The capture script. It loads on the front end only when the shop has a program.
 * It gets the click parameter and the parameters of the other paid channels.
 *
 * @package AffFast\WooCommerce
 */

declare(strict_types=1);

namespace AffFast\WooCommerce;

final class Assets {
	public const HANDLE = 'afffast-click';

	public function __construct(private ProgramStore $store) {}

	public function enqueue(): void {
		$program = $this->store->get();
		if (null === $program) {
			return;
		}
		wp_enqueue_script(
			self::HANDLE,
			plugins_url('assets/afffast-click.js', AFFFAST_WC_FILE),
			array(),
			AFFFAST_WC_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		// No nonce: a page cache can keep an old nonce. The route checks the origin instead.
		$config = array(
			'restUrl'     => rest_url('afffast/v1/click'),
			'param'       => (string) $program['click_param'],
			'otherParams' => array_values((array) $program['other_channel_params']),
		);
		wp_add_inline_script(self::HANDLE, 'window.afffastClick=' . wp_json_encode($config) . ';', 'before');
	}
}
