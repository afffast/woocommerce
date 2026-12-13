<?php
/**
 * Small stand-ins for the WordPress and WooCommerce classes that the plugin uses.
 * They keep state in memory, so a test can check what the plugin did.
 */

declare(strict_types=1);

class WP_Error {
	/** @param array<string, mixed> $data */
	public function __construct(public string $code = '', public string $message = '', public array $data = array()) {}

	public function get_error_message(): string {
		return $this->message;
	}
}

class WP_REST_Response {
	public function __construct(public mixed $data = null, public int $status = 200) {}
}

class WP_REST_Request {
	/**
	 * @param array<string, string> $headers Lower case names with underscores, as WordPress normalizes them.
	 * @param array<string, mixed>|null $json
	 */
	public function __construct(public array $headers = array(), public ?array $json = null, public ?string $content_type = 'application/json') {}

	public function get_header(string $name): ?string {
		return $this->headers[ strtolower(str_replace('-', '_', $name)) ] ?? null;
	}

	/** @return array{value: string}|null */
	public function get_content_type(): ?array {
		return null === $this->content_type ? null : array('value' => $this->content_type);
	}

	/** @return array<string, mixed>|null */
	public function get_json_params(): ?array {
		return $this->json;
	}
}

class WC_Order_Item_Product {
	public function __construct(private int $product_id, private ?string $sku, private int $qty, private float $total) {}

	public function get_product(): ?object {
		$sku = $this->sku;
		return new class($sku) {
			public function __construct(private ?string $sku) {}

			public function get_sku(): string {
				return (string) $this->sku;
			}
		};
	}

	public function get_product_id(): int {
		return $this->product_id;
	}

	public function get_quantity(): int {
		return $this->qty;
	}

	public function get_total(): float {
		return $this->total;
	}
}

abstract class WC_Abstract_Order {
	/** @var array<string, mixed> */
	public array $meta = array();
	public int $saves = 0;
	public int $meta_saves = 0;
	/** @var list<WC_Order_Item_Product> */
	public array $items = array();
	/** @var list<string> */
	public array $coupons = array();
	public string $currency = 'EUR';
	public float $total = 0.0;
	public int $created = 1796904000;
	public string $billing_email = '';
	public int $customer_id = 0;

	public function __construct(public int $id = 1) {}

	public function get_id(): int {
		return $this->id;
	}

	public function get_meta(string $key, bool $single = true): mixed {
		return $this->meta[ $key ] ?? '';
	}

	public function update_meta_data(string $key, mixed $value): void {
		$this->meta[ $key ] = $value;
	}

	public function save(): int {
		++$this->saves;
		return $this->id;
	}

	public function save_meta_data(): void {
		++$this->meta_saves;
	}

	/** @return list<WC_Order_Item_Product> */
	public function get_items(): array {
		return $this->items;
	}

	public function get_currency(): string {
		return $this->currency;
	}

	/** @return list<string> */
	public function get_coupon_codes(): array {
		return $this->coupons;
	}

	public function get_total(): float {
		return $this->total;
	}

	public function get_billing_email(): string {
		return $this->billing_email;
	}

	public function get_customer_id(): int {
		return $this->customer_id;
	}

	public function get_date_created(): DateTimeImmutable {
		return new DateTimeImmutable('@' . $this->created);
	}
}

class WC_Order extends WC_Abstract_Order {}

class WC_Order_Refund extends WC_Abstract_Order {}

/** The orders that wc_get_order finds. */
final class WC_Registry {
	/** @var array<int, WC_Abstract_Order> */
	public static array $orders = array();
}
