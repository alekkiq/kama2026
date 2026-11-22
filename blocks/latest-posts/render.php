<?php

// Get selected post types.
$allowed_post_types = kama_article_post_types();

$post_types = $attributes['postTypes'] ?? $allowed_post_types;

// Make sure the value is an array and contains only allowed post types.
if (!is_array($post_types)) {
    $post_types = [];
}

$post_types = array_values(
    array_intersect($post_types, $allowed_post_types)
);

// If nothing is selected, use both post types.
if (empty($post_types)) {
    $post_types = $allowed_post_types;
}


// Get and validate the requested post count.
$posts_to_show = (int) ($attributes['postsToShow'] ?? 3);

// Clamp between 3 and 15.
$posts_to_show = max(3, min(15, $posts_to_show));

// Normalize to the nearest multiple of 3.
$posts_to_show = (int) (round($posts_to_show / 3) * 3);


// Query posts.
$query = new WP_Query([
    'post_type'      => $post_types,
    'posts_per_page' => $posts_to_show,
    'post_status'    => 'publish',
    'orderby'        => 'date',
    'order'          => 'DESC',
]);

if (!$query->have_posts()) {
    echo '<h2 class="warning">' . esc_html__('No posts found!', 'kama') . '</h2>';
    return;
}

$is_carousel = $posts_to_show > 3;

$wrapper_class = 'kama-block-latest-posts min-w-0 max-w-full';

if ($is_carousel) {
    $wrapper_class .= '
        kama-block-latest-posts--carousel
        flex flex-col items-stretch
        gap-y-sm gap-x-lg
        sm:flex-row sm:items-start
    ';
}

// Prepare Timber context.
$context = Timber::context();

$context['posts'] = Timber::get_posts($query);
$context['attributes'] = $attributes;
$context['posts_to_show'] = $posts_to_show;

$context['wrapper_attributes'] = get_block_wrapper_attributes([
    'class' => $wrapper_class . ' min-w-0 max-w-full',
]);

$carousel_id = wp_unique_id('kama-latest-posts-');

$context['carousel'] = $is_carousel;
$context['carousel_id'] = $carousel_id;
$context['carousel_label'] = __('Latest posts', 'kama');
$context['carousel_status_text'] = __('Showing posts {first} to {last} of {total}', 'kama');

Timber::render(
    'blocks/latest-posts/latest-posts.twig',
    $context
);

wp_reset_postdata();