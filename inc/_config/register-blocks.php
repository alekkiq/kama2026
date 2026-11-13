<?php

/**
 * Register: Custom Gutenberg Blocks and block categories
 *
 * @package KaMA_Theme
 */

/**
 * Register theme-specific custom block category: KaMA teema
 */
add_filter('block_categories_all', function ($categories) {
    array_unshift(
        $categories,
        array(
            'slug'  => 'kama',
            'title' => __( 'KaMA teema', 'kama' ),
            'icon'  => null,
        )
    );

    return $categories;
});

/**
 * Register custom block types in blocks/
 */
add_action("init", function () {
    $blocks_dir = get_theme_file_path('build');

    foreach (glob($blocks_dir . '/*/block.json') as $block_json) {
        register_block_type(dirname($block_json));
    }
});