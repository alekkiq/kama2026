<?php
add_action("init", function() {
    ka_register_post_type("event", "Tapahtuma", "Tapahtumat", [
        "labels" => [
            "menu_name"          => "Tapahtumat",
            "add_new"            => "Lisää uusi",
            "add_new_item"       => "Lisää uusi tapahtuma",
            "edit_item"          => "Muokkaa tapahtumaa",
            "new_item"           => "Uusi tapahtuma",
            "view_item"          => "Näytä tapahtuma",
            "search_items"       => "Etsi tapahtumia",
            "not_found"          => "Tapahtumia ei löytynyt",
            "not_found_in_trash" => "Roskakorissa ei ole tapahtumia",
            "all_items"          => "Kaikki tapahtumat",
            "featured_image"     => "Kuva",
            "set_featured_image" => "Aseta kuva",
            "remove_featured_image" => "Poista kuva",
            "use_featured_image" => "Käytä kuvana",
        ],
        "menu_icon"     => "dashicons-calendar-alt",
        "menu_position" => 5,
        "supports"      => ["title", "thumbnail"],
        "rewrite"       => [ "slug" => "events" ],
    ]);

    // Event types, as taxonomy
    register_taxonomy("event_type", "event", [
        "labels" => [
            "name"          => "Tapahtumatyyppi",
            "singular_name" => "Tapahtumatyyppi",
            "add_new_item"  => "Lisää uusi tapahtumatyyppi",
            "edit_item"     => "Muokkaa tapahtumatyyppiä",
            "all_items"     => "Kaikki tapahtumatyypit",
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
    if ($post->post_type === "event") {
        return "Tapahtuman nimi";
    }
    return $text;
}, 10, 2);