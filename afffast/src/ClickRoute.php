<?php
/**
 * The REST route POST /wp-json/afffast/v1/click. The script of the page sends the click value here.
 * A page cache answers the landing page without PHP. A POST is never cached, so PHP sees the value.
 * The body is {"value": "<click value>"}, or {"channel": "other"} after a visit from another paid channel.
 *
 * @package AffFast\WooCommerce
 */

declare(strict_types=1);

namespace AffFast\WooCommerce;

final class ClickRoute {
	public function __construct(private ProgramStore $store, private ClickCookie $cookie) {}

	public function register(): void {
		register_rest_route(
			'afffast/v1',
			'/click',
			array(
				'methods'             => 'POST',
				'callback'            => array($this, 'handle'),
				'permission_callback' => '__return_true',
			)
		);
	}

	/** @return \WP_REST_Response|\WP_Error */
	public function handle(\WP_REST_Request $request) {
		$type = $request->get_content_type();
		if (!is_array($type) || 'application/json' !== ($type['value'] ?? '')) {
			return new \WP_Error('afffast_content_type', 'The content type must be application/json.', array('status' => 415));
		}
		if (!$this->is_same_site($request)) {
			return new \WP_Error('afffast_forbidden', 'A request from a different site is not allowed.', array('status' => 403));
		}
		$program = $this->store->get();
		if (null === $program) {
			return new \WP_Error('afffast_not_connected', 'The shop has no AffFast program.', array('status' => 409));
		}
		$value = self::value_of($request->get_json_params());
		if ('' === $value) {
			return new \WP_Error('afffast_invalid_value', 'The click value is not valid.', array('status' => 400));
		}
		// The last visit wins: a new click value or "other" replaces the old cookie.
		$this->cookie->set($value, (int) $program['attribution_days']);
		return new \WP_REST_Response(null, 204);
	}

	/**
	 * @param mixed $json The decoded body.
	 * @return string A valid click value, "other", or an empty text.
	 */
	private static function value_of($json): string {
		if (!is_array($json)) {
			return '';
		}
		if (ClickCookie::OTHER === ($json['channel'] ?? null)) {
			return ClickCookie::OTHER;
		}
		$value = $json['value'] ?? null;
		return is_string($value) && Click::is_valid($value) ? $value : '';
	}

	/** A different site must not set the click cookie of this shop. */
	private function is_same_site(\WP_REST_Request $request): bool {
		if ('cross-site' === strtolower((string) $request->get_header('sec_fetch_site'))) {
			return false;
		}
		$origin = (string) $request->get_header('origin');
		if ('' === $origin) {
			return true;
		}
		$origin_host = wp_parse_url($origin, PHP_URL_HOST);
		$home_host   = wp_parse_url(home_url(), PHP_URL_HOST);
		return is_string($origin_host) && is_string($home_host) && strtolower($origin_host) === strtolower($home_host);
	}
}
