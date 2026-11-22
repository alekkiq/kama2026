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
function kama_asset_url(string $entry): string|false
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

function kama_remove_wp_ver( $src ) {
    if ( strpos( $src, '/ka/' ) && strpos( $src, 'ver=' ) ) {
        $src = remove_query_arg( 'ver', $src );
    }

    return $src;
}

add_filter( 'style_loader_src', 'kama_remove_wp_ver', 9999 );
add_filter( 'script_loader_src', 'kama_remove_wp_ver', 9999 );

// add_action('wp_enqueue_scripts', 'kama_enqueue_ajax_scripts');
add_action( 'enqueue_block_assets', 'kama_primary_enqueue' );
add_action( 'wp_enqueue_scripts', 'kama_default_enqueue' );
add_action( 'after_setup_theme', 'kama_editor_styles' );
add_action( 'after_setup_theme', 'kama_conditional_block_styles' );
add_action( 'admin_enqueue_scripts', 'kama_admin_enqueue_scripts' );
add_action( 'enqueue_block_editor_assets', 'kama_editor_scripts' );

/**
 * Enqueue PRIMARY scripts and styles (will be run as soon as possible).
 */
function kama_primary_enqueue() {
    $tailwind = kama_asset_url('assets/css/tailwind.css');

    wp_enqueue_style( // phpcs:ignore
        'kama-preflight',
        $tailwind,
        [],
        null
    );
}

/**
 * Enqueue scripts and styles.
 */
function kama_default_enqueue() {
    $styles = kama_asset_url('assets/css/main.scss');

    // Main style.
    wp_enqueue_style( // phpcs:ignore
        'ka',
        $styles,
        ['kama-preflight'],
        null
    );

    // A11y overlay search.
    if ( function_exists( 'a11y_overlaysearch_button' ) ) {
        wp_enqueue_style( // phpcs:ignore
            'kama_overlay-search',
            kama_asset_url( 'assets/css/overlay-search.css' )
        );
    }

    // Navigation JS, run in footer.
    // update: included in main.js
    // if ( has_nav_menu( 'primary_menu' ) ) {
    //     wp_enqueue_script( // phpcs:ignore
    //         'kama-navigation',
    //         kama_asset_url( 'assets/js/disclosure-menu.js' ),
    //         array(),
    //         '',
    //         true
    //     );
    // }

    // Main js, run in footer.
    wp_enqueue_script( // phpcs:ignore
        'ka',
        kama_asset_url( 'assets/js/main.js' ),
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
function kama_conditional_block_styles(): void {

    $theme_directory = get_theme_file_path( '/assets/dist/css/blocks/' );

    if ( ! is_dir( $theme_directory ) ) {
        return;
    }

    $styled_blocks = scandir( $theme_directory );

    if ( false === $styled_blocks ) {
        return;
    }

    foreach ( $styled_blocks as $file_name ) {

        // Only process CSS files.
        if ( ! str_ends_with( $file_name, '.css' ) ) {
            continue;
        }

        $block_file = pathinfo( $file_name, PATHINFO_FILENAME );

        // Extract the block namespace and name.
        if ( ! preg_match( '/^([^-]+)-(.+)$/', $block_file, $matches ) ) {
            continue;
        }

        $block_name = $matches[1] . '/' . $matches[2];

        // Vite manifest entry, e.g. blocks/core-button.
        $src = kama_asset_url(
            'assets/css/_blocks/' . $block_file . '.scss'
        );

        if ( false === $src ) {
            continue;
        }

        wp_enqueue_block_style(
            $block_name,
            array(
                'handle' => 'theme-' . str_replace( '/', '-', $block_name ),
                'src'    => $src,
            )
        );
    }
}

add_action('wp_enqueue_scripts', function () {
    if (!is_singular(kama_article_post_types())) {
        return;
    }

    if (has_blocks(get_post()->post_content)) {
        return;
    }

    $directory = get_theme_file_path('/assets/dist/css/blocks/');

    foreach (glob($directory . '*.css') as $file) {
        $block_file = pathinfo($file, PATHINFO_FILENAME);

        $src = kama_asset_url(
            'assets/css/_blocks/' . $block_file . '.scss'
        );

        if (!$src) {
            continue;
        }

        wp_enqueue_style(
            'theme-' . str_replace('-', '-', $block_file),
            $src
        );
    }
});

/**
 * Load supplemental block editor styles.
 */
function kama_editor_styles() {
    add_theme_support( 'editor-styles' );
    add_editor_style( '/assets/dist/css/editor.css' );
}


// Reduces unused CSS by only loading styles for in-use blocks.
add_filter( 'should_load_separate_core_block_assets', '__return_true' );

/**
 * Enqueue supplemental block editor styles.
 */
function kama_editor_scripts() {
    wp_enqueue_script(
        'kama-block-editor-script',
        get_theme_file_uri( '/assets/js/editor-script-block.js' ),
        array( 'wp-blocks', 'wp-dom' ),
        wp_get_theme()->get( 'Version' ),
        true
    );
}

/**
 * Enqueue admin only editor JS
 */
function kama_admin_enqueue_scripts($hook) {
    if (!in_array($hook, ["post.php", "post-new.php"], true)) return;

    $screen = get_current_screen();

    if (!$screen || !in_array($screen->post_type, kama_article_post_types(), true)) return;

    wp_enqueue_media();

    $directory = get_template_directory() . "/assets/js/admin";
    $uri = get_template_directory_uri() . "/assets/js/admin";

    if (!is_dir($directory)) return;

    foreach (glob($directory . "/*.js") as $file) {
        $filename = basename($file, ".js");

        wp_enqueue_script(
            "kama-admin-" . $filename,
            $uri . "/" . basename($file),
            [],
            filemtime($file),
            true
        );
    }
}