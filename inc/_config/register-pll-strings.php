<?php

/**
 * Registers polylang strings for translation
 *
 * These strings can be edited from the Polylang settings page in the WordPress admin.
 *
 * @package KaMA_Theme
 * @since 1.0.0
 */

add_action('init', function () {
    if (!function_exists('pll_register_string')) return;

    $strings = [
        // Add new strings as needed..
    ];

    foreach ($strings as $string) {
        pll_register_string('kama', $string);
    }
});