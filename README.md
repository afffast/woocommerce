<p align="center">
  <a href="https://afffast.com">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="https://www.afffast.com/brand/afffast-logo-dark.svg">
      <img src="https://www.afffast.com/brand/afffast-logo.svg" alt="AffFast" width="260" height="60">
    </picture>
  </a>
</p>

<h1 align="center">AffFast for WooCommerce</h1>

<p align="center">
  Run your affiliate program on AffFast. The plugin sends your WooCommerce orders to AffFast, so your publishers get their commission.
</p>

<p align="center">
  <a href="https://github.com/afffast/woocommerce/actions/workflows/ci.yml"><img src="https://github.com/afffast/woocommerce/actions/workflows/ci.yml/badge.svg" alt="CI"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-GPL--2.0--or--later-107a5a" alt="GPL-2.0-or-later"></a>
  <img src="https://img.shields.io/badge/PHP-8.1%2B-107a5a" alt="PHP 8.1 or later">
  <img src="https://img.shields.io/badge/WooCommerce-8.2%2B-107a5a" alt="WooCommerce 8.2 or later">
</p>

<p align="center">
  <a href="https://docs.afffast.com/docs/run-a-program/woocommerce"><b>Docs</b></a> ·
  <a href="https://github.com/afffast/woocommerce/releases/latest">Download</a> ·
  <a href="https://afffast.com">Website</a>
</p>

---

<p align="center"><img src="wordpress-org/banner-1544x500.png" alt="AffFast for WooCommerce" width="772"></p>

## What it does

- **One connect code.** Enter the code from your AffFast program. The plugin does the rest.
- **First-party attribution.** It keeps the AffFast click of a visitor in a first-party cookie for the attribution days of your program.
- **Order events.** It sends an event when an order is paid, refunded or cancelled. It sends only the orders that AffFast can attribute: an order with an AffFast click or a coupon code, or a later order of a customer that came through AffFast.
- **Fair commission.** It sends the order value without tax and shipping.
- **No double payment.** A later visit from another paid channel (for example Google Ads or another affiliate network) clears the AffFast click.
- **Private by design.** It sends no email address and no name. A customer is a keyed hash that only your shop can make.
- **Modern WooCommerce.** It works with HPOS, the block checkout and the WP Consent API (it waits for the consent "marketing").
- **Signed events.** Each event has an HMAC-SHA256 signature. AffFast refuses an event with a wrong signature.

`afffast/readme.txt` has the full description, the external services and the data that the plugin stores.

## Install

1. Download `afffast.zip` from the [latest release](https://github.com/afffast/woocommerce/releases/latest).
2. In WordPress, go to **Plugins → Add New → Upload Plugin** and upload the zip.
3. Activate the plugin. Go to **WooCommerce → AffFast**.
4. Enter the connect code of your program and click **Connect**.

You need an AffFast account and a program. Make the account at [afffast.com](https://afffast.com).

## Requirements

| Component   | Version      |
| ----------- | ------------ |
| WordPress   | 6.5 or later |
| WooCommerce | 8.2 or later |
| PHP         | 8.1 or later |

## Develop

```sh
npm test        # composer install, PHPUnit and the tests of the click script
npm run lint    # php -l on each PHP file
npm run build   # writes dist/afffast.zip
```

The plugin runs on PHP 8.1 or later. The tests need PHP 8.2 or later (PHPUnit 11), Composer and Node 20 or later.

```text
afffast/          The plugin (the zip has afffast.php, uninstall.php, readme.txt, src/ and assets/)
afffast/tests/    PHPUnit tests (Brain Monkey, no WordPress install)
test/             Node tests of the click script
wordpress-org/    The icon and the banners
bin/build-zip.sh  The zip build
```

## Releases

A tag `v<version>` builds `afffast.zip` and attaches it to a GitHub release. The version of the tag must be the same as the `Version` of `afffast/afffast.php` and the `Stable tag` of `afffast/readme.txt`.

## Contributing and security

This repository is a mirror of the AffFast source. Read [CONTRIBUTING](https://github.com/afffast/.github/blob/main/CONTRIBUTING.md) before you open a pull request. To report a security problem, read the [security policy](https://github.com/afffast/.github/blob/main/SECURITY.md). Do not open a public issue for it.

## License

[GPL-2.0-or-later](LICENSE) © AffFast
