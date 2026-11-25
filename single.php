<?php

/**
 * The main template file for Posts.
 *
 * Works as a fallback to other post types as well.
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package KaMA_Theme
 * @since 1.0.0
 */

$context = Timber::context();
$post = Timber::get_post();
$context["post"] = $post;

// add attachments from custom meta box
$groups = get_post_meta(
    get_the_ID(),
    "_kama_attachment_groups",
    true
);

$context["attachment_groups"] = [];

foreach (is_array($groups) ? $groups : [] as $group) {
    $files = [];

    foreach ($group["files"] ?? [] as $id) {
        $url = wp_get_attachment_url($id);

        if (!$url) continue;

        $files[] = [
            "title" => get_the_title($id),
            "url" => $url,
            "mime_type" => get_post_mime_type($id),
        ];
    }

    if (!$files) continue;

    $context["attachment_groups"][] = [
        "title" => $group["title"],
        "files" => $files,
    ];
}

Timber::render([
    "singles/single-" . $post->post_type . ".twig",
    "singles/single.twig",
], $context);