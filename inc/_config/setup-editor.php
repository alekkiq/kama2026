<?php
/**
 * Setup editor properties and editor related functionality
 *
 * @link https://developer.wordpress.org/block-editor/how-to-guides/themes/theme-support/
 *
 * @package KaMA_Theme
 */

// phpcs:disable
add_filter( 'allowed_block_types_all', 'kama_set_default_blocks', 10, 2 );
add_filter( 'use_block_editor_for_post_type', 'kama_set_classic_editor_for_post_types', 10, 2 );
// add_filter( 'allowed_block_types_all', 'kama_set_wc_blocks', 15, 2 );
// add_filter( 'allowed_block_types_all', 'kama_set_ld_blocks', 15, 2 );
// add_filter( 'allowed_block_types_all', 'kama_set_cap_based_blocks', 15, 2 );
// phpcs:enable
// add_filter( 'block_editor_settings_all', 'kama_default_block_template' );

/**
 * Disable the gutenberg block editor from post types.
 *
 * Post-types to disable: Post (Default), Event (Custom)
 *
 * @param $use_block_editor
 * @param $post_type Post type to turn to classic editor
 * @return $use_block_editor
 */
function kama_set_classic_editor_for_post_types( $use_block_editor, $post_type ) {
    $post_types = [
        "post",
        "event",
    ];

    if (in_array($post_type, $post_types, true)) return false;

    return $use_block_editor;
}

/**
 * Filters the settings to pass to the block editor for all editor type.
 *
 * @param array $settings Default editor settings.
 * @return $settings
 */
function kama_default_block_template( $settings ) {
    // $settings['defaultBlockTemplate'] = file_get_contents( get_theme_file_path( 'templates/block-template.html' ) );
    return $settings;
}


/**
 * Whitelist core blocks
 *
 * Comment out the ones theme doesn't use.
 *
 * @param bool|string             $allowed_block_types Array of block type slugs, or boolean to enable/disable all.
 * @param WP_Block_Editor_Context $editor_context The current block editor context.
 *
 * @link https://wordpress.org/support/article/blocks/
 * @link https://developer.wordpress.org/reference/hooks/allowed_block_types_all/
 */
function kama_set_default_blocks( $allowed_block_types, $editor_context ) {

    // DO not use whitelist if block editor context is not detected.
    if ( empty( $editor_context->post ) ) {
        return $allowed_block_types;
    }

    // phpcs:disable
    // Create whitelist.
    $allowed_block_types = array(
        // Common.
        'core/paragraph',
        'core/image',
        'core/heading',
        'core/gallery',
        'core/list',
        'core/list-item', // New in core 6.1, required for lists.
        'core/quote',
        'core/audio',
        'core/cover',
        'core/file',
        'core/video',

        // Formating.
        'core/code',
        // 'core/freeform', // Classic editor.
        'core/html',
        // 'core/preformatted',
        // 'core/pullquote',
        'core/table',
        // 'core/verse',

        // Layout elements.
        // 'core/nextpage', // Page Break.
        'core/spacer',
        'core/button', // New in core 5.4, equired for buttons.
        'core/buttons',
        'core/column', // New in core 5.8, required for columns.
        'core/columns',
        'core/text-columns', // New in core 6.0.
        'core/group',
        'core/media-text',
        // 'core/more',
        'core/block', // Reusable block.
        'core/separator',
        'core/missing', // New in core 6.0.

        // Widgets.
        'core/shortcode',
        // 'core/archives',
        // 'core/calendar', // New in core 5.3.
        'core/categories',
        // 'core/latest-comments',
        // 'core/latest-posts',
        // 'core/rss', // New in core 5.3.
        // 'core/social-link', // New in core 5.4, required for social-links.
        // 'core/social-links', // New in core 5.4.
        // 'core/search', // New in core 5.4.
        // 'core/tag-cloud', // New in core 5.3.
        // 'core/widget-group', // New in core 5.8.
        // 'core/legacy-widget', // New in core 5.8.

        // Theme blocks.
        'core/site-logo', // New in core 5.8.
        'core/site-tagline', // New in core 5.8.
        'core/site-title', // New in core 5.8.
        'core/home-link', // New in core 6.0.
        'core/query', // New in core 5.8.
        'core/query-title', // New in core 5.8.
        'core/query-pagination', // New in core 5.8.
        'core/query-pagination-numbers', // New in core 5.8.
        'core/query-pagination-next', // New in core 5.8.
        'core/query-pagination-previous', // New in core 5.8.
        'core/query-no-results',  // New in core 6.0.
        'core/term-description', // New in core 5.9.
        'core/post-title', // New in core 5.8.
        'core/post-content', // New in core 5.8.
        'core/post-date', // New in core 5.8.
        'core/post-excerpt', // New in core 5.8.
        'core/read-more', // New in core 6.0.
        'core/post-featured-image', // New in core 5.8.
        'core/post-terms', // New in core 5.8.
        'core/post-template', // New in core 5.8.
        'core/post-comments', // New in core 5.9.
        'core/post-navigation-link', // New in core 6.0.
        'core/loginout', // New in core 5.8.
        'core/pagelist', // New in core 5.8.
        'core/page-list', // Same as above, just renamed in core 6.0?
        'core/navigation', // New in core 5.9.
        'core/navigation-link', // New in core 5.9.
        'core/navigation-submenu', // New in core 5.9.
        'core/template-part', // New in core 5.9.
        'core/pattern', // New in core 6.0.

        // Author.
        'core/avatar', // New in core 6.0.
        'core/post-author', // New in core 5.9.
        'core/post-author-biography', // New in core 6.0.

        // Comments, all new in core 6.0.
        // 'core/post-comments',
        // 'core/post-comments-form',
        // 'core/comment-author-name',
        // 'core/comment-content',
        // 'core/comment-date',
        // 'core/comment-edit-link',
        // 'core/comment-reply-link',
        // 'core/comment-template',
        // 'core/comments-title',
        // 'core/comments-query-loop',
        // 'core/comments-pagination',
        // 'core/comments-pagination-next',
        // 'core/comments-pagination-numbers',
        // 'core/comments-pagination-previous',

        // Embed blocks was refactored to be variations of the base Embed block on core 5.6.
        // Variations can be set via /assets/js/editor-script-block.js.
        'core/embed',

        // Yoast SEO.
        'yoast-seo/breadcrumbs',
        // 'yoast/how-to-block',
        // 'yoast/faq-block',

        // phpcs:enable
    );

    // Automatically include theme custom blocks
    $registered_blocks = WP_Block_Type_Registry::get_instance()
        ->get_all_registered();

    $custom_blocks = [];

    foreach (array_keys($registered_blocks) as $block_name) {
        if (str_starts_with($block_name, 'kama/')) {
            $custom_blocks[] = $block_name;
        }
    }

    return array_merge(
        $custom_blocks,
        $allowed_block_types,
    );
}