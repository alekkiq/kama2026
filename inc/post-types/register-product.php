<?php
add_action("init", function() {
    kama_register_post_type("product", "Myyntituotteet", "Myyntituotteet", [
        "labels" => [
            "menu_name"          => "Myyntituotteet",
            "add_new"            => "Lisää uusi",
            "add_new_item"       => "Lisää uusi tuote",
            "edit_item"          => "Muokkaa tuotetta",
            "new_item"           => "Uusi tuote",
            "view_item"          => "Näytä tuote",
            "search_items"       => "Etsi tuotetta",
            "not_found"          => "Tuotteita ei löytynyt",
            "not_found_in_trash" => "Roskakorissa ei ole tuotteita",
            "all_items"          => "Kaikki tuotteet",
            "featured_image"     => "Tuotekuva",
            "set_featured_image" => "Aseta tuotekuva",
            "remove_featured_image" => "Poista tuotekuva",
            "use_featured_image" => "Käytä tuotekuvaa",
        ],
        "menu_icon"           => "dashicons-products",
        "menu_position"       => 11,
        "supports"            => ["title", "thumbnail"],
        "has_archive"         => false,
        "publicly_queryable"  => false,
        "exclude_from_search" => true,
        "rewrite"             => false,
    ]);

    register_taxonomy("product_type", "product", [
        "labels"            => ["name" => "Tuotetyypit", "singular_name" => "Tuotetyyppi"],
        "public"            => false,
        "show_ui"           => true,
        "show_in_rest"      => true,
        "show_admin_column" => true,
        "hierarchical"      => true,
        "meta_box_cb"       => false,
        "show_in_quick_edit" => false,
    ]);
});

add_filter("enter_title_here", function ($text, $post) {
    if ($post->post_type === "product") {
        return "Tuotteen nimi";
    }
    return $text;
}, 10, 2);