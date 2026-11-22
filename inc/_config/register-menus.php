<?php

/**
 * Create navigation menus and menu relative functionality
 *
 * @link https://developer.wordpress.org/reference/functions/register_nav_menus/
 *
 * @package KaMA_Theme
 */

/**
 * Register: Menus
 */
add_action(
    'after_setup_theme',
    function() {
        register_nav_menus(
            array(
                'primary_menu'   	=> _x( 'Primary menu', 'admin UI: menu name', 'ka' ),
                'policy_menu'    	=> _x( 'Policy menu', 'admin UI: menu UI', 'ka' ),
                'side_menu'		 	=> _x( 'Side menu', 'admin UI: menu UI', 'ka' ),
                'socials_menu'		=> _x( 'Socials menu', 'admin UI: menu UI', 'ka' ),
            )
        );
    }
);

/**
 * Add multilingual menus to Timber context respectively.
 */
/*add_action( 'after_setup_theme', function() {
    if ( ! function_exists( 'pll_current_language' ) || ! function_exists( 'pll_get_term' ) ) {
        return;
    }

    add_filter( 'timber/context', function( $context ) {
        $current_lang = pll_current_language();
        $locations = get_nav_menu_locations();

        foreach ( $locations as $location_slug => $base_menu_term_id ) {
            if ( ! $base_menu_term_id ) {
                continue;
            }

            $translated_menu_term_id = pll_get_term( $base_menu_term_id, $current_lang );

            if ( $translated_menu_term_id && ! is_wp_error( $translated_menu_term_id ) ) {
                $menu_id_to_load = $translated_menu_term_id;
            } else {
                $menu_id_to_load = $base_menu_term_id;
            }

            $context[ $location_slug ] = Timber::get_menu( $menu_id_to_load );
        }

        return $context;
    } );
} );*/

/**
 * Add custom classes to all <a> elements in wp_nav_menu() menus.
 *
 * @return $atts.
 */
add_action(
    'nav_menu_link_attributes',
    function( $atts, $item, $args ) {
        // All menus.
        $atts['class'] = 'no-underline hover:underline';

        // Primary menu.
        if ( 'primary_menu' === $args->theme_location ) {
            $atts['class'] .= ' p-4 menu:px-0 menu:py-2';
        }

        // Secondary menu.
        if ( 'policy_menu' === $args->theme_location ) {
            $atts['class'] .= ' mr-4';
        }

        return $atts;
    },
    10,
    3
);


/**
 * Build contextual page navigation.
 *
 * Finds the top-level ancestor of the current page
 * and returns its complete descendant hierarchy.
 */
function kama_get_page_section_navigation($menu, int $post_id): ?array {
    if (!$menu) return null;

    // Recursively find the current page and its ancestor path
    $find_path = function ($items, array $path = []) use (&$find_path, $post_id) {
        foreach ($items as $item) {
            $current_path = [...$path, $item];

            // Match the current WordPress page
            if (
                $item->object === 'page' &&
                (int) $item->object_id === $post_id
            ) {
                return $current_path;
            }

            if (!empty($item->children)) {
                $result = $find_path($item->children, $current_path);

                if ($result !== null) {
                    return $result;
                }
            }
        }

        return null;
    };

    $path = $find_path($menu->items);

    if (!$path) {
        return null;
    }

    // The first item in the path is the top-level menu item
    $root_item = $path[0];

    // Recursively build the navigation tree
    $build_node = function ($item) use (&$build_node, $post_id) {
        $children = [];

        foreach ($item->children ?? [] as $child) {
            $children[] = $build_node($child);
        }

        return [
            'id'         => (int) ($item->object_id ?: $item->id),
            'title'      => $item->title,
            'url'        => $item->url,
            'is_current' => (
                $item->object === 'page' &&
                (int) $item->object_id === $post_id
            ),
            'children'   => $children,
        ];
    };

    return $build_node($root_item);
}