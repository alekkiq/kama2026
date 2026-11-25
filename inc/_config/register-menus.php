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
 * Build contextual section navigation from a WordPress menu.
 *
 * The first matching candidate determines the navigation branch.
 */
function kama_get_section_navigation($menu, array $candidates): ?array {
    if (!$menu || empty($menu->items) || !$candidates) {
        return null;
    }

    $normalize_url = static fn($url) =>
    untrailingslashit(strtok((string) $url, '?#'));

    $matches = static function ($item, array $rule) use ($normalize_url): bool {
        foreach ($rule as $prop => $expected) {
            if ($prop === 'url') {
                if ($normalize_url($item->url ?? '') !== $normalize_url($expected)) {
                    return false;
                }
            } elseif ($prop === 'object_id') {
                if ((int) ($item->object_id ?? 0) !== (int) $expected) {
                    return false;
                }
            } elseif (($item->$prop ?? null) !== $expected) {
                return false;
            }
        }

        return true;
    };

    $find_path = function (
        $items,
        array $rule,
        array $path = []
    ) use (&$find_path, $matches): ?array {
        foreach ($items as $item) {
            $current_path = [...$path, $item];

            if ($matches($item, $rule)) {
                return $current_path;
            }

            if (!empty($item->children)) {
                $result = $find_path($item->children, $rule, $current_path);

                if ($result !== null) {
                    return $result;
                }
            }
        }

        return null;
    };

    // Find the first matching branch.
    $path = null;

    foreach ($candidates as $rule) {
        $path = $find_path($menu->items, $rule);

        if ($path !== null) {
            break;
        }
    }

    if (!$path) {
        return null;
    }

    $root_item    = $path[0];
    $current_item = end($path);

    // Convert the menu branch into a normalized navigation tree.
    $build_node = function ($item) use (&$build_node, $current_item): array {
        $children = [];

        foreach ($item->children ?? [] as $child) {
            $children[] = $build_node($child);
        }

        return [
            'id'         => (int) ($item->object_id ?: $item->id),
            'title'      => $item->title,
            'url'        => $item->url,
            'is_current' => $item->id === $current_item->id,
            'children'   => $children,
        ];
    };

    return $build_node($root_item);
}


/**
 * Build contextual navigation for a static page.
 */
function kama_get_page_section_navigation($menu, int $post_id): ?array {
    return kama_get_section_navigation($menu, [
        [
            'type'      => 'post_type',
            'object'    => 'page',
            'object_id' => $post_id,
        ],
    ]);
}


/**
 * Build contextual archive navigation.
 *
 * Automatically generates a navigation tree from the queried post type
 * and its associated public hierarchical taxonomies.
 */
function kama_get_archive_section_navigation(): ?array {
    $queried_object = get_queried_object();

    // Determine the post type represented by the current archive.
    if (is_post_type_archive() && $queried_object instanceof WP_Post_Type) {
        $post_type = $queried_object->name;

    } elseif (
        is_category()
        || is_tag()
        || is_tax()
    ) {
        if (!$queried_object instanceof WP_Term) {
            return null;
        }

        $taxonomy = get_taxonomy($queried_object->taxonomy);

        if (!$taxonomy) {
            return null;
        }

        // Avoid ambiguous navigation for shared taxonomies.
        if (count($taxonomy->object_type) !== 1) {
            return null;
        }

        $post_type = reset($taxonomy->object_type);

    } elseif (is_home()) {
        $post_type = 'post';

    } else {
        return null;
    }

    $post_type_object = get_post_type_object($post_type);

    if (!$post_type_object) {
        return null;
    }

    // Determine the archive root URL.
    if ($post_type === 'post') {
        $page_id = (int) get_option('page_for_posts');

        $archive_url = $page_id
            ? get_permalink($page_id)
            : home_url('/');
    } else {
        $archive_url = get_post_type_archive_link($post_type);
    }

    // Identify the currently queried term, if applicable.
    $current_term = $queried_object instanceof WP_Term
        ? $queried_object
        : null;

    // Retrieve the post type's public hierarchical taxonomies.
    $taxonomies = get_object_taxonomies($post_type, 'objects');

    $children = [];

    foreach ($taxonomies as $taxonomy) {
        if (!$taxonomy->hierarchical || !$taxonomy->public) {
            continue;
        }

        $terms = get_terms([
            'taxonomy'   => $taxonomy->name,
            'hide_empty' => false,
            'orderby'    => 'name',
            'order'      => 'ASC',
        ]);

        if (is_wp_error($terms) || empty($terms)) {
            continue;
        }

        // Group terms by their parent ID.
        $terms_by_parent = [];

        foreach ($terms as $term) {
            $terms_by_parent[$term->parent][] = $term;
        }

        // Recursively build the term hierarchy.
        $build_terms = function (int $parent = 0) use (
            &$build_terms,
            $terms_by_parent,
            $current_term
        ): array {
            $nodes = [];

            foreach ($terms_by_parent[$parent] ?? [] as $term) {
                $term_link = get_term_link($term);

                if (is_wp_error($term_link)) {
                    continue;
                }

                $nodes[] = [
                    'id'         => (int) $term->term_taxonomy_id,
                    'title'      => $term->name,
                    'url'        => $term_link,
                    'is_current' => $current_term
                        && $current_term->taxonomy === $term->taxonomy
                        && (int) $current_term->term_id === (int) $term->term_id,
                    'children'   => $build_terms((int) $term->term_id),
                ];
            }

            return $nodes;
        };

        // Add this taxonomy's top-level terms to the archive root.
        $children = [
            ...$children,
            ...$build_terms(),
        ];
    }

    return [
        'id'         => 0,
        'title'      => $post_type_object->labels->name,
        'url'        => $archive_url ?: '',
        'is_current' => $current_term === null,
        'children'   => $children,
    ];
}