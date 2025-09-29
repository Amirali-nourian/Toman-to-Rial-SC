<?php
/**
 * Plugin Name: Custom Currency Converter for Search Console (Final Fix)
 * Description: Changes the currency displayed on the front end to Toman but reports Rial to the search console.
 * Version: 1.5
 * Author: Amirali Noriyan
 * Text Domain: custom-currency-converter
 * Domain Path: /languages
 */

// Load the plugin's text domain
function custom_currency_converter_load_textdomain() {
    load_plugin_textdomain('custom-currency-converter', false, basename(dirname(__FILE__)) . '/languages');
}
add_action('plugins_loaded', 'custom_currency_converter_load_textdomain');

// Add settings to WooCommerce
function custom_currency_add_settings($settings) {
    $settings[] = array(
        'title' => __('Custom Currency Converter Settings', 'custom-currency-converter'),
        'type'  => 'title',
        'desc'  => __('Settings for Custom Currency Converter. You can enable/disable IRR schema fix here.', 'custom-currency-converter'),
        'id'    => 'custom_currency_converter_options',
    );

    $settings[] = array(
        'title'   => __('Enable IRR Schema Fix', 'custom-currency-converter'),
        'desc'    => __('Check this box to enable the IRR Schema Fix for search engines.', 'custom-currency-converter'),
        'id'      => 'custom_currency_converter_enable',
        'default' => 'yes',
        'type'    => 'checkbox',
    );

    $settings[] = array('type' => 'sectionend', 'id' => 'custom_currency_converter_options');

    return $settings;
}
add_filter('woocommerce_get_settings_products', 'custom_currency_add_settings', 10, 1);

// Filter to change the currency displayed on the front end
add_filter('woocommerce_currency_symbol', 'custom_change_currency_symbol', 10, 2);
function custom_change_currency_symbol($currency_symbol, $currency) {
    if ($currency === 'IRR') {
        $currency_symbol = 'تومان';
    }
    return $currency_symbol;
}

// Function to convert prices to Rial for schema
function custom_convert_price_to_rial_for_schema($price) {
    return $price * 10;
}

// Add schema for single product pages compatible with Rank Math
add_filter('rank_math/snippet/rich_snippet_product_entity', 'modify_schema_price_for_rank_math', 10, 2);
function modify_schema_price_for_rank_math($entity, $product = null) {
    // Ensure both arguments are present before proceeding
    if (!$product) {
        return $entity;
    }

    if ('yes' === get_option('custom_currency_converter_enable', 'yes')) {
        $entity['offers'][0]['priceCurrency'] = 'IRR'; // Set to IRR for Rank Math
        $entity['offers'][0]['price'] = custom_convert_price_to_rial_for_schema($product->get_price());
    }
    return $entity;
}

// Override WooCommerce currency for Rank Math compatibility
function custom_woocommerce_currency_override($currency) {
    if ('yes' === get_option('custom_currency_converter_enable', 'yes')) {
        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5);
        foreach ($backtrace as $trace) {
            if (isset($trace['class']) && strpos($trace['class'], 'RankMath\\WooCommerce\\Opengraph') !== false) {
                return 'IRR';
            }
        }
    }
    return $currency;
}
add_filter('woocommerce_currency', 'custom_woocommerce_currency_override', 10, 1);
