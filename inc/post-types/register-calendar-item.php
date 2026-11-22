<?php

add_action("init", function () {
    kama_register_post_type("calendar_item", "Kalenterimerkintä", "Kalenterimerkinnät", [
        "labels" => [
            "menu_name"          => "Kalenterimerkinnät",
            "add_new"            => "Lisää uusi",
            "add_new_item"       => "Lisää uusi kalenterimerkintä",
            "edit_item"          => "Muokkaa kalenterimerkintää",
            "new_item"           => "Uusi kalenterimerkintä",
            "view_item"          => "Näytä kalenterimerkintä",
            "search_items"       => "Etsi kalenterimerkintöjä",
            "not_found"          => "Kalenterimerkintöjä ei löytynyt",
            "not_found_in_trash" => "Roskakorissa ei ole kalenterimerkintöjä",
            "all_items"          => "Muut kalenterimerkinnät",
        ],
        // Calendar items only exist to feed the calendar: no front-end URLs.
        "public"              => false,
        "publicly_queryable"  => false,
        "exclude_from_search" => true,
        "show_ui"             => true,
        "show_in_menu"        => "edit.php?post_type=event", // submenu under Tapahtumat
        "show_in_nav_menus"   => false,
        "show_in_rest"        => true,
        "has_archive"         => false,
        "rewrite"             => false,
        "can_export"          => true,
        "supports"            => ["title", "revisions"],
    ]);

    register_taxonomy("calendar_item_type", "calendar_item", [
        "labels" => [
            "name"          => "Merkintätyypit",
            "singular_name" => "Merkintätyyppi",
            "add_new_item"  => "Lisää uusi merkintätyyppi",
            "edit_item"     => "Muokkaa merkintätyyppiä",
            "all_items"     => "Kaikki merkintätyypit",
        ],
        "public"            => false,
        "show_ui"           => true,
        "show_admin_column" => true,
        "hierarchical"      => true,
        "show_in_rest"      => true,
    ]);
});

// Seed the type terms once. The calendar keys off the slugs, so renaming terms is safe.
add_action("init", function () {
    if (get_option("kama_calendar_terms_version") === "1") {
        return;
    }

    $terms = [
        "closure"        => "Suljettu",
        "modified-hours" => "Muutetut aukioloajat",
        "deadline"       => "Määräaika",
        "other"          => "Muu",
    ];

    foreach ($terms as $slug => $name) {
        if (!term_exists($slug, "calendar_item_type")) {
            wp_insert_term($name, "calendar_item_type", ["slug" => $slug]);
        }
    }

    update_option("kama_calendar_terms_version", "1");
}, 20); // after the taxonomy is registered at priority 10

add_filter("enter_title_here", function ($text, $post) {
    if ($post->post_type === "calendar_item") {
        return "Merkinnän otsikko";
    }
    return $text;
}, 10, 2);

// Polylang's settings screen only lists public post types, so register
// calendar_item as translatable ourselves.
add_filter("pll_get_post_types", function (array $types): array {
    $types["calendar_item"] = "calendar_item";
    return $types;
});

// End date must not be before the start date.
// The fields sit inside a group, so posted values are nested under the group key.
add_filter("acf/validate_value/key=field_6af985ce0b62d", function ($valid, $value) {
    if ($valid !== true || !$value) {
        return $valid;
    }
    $group = wp_unslash($_POST["acf"]["field_6af981c50b62a"] ?? []);
    $start = $group["field_6af9821b0b62c"] ?? "";

    if (is_string($start) && $start !== "" && $value < $start) {
        return "Lopetuspäivä ei voi olla ennen alkupäivää.";
    }
    return $valid;
}, 10, 2);