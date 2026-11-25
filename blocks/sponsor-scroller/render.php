<?php

$context = Timber::context();

$posts = get_posts([
    "post_type"      => "sponsor",
    "post_status"    => "publish",
    "posts_per_page" => -1,
    "meta_query"     => [
        [
            "key"     => "_thumbnail_id",
            "compare" => "EXISTS",
        ],
    ],
    "orderby"        => "menu_order",
    "order"          => "ASC",
]);

$context["sponsors"] = array_map(function ($post) {
    return [
        "name"  => get_the_title($post),
        "image" => get_post_thumbnail_id($post),
        "link"  => get_field("website", $post->ID),
    ];
}, $posts);

$context["marquee"] = [
    "repeat" => 2,
    "speed"  => 1,
    "direction" => 0 // 0 => right to left, 1 => left to right
];

$context["wrapper_attributes"] = get_block_wrapper_attributes([
    "class" => "kama-block-sponsors min-w-0 max-w-full w-full",
]);

Timber::render(
    "blocks/sponsors/sponsors.twig",
    $context
);