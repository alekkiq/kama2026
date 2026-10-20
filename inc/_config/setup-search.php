<?php

/**
 * Search form & results setup.
 *
 * @package KaMA_Theme
 * @since 1.0.0
 */

add_filter('get_search_form', function($form) {
   return Timber::compile('parts/search-form.twig', [
       'search_query' => get_search_query(),
   ]);
});