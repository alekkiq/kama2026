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
        ],
        "menu_icon"     => "dashicons-calendar-alt",
        "menu_position" => 5,
        "rewrite"       => [ "slug" => "events" ],
    ]);
});