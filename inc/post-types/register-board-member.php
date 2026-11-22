<?php
add_action("init", function() {
    kama_register_post_type("board_member", "Hallituksen jäsen", "Hallituksen jäsenet", [
        "labels" => [
            "menu_name"          => "Hallituksen jäsenet",
            "add_new"            => "Lisää uusi",
            "add_new_item"       => "Lisää uusi jäsen",
            "edit_item"          => "Muokkaa jäsenen tietoja",
            "new_item"           => "Uusi jäsen",
            "view_item"          => "Näytä jäsen",
            "search_items"       => "Etsi hallituksen jäseniä",
            "not_found"          => "Jäsentä ei löytynyt",
            "not_found_in_trash" => "Roskakorissa ei ole jäseniä",
            "all_items"          => "Kaikki hallituksen jäsenet",
            "title"             => "Jäsenen nimi",
            "featured_image"     => "Kuva",
            "set_featured_image" => "Aseta kuva",
            "remove_featured_image" => "Poista kuva",
            "use_featured_image" => "Käytä kuvana",
        ],
        "menu_icon"           => "dashicons-groups",
        "menu_position"       => 7,
        "supports"            => ["title", "thumbnail"],
        "public"              => false,
        "show_ui"             => true,
        "publicly_queryable"  => false,
        "exclude_from_search" => true,
        "has_archive"         => false,
        "rewrite"             => false,
        "show_in_rest"        => false,
    ]);

    // Board roles, as taxonomy
    register_taxonomy("board_role", "board_member", [
        "labels" => [
            "name"          => "Roolit",
            "singular_name" => "Rooli",
            "add_new_item"  => "Lisää uusi rooli",
            "edit_item"     => "Muokkaa roolia",
            "all_items"     => "Kaikki roolit",
        ],
        "public"            => false,
        "show_ui"           => true,
        "show_admin_column" => true,
        "hierarchical"      => true,
        "show_in_rest"      => false,
    ]);
});

add_action("add_meta_boxes_board_member", function () {
    // Featured image
    remove_meta_box("postimagediv", "board_member", "side");
    add_meta_box(
        "postimagediv", "Kuva", "post_thumbnail_meta_box",
        "board_member", "normal", "high"
    );

    // Role (hierarchical taxonomy, so the checkbox box callback)
    remove_meta_box("board_rolediv", "board_member", "side");
    add_meta_box(
        "board_rolediv", "Rooli", "post_categories_meta_box",
        "board_member", "normal", "high", ["taxonomy" => "board_role"]
    );
}, 20);

add_filter("enter_title_here", function ($text, $post) {
    if ($post->post_type === "board_member") {
        return "Hallituslaisen etu- ja sukunimi";
    }
    return $text;
}, 10, 2);

// add "board-role" taxonomy for polylang translation
add_filter("pll_get_taxonomies", function ($taxonomies, $is_settings) {
    $taxonomies["board_role"] = "board_role";

    return $taxonomies;
}, 10, 2);