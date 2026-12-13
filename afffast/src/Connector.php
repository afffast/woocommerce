<?php
/**
 * Exchanges a connect code for the program of the shop. POST <API base>/direct/connect with {"code": "dpc_..."}.
 * The shop has one program. A new code replaces it.
 *
 * @package AffFast\WooCommerce
 */

declare(strict_types=1);

namespace AffFast\WooCommerce;

final class Connector {
	public const DEFAULT_BASE = 'https://api.afffast.com';

	public function __construct(private ProgramStore $store, private string $base) {}

	/** The constant AFFFAST_API_BASE overrides the base (tests and the local stack). */
	public static function default_base(): string {
		return defined('AFFFAST_API_BASE') ? (string) constant('AFFFAST_API_BASE') : self::DEFAULT_BASE;
	}

	/** @return array{ok: bool, message: string} */
	public function connect(string $code): array {
		$code = trim($code);
		if (1 !== preg_match('/^dpc_\S{4,200}$/', $code)) {
			return $this->fail('Enter a connect code. It starts with dpc_.');
		}
		$response = wp_remote_post(
			rtrim($this->base, '/') . '/direct/connect',
			array(
				'timeout' => 15,
				'headers' => array('Content-Type' => 'application/json'),
				'body'    => (string) wp_json_encode(array('code' => $code)),
			)
		);
		if (is_wp_error($response)) {
			Log::error('The connect request failed: ' . $response->get_error_message());
			return $this->fail('AffFast did not answer. Check the connection of your server and try again.');
		}
		$status = (int) wp_remote_retrieve_response_code($response);
		if (401 === $status) {
			return $this->fail('The connect code is not valid. A code works one time. Make a new code in AffFast.');
		}
		if (429 === $status) {
			return $this->fail('Too many tries. Wait one minute and try again.');
		}
		if (200 !== $status) {
			Log::error('The connect request got the status ' . $status . '.');
			return $this->fail('AffFast gave an error (status ' . $status . '). Try again later.');
		}
		$program = self::parse(json_decode((string) wp_remote_retrieve_body($response), true));
		if (null === $program) {
			Log::error('The connect answer has an unexpected shape.');
			return $this->fail('The answer of AffFast is not valid. Update the plugin and try again.');
		}
		$this->store->save($program);
		return array('ok' => true, 'message' => 'Connected to the program ' . $program['name'] . '.');
	}

	/** @return array{ok: bool, message: string} */
	private function fail(string $message): array {
		return array('ok' => false, 'message' => $message);
	}

	/**
	 * @param mixed $data The decoded answer.
	 * @return array<string, mixed>|null The program to store, or null when the answer is not valid.
	 */
	private static function parse($data): ?array {
		if (!is_array($data) || 'direct_connection' !== ($data['object'] ?? null)) {
			return null;
		}
		$text = static fn(string $field): string => is_string($data[ $field ] ?? null) ? $data[ $field ] : '';
		$days   = $data['attribution_days'] ?? null;
		$others = self::other_channel_params($data['other_channel_params'] ?? null);
		$valid  = 1 === preg_match('/^[0-9A-Za-z]{8}$/', $text('key'))
			&& 1 === preg_match('/^[a-z][a-z0-9_]{1,31}$/', $text('click_param'))
			&& 1 === preg_match('~^https?://~', $text('events_url'))
			&& 1 === preg_match('/^[A-Za-z]{3}$/', $text('currency'))
			&& 0 === strpos($text('signing_secret'), 'whsec_')
			&& '' !== $text('direct_program')
			&& is_int($days) && $days > 0
			&& null !== $others;
		if (!$valid) {
			return null;
		}
		return array(
			'id'               => $text('direct_program'),
			'name'             => sanitize_text_field($text('name')),
			'key'              => $text('key'),
			'events_url'       => esc_url_raw($text('events_url')),
			'click_param'      => $text('click_param'),
			'attribution_days' => $days,
			'currency'         => strtoupper($text('currency')),
			'signing_secret'   => $text('signing_secret'),
			'other_channel_params' => $others,
			'connected_at'     => gmdate('Y-m-d\TH:i:s\Z'),
		);
	}

	/**
	 * The parameters of other paid channels: a list of texts of 1 to 100 characters, as the API keeps them. An entry is a
	 * name ("gclid") or a name and a value ("utm_medium=affiliate").
	 *
	 * @param mixed $value
	 * @return list<string>|null Null when the value is not valid.
	 */
	private static function other_channel_params($value): ?array {
		if (!is_array($value) || !array_is_list($value)) {
			return null;
		}
		foreach ($value as $entry) {
			if (!is_string($entry) || '' === $entry || strlen($entry) > 100) {
				return null;
			}
		}
		return $value;
	}
}
