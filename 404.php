<?php

/**
 * The template file for pages not found (404).
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package KaMA_Theme
 * @since 1.0.0
 */

$context = Timber::context();
$context["post"] = Timber::get_post();

Timber::render([
    "pages/404.twig",
], $context);