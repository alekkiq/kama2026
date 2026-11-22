<?php

/**
 * Initialize Timber on the theme for usage of .twig templates.
 *
 * @package KaMA_Theme
 * @since 1.0.0
 */

Timber\Timber::init();

Timber::$dirname = [
    [
        "templates",
        "templates/pages",
        "templates/singles"
    ],
];

/**
 * Global Timber context.
 *
 * Adds common elements to the context all at once.
 *
 * @param array $context Global context variables.
 */
add_filter('timber/context', function ($context) {
    $context['is_singular'] = is_singular();
    $context['is_page'] = is_page();
    $context['is_home'] = is_home();
    $context['is_archive'] = is_archive();
    $context['is_front_page'] = is_front_page();
    $context['is_post'] = is_singular(kama_article_post_types());

    $context['article_types'] = kama_article_post_types();

    // menus
    $menus = [];
    foreach (array_keys(get_registered_nav_menus()) as $location) {
        if (has_nav_menu($location)) {
            $menus[$location] = Timber::get_menu($location);
        }
    }
    $context['menus'] = $menus;

    // languages from polylang
    $language = kama_lang();
    if (function_exists('pll_the_languages')) {
        // $context['languages'] = kama_languages();
        $context['home_url'] = pll_home_url($language);
        $context['lang'] = $language;
    }

    return $context;
});

/**
 * Twig filters and functions.
 */
add_filter('timber/twig', function ($twig) {
    // Add esc_x translator for translations
    $twig->addFunction(new \Twig\TwigFunction('esc_x', 'esc_x'));

    // Add polylang translator for pll string translations
    $twig->addFunction(new \Twig\TwigFunction('pll', 'kama_pll'));

    $twig->addFunction(new \Twig\TwigFunction('languages', 'kama_languages'));

    // Options pages (see inc/options/)
    $twig->addFunction( new \Twig\TwigFunction( 'option', 'kama_get_option' ) );
    $twig->addFunction( new \Twig\TwigFunction( 'option_l', 'kama_get_option_l'));
    $twig->addFunction( new \Twig\TwigFunction( 'office_hours', 'kama_office_hours' ) );
    $twig->addFunction( new \Twig\TwigFunction( 'alert_banner', 'kama_banner'));

    // Post related functions
    $twig->addFunction( new \Twig\TwigFunction( 'reading_time', 'kama_reading_time'));

    return $twig;
});