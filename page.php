<?php

/**
 * The main template file for Page's.
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package KaMA_Theme
 * @since 1.0.0
 */

$context = Timber::context();
$context["post"] = Timber::get_post();

// add context vars to page.twig
$context["page_sidebar"] = kama_get_page_section_navigation(
    $context["menus"]["primary_menu"],
    get_queried_object_id()
);

Timber::render([
    "pages/page.twig",
], $context);