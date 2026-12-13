<?php

declare(strict_types=1);

namespace AffFast\WooCommerce\Tests;

use AffFast\WooCommerce\Signer;

final class SignerTest extends TestCase {
	public function test_signature_matches_the_shared_vector(): void {
		// The public repo has a copy of the shared vector in tests/fixtures. The monorepo has the source.
		$path = __DIR__ . '/fixtures/signing-vector.json';
		if (!is_file($path)) {
			$path = dirname(__DIR__, 4) . '/testdata/direct/signing-vector.json';
		}
		$vector = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

		$signature = Signer::sign($vector['secret'], $vector['id'], $vector['timestamp'], $vector['body']);

		$this->assertSame($vector['signature'], $signature);
	}

	public function test_a_secret_that_is_not_base64_gives_no_signature(): void {
		$this->assertSame('', Signer::sign('whsec_!!!', 'id', '1', 'body'));
		$this->assertSame('', Signer::sign('whsec_', 'id', '1', 'body'));
	}
}
