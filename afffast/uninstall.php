<?php
/**
 * Runs when the merchant deletes the plugin. It deletes the options.
 * The order meta stays: it is the history of the orders.
 *
 * @package AffFast\WooCommerce
 */

declare(strict_types=1);

defined('WP_UNINSTALL_PLUGIN') || exit;

delete_option('afffast_program');
delete_option('afffast_install_id');
delete_option('afffast_customer_salt');
