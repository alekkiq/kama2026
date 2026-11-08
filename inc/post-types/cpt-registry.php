<?php

/**
 * Custom post type registry functions.
 *
 * @package KaMA_Theme
 * @since 3.5.0
 */

defined("ABSPATH") || exit;

function ka_register_post_type(string $slug, string $singular, string $plural, array $args = []): void {
    $labels = [
        "name"               => $plural,
        "singular_name"      => $singular,
        "add_new_item"       => "Add new $singular",
        "edit_item"          => "Edit $singular",
        "new_item"           => "New $singular",
        "view_item"          => "View $singular",
        "search_items"       => "Search $plural",
        "not_found"          => "No $plural found",
        "not_found_in_trash" => "No $plural found in Trash",
        "all_items"          => "All $plural",
    ];

    $args = wp_parse_args($args, [
        "labels"       => $labels,
        "public"       => true,
        "show_in_rest" => true,   // required for the block editor
        "has_archive"  => true,
        "menu_icon"    => "dashicons-admin-post",
        "supports"     => ["title", "editor", "thumbnail", "excerpt"],
    ]);

    // Merge custom labels over the generated ones
    if (isset($args["labels"]) && $args["labels"] !== $labels) {
        $args["labels"] = wp_parse_args($args["labels"], $labels);
    }

    register_post_type($slug, $args);
}