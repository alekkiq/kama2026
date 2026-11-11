<?php

/**
 * Register: Assets
 *
 * Enqueue scripts and stylesheets for theme.
 *
 * @package KaMA_Theme
 */


/**
 * Retrieve a Vite-built asset URL from the build manifest.
 *
 * @param string $entry Entry path relative to the theme root.
 * @return string|false Asset URL, or false if unavailable.
 */
function ka_asset_url(string $entry): string|false
{
    static $manifest = null;

    if ($manifest === null) {
        $manifest_path = get_theme_file_path('/assets/dist/.vite/manifest.json');

        if (!is_readable($manifest_path)) {
            error_log('Vite manifest not found: ' . $manifest_path);
            $manifest = [];
        } else {
            $contents = file_get_contents($manifest_path);
            $decoded = $contents !== false
                ? json_decode($contents, true)
                : null;

            $manifest = is_array($decoded) ? $decoded : [];

            if (!$manifest) {
                error_log('Vite manifest is invalid or empty.');
            }
        }
    }

    if (empty($manifest[$entry]['file'])) {
        error_log('Vite entry not found: ' . $entry);
        return false;
    }

    return get_theme_file_uri(
        '/assets/dist/' . $manifest[$entry]['file']
    );
}

function ka_remove_wp_ver( $src ) {
    if ( strpos( $src, '/ka/' ) && strpos( $src, 'ver=' ) ) {
        $src = remove_query_arg( 'ver', $src );
    }

    return $src;
}

add_filter( 'style_loader_src', 'ka_remove_wp_ver', 9999 );
add_filter( 'script_loader_src', 'ka_remove_wp_ver', 9999 );

// add_action('wp_enqueue_scripts', 'ka_enqueue_ajax_scripts');
add_filter( 'wp_enqueue_scripts', 'ka_primary_enqueue', -9999 );
add_filter( 'wp_enqueue_scripts', 'ka_default_enqueue' );
add_action( 'after_setup_theme', 'ka_editor_styles' );
add_action( 'after_setup_theme', 'ka_conditional_block_styles' );
add_action( 'enqueue_block_editor_assets', 'ka_editor_scripts' );

/**
 * Enqueue PRIMARY scripts and styles (will be run as soon as possible).
 */
function ka_primary_enqueue() {
    $tailwind = ka_asset_url('assets/css/tailwind.css');

    wp_enqueue_style( // phpcs:ignore
        'ka-preflight',
        $tailwind,
        [],
        null
    );
}

/**
 * Enqueue scripts and styles.
 */
function ka_default_enqueue() {
    $styles = ka_asset_url('assets/css/main.scss');

    // Main style.
    wp_enqueue_style( // phpcs:ignore
        'ka',
        $styles,
        ['ka-preflight'],
        null
    );

    // A11y overlay search.
    if ( function_exists( 'a11y_overlaysearch_button' ) ) {
        wp_enqueue_style( // phpcs:ignore
            'ka_overlay-search',
            ka_asset_url( 'assets/css/overlay-search.css' )
        );
    }

    // Navigation JS, run in footer.
    // update: included in main.js
    // if ( has_nav_menu( 'primary_menu' ) ) {
    //     wp_enqueue_script( // phpcs:ignore
    //         'ka-navigation',
    //         ka_asset_url( 'assets/js/disclosure-menu.js' ),
    //         array(),
    //         '',
    //         true
    //     );
    // }

    // Main js, run in footer.
    wp_enqueue_script( // phpcs:ignore
        'ka',
        ka_asset_url( 'assets/js/main.js' ),
        array( 'wp-i18n' ),
        '',
        true
    );

    // Add translations to app.js.
    wp_localize_script(
        'ka',
        'localizeText',
        array(
            'newwin' => _x( '(opens in a new window)', 'theme UI', 'ka' ),
        )
    );

    /* phpcs:ignore
    // Remove Gutenberg stylesheets.
    // By default we want to use block styles from core so they will be up-to-date if block structures or classes changes.
    wp_deregister_style( 'wp-block-library-theme' );
    wp_deregister_style( 'wp-block-library' );
    */

    // Comments, add if commenting is used.
    if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
        wp_enqueue_script( 'comment-reply' );
    }
}

/*
* Load additional block styles.
*/
function ka_conditional_block_styles() {

    // Generate arrays from filed found in /assets/dist/css/_blocks.
    $theme_directory = get_stylesheet_directory() . '/assets/dist/css/blocks/';

    if ( ! $theme_directory ) {
        return;
    }

    $styled_blocks   = scandir( $theme_directory  );

    // Return if there is no content in $styled_blocks.
    if ( ! is_array( $styled_blocks ) && is_wp_error( $styled_blocks ) ) {
        return;
    }

    // Loop thrue found $styled_blocks &&  enqueue block style.
    foreach ( $styled_blocks as $file_name ) {
        $file_name = str_replace( '.css', '', $file_name );
        $block_arr = explode( '-', $file_name );

        // Skip if invisible files or too short file names.
        if (  6 > strlen( $file_name ) ) {
            continue;
        }

        // Make sure that we have just two arra element (package and name).
        $block['package'] = $block_arr[0];
        unset( $block_arr[0] );
        $block['name'] = implode( '-', $block_arr );

        $args = array(
            'handle' => 'theme-' . $block['name'],
            'src'    => ka_asset_url( 'assets/dist/css/blocks/' . $file_name . '.css' ),
        );

        wp_enqueue_block_style( $block['package'] . '/' . $block['name'], $args );
    }
}

/**
 * Load supplemental block editor styles.
 */
function ka_editor_styles() {
    add_theme_support( 'editor-styles' );
    add_editor_style( '/assets/dist/css/editor.css' );
}


// Reduces unused CSS by only loading styles for in-use blocks.
add_filter( 'should_load_separate_core_block_assets', '__return_true' );

/**
 * Enqueue supplemental block editor styles.
 */
function ka_editor_scripts() {
    wp_enqueue_script(
        'ka-block-editor-script',
        get_theme_file_uri( '/assets/js/editor-script-block.js' ),
        array( 'wp-blocks', 'wp-dom' ),
        wp_get_theme()->get( 'Version' ),
        true
    );
}