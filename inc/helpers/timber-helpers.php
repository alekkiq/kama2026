<?php

/**
 * Custom functionality for Timber/Twig templates
 *
 * @package KaMA_Theme
 * @since 1.0.0
 */

add_filter('timber/twig', function ($twig) {
    // Add esc_x translator for translations
    $twig->addFunction(new \Twig\TwigFunction('esc_x', 'esc_x'));

    // Add polylang translator for pll string translations
    $twig->addFunction(new \Twig\TwigFunction('pll', 'translate_polylang_string'));

    // Options pages (see inc/options/)
    $twig->addFunction( new \Twig\TwigFunction( 'option', 'ka_get_option' ) );
    $twig->addFunction( new \Twig\TwigFunction( 'office_hours', 'ka_office_hours' ) );

    return $twig;
});

add_filter('timber/context', function ($context) {
    $context['is_singular'] = is_singular();
    $context['is_page'] = is_page();
    $context['is_home'] = is_home();
    $context['is_archive'] = is_archive();
    $context['is_front_page'] = is_front_page();
    $context['is_post'] = is_singular(['post', 'announcement', 'event']);

    // Add yoast breadcrumbs to global context
    if (function_exists('yoast_breadcrumb')) {
        ob_start();
        yoast_breadcrumb('<nav id="breadcrumbs">','</nav>');
        $context['breadcrumb'] = ob_get_clean();
    }

    // Push stuff from options pages to the "theme" context variable
    if (function_exists('get_field')) {
        // General colors
        $color_group = get_field('group_colors', 'option');

        if (is_array($color_group)) {
            foreach ($color_group as $key => $color) {
                $context['theme_colors'][$key] = $color;
            }
        }
    }

    return $context;
});