<?php
add_action("init", function() {
    // Board member
    ka_register_post_type("board_member", "Hallituksen jäsen", "Hallituksen jäsenet", [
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
        ],
        "menu_icon"           => "dashicons-groups",
        "menu_position"       => 5,
        "supports"            => ["title"],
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
        "meta_box_cb"       => false,
        "show_in_quick_edit" => false,
    ]);
});

add_filter("enter_title_here", function ($text, $post) {
    if ($post->post_type === "board_member") {
        return "Hallituksen jäsen";   // or "Etunimi Sukunimi"
    }
    return $text;
}, 10, 2);