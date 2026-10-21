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
    if (function_exists('pll_current_language')) {
        $language = pll_current_language();
    } else {
        $language = 'en';
    }

    // 1: Menus
    $menus = [];
    foreach (array_keys(get_registered_nav_menus()) as $location) {
        if (has_nav_menu($location)) {
            $menus[$location] = Timber::get_menu($location);
        }
    }
    $context['menus'] = $menus;

    // 2: Options pages
    // $context['footer_options'] = get_fields('footer_options_' . $language);

    // 3: PLL Languages
    if (function_exists('pll_the_languages')) {
        $context['languages'] = pll_the_languages(['raw' => 1]);
        $context['home_url'] = pll_home_url($language);
        $context['lang'] = $language;
    }

    return $context;
});

/**
 * Twig filters and functions.
 */
add_filter('timber/twig', function ($twig) {
    $twig->addFunction(new \Twig\TwigFunction('pll__', function($s) {
        return function_exists('pll__') ? pll__($s) : $s;
    }));

    return $twig;
});