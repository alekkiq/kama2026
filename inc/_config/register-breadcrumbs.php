<?php

/**
 * Register and customize RankMath SEO breadcrumbs & own theme custom breadcrumbs
 *
 * @package KaMA_Theme
 */

/**
 * Use the translated front page title in Rank Math breadcrumbs.
 */
add_filter('rank_math/frontend/breadcrumb/items', function ($crumbs) {
    if (empty($crumbs[0])) {
        return $crumbs;
    }

    $home = kama_get_home_breadcrumb();

    $crumbs[0][0] = $home['title'];
    $crumbs[0][1] = $home['url'];

    return $crumbs;
});

/**
 * Get the current language's homepage breadcrumb.
 */
function kama_get_home_breadcrumb(): array {
    $page_id = (int) get_option('page_on_front');

    // Get the translated front page.
    if (
        $page_id
        && function_exists('pll_get_post')
        && function_exists('pll_current_language')
    ) {
        $translated_id = pll_get_post(
            $page_id,
            pll_current_language()
        );

        if ($translated_id) {
            $page_id = $translated_id;
        }
    }

    if ($page_id) {
        return [
            'title' => get_the_title($page_id),
            'url'   => get_permalink($page_id),
        ];
    }

    return [
        'title' => __('Etusivu', 'kama'),
        'url'   => home_url('/'),
    ];
}

/**
 * Build archive breadcrumbs from the archive navigation tree.
 */
function kama_get_archive_breadcrumbs(?array $navigation): array {
    if (!$navigation) {
        return [];
    }

    // Find the path from the root to the current navigation item.
    $find_path = function (array $node, array $path = []) use (&$find_path): ?array {
        $path[] = $node;

        if ($node['is_current']) {
            return $path;
        }

        foreach ($node['children'] as $child) {
            $result = $find_path($child, $path);

            if ($result !== null) {
                return $result;
            }
        }

        return null;
    };

    $path = $find_path($navigation);

    if (!$path) {
        return [];
    }

    // Start with the homepage.
    $breadcrumbs = [
        kama_get_home_breadcrumb(),
    ];

    // Append the navigation path.
    foreach ($path as $item) {
        $breadcrumbs[] = [
            'title' => $item['title'],
            'url'   => $item['url'],
        ];
    }

    return $breadcrumbs;
}