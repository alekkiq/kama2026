<?php
add_action("init", function() {
    kama_register_post_type("sponsor", "Yhteistyökumppani", "Yhteistyökumppanit", [
        "labels" => [
            "menu_name"          => "Yhteistyökumppanit",
            "add_new"            => "Lisää uusi",
            "add_new_item"       => "Lisää uusi yhteistyökumppani",
            "edit_item"          => "Muokkaa yhteistyökumppania",
            "new_item"           => "Uusi yhteistyökumppani",
            "view_item"          => "Näytä yhteistyökumppani",
            "search_items"       => "Etsi yhteistyökumppaneita",
            "not_found"          => "Yhteistyökumppaneita ei löytynyt",
            "not_found_in_trash" => "Roskakorissa ei ole yhteistyökumppaneita",
            "all_items"          => "Kaikki yhteistyökumppanit",
            "featured_image"     => "Logo",
            "set_featured_image" => "Aseta logo",
            "remove_featured_image" => "Poista logo",
            "use_featured_image" => "Käytä logona",
        ],
        "menu_icon"           => "dashicons-heart",
        "menu_position"       => 10,
        "supports"            => ["title", "thumbnail"],
        "has_archive"         => false,
        "publicly_queryable"  => false,
        "exclude_from_search" => true,
        "rewrite"             => false,
    ]);

    register_taxonomy("sponsor_type", "sponsor", [
        "labels"            => ["name" => "Yhteistyötyypit", "singular_name" => "Yhteistyötyyppi"],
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
    if ($post->post_type === "sponsor") {
        return "Yhteistyökumppani";
    }
    return $text;
}, 10, 2);