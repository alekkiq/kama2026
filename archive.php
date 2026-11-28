<?php

/**
 * The main template file for archive pages (post types, taxonomies etc.).
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package KaMA_Theme
 * @since 1.0.0
 */

$context = Timber::context();

// Archive title
if (is_post_type_archive('event')) {
    $context["archive_title"] = __('Tapahtuma-arkisto', 'kama');
} elseif (is_post_type_archive('post') || is_home()) {
    $context["archive_title"] = __('Uutisarkisto', 'kama');
} elseif (is_category() || is_tag() || is_tax()) {
    $context["archive_title"] = single_term_title('', false);
} else {
    $context["archive_title"] = get_the_archive_title();
}

$context["archive_description"] = get_the_archive_description();

$navigation = kama_get_archive_section_navigation();

$context["page_sidebar"] = $navigation;
$context["breadcrumbs"] = kama_get_archive_breadcrumbs($navigation);

$context["posts"] = Timber::get_posts();

Timber::render([
    "pages/archive.twig",
], $context);