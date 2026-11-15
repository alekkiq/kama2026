<?php

/**
 * Calendar: calendar_item post type, normalizer for all sources, cache and REST endpoint.
 *
 * Sources: events (post type "event"), manual entries (post type "calendar_item")
 * and office hours (options page). Events and calendar items share one ACF group
 * whose meta keys are prefixed "calendar_item_info_".
 *
 * Depends on helpers.php: ka_get_option(), ka_office_dates(), ka_lang().
 *
 * Contents:
 *   1. Post type, taxonomy, term seeding, admin tweaks
 *   2. Language (Polylang) helpers and labels
 *   3. Source adapters (office hours, calendar items, events)
 *   4. Combiner
 *   5. Cache invalidation
 *   6. REST endpoint
 */

const KA_CALENDAR_PREFIX = "calendar_item_info_";

/* =========================================================================
 * 1. Post type, taxonomy, term seeding, admin tweaks
 * ========================================================================= */

add_action("init", function () {
    ka_register_post_type("calendar_item", "Kalenterimerkintä", "Kalenterimerkinnät", [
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
    if (get_option("ka_calendar_terms_version") === "1") {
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

    update_option("ka_calendar_terms_version", "1");
}, 20); // after the taxonomy is registered at priority 10

add_filter("enter_title_here", function ($text, $post) {
    if ($post->post_type === "calendar_item") {
        return "Merkinnän otsikko";
    }
    return $text;
}, 10, 2);

add_filter("pll_get_post_types", function (array $types): array {
    $types["calendar_item"] = "calendar_item";
    return $types;
});

// End date must not be before the start date.
// Remove this if you already have the same validation elsewhere.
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

/* =========================================================================
 * 2. Language (Polylang) helpers and labels
 * ========================================================================= */

/**
 * Resolves a language slug to one Polylang actually knows.
 * Order: the requested language, the current Polylang language, the default language.
 * Without Polylang, falls back to "fi".
 */
function ka_calendar_lang(?string $lang = null): string {
    if (!function_exists("pll_languages_list")) {
        return "fi";
    }

    $langs = pll_languages_list();

    if ($lang && in_array($lang, $langs, true)) {
        return $lang;
    }

    $current = function_exists("pll_current_language") ? pll_current_language() : false;
    if ($current && in_array($current, $langs, true)) {
        return $current;
    }

    return (string) pll_default_language();
}

/**
 * Display labels per language, keyed by entry type.
 * Calendar item types are keyed by term slug, so renamed terms don't matter here.
 * Languages without their own list fall back to Finnish.
 */
function ka_calendar_labels(string $lang): array {
    $labels = [
        "fi" => [
            "event"          => "Tapahtuma",
            "office-hours"   => "Toimiston aukioloaika",
            "closure"        => "Suljettu",
            "modified-hours" => "Muutetut aukioloajat",
            "deadline"       => "Määräaika",
            "other"          => "Muu",
        ],
        "en" => [
            "event"          => "Event",
            "office-hours"   => "Office hours",
            "closure"        => "Closed",
            "modified-hours" => "Modified hours",
            "deadline"       => "Deadline",
            "other"          => "Other",
        ],
    ];

    return $labels[$lang] ?? $labels["fi"];
}

/* =========================================================================
 * 3. Source adapters
 * Every adapter returns entries in the common shape:
 *   id, source, type, title, description, start, end, allDay, url
 * All-day entries use "Y-m-d" (end inclusive), timed entries use ISO 8601.
 * ========================================================================= */

/* --- Office hours (options page) ----------------------------------------- */

function ka_calendar_office_hours(string $from, string $to, string $lang): array {
    $start = ka_get_option("office_start");
    $end   = ka_get_option("office_end");

    if (!$start || !$end) {
        return [];
    }

    $tz    = wp_timezone();
    $title = ka_calendar_labels($lang)["office-hours"];
    $items = [];

    foreach (array_keys(ka_office_dates()) as $date) {
        // $from and $to are Y-m-d strings, so plain string comparison works
        if ($date < $from || $date > $to) {
            continue;
        }

        $items[] = [
            "id"          => "office-$date",
            "source"      => "office_hours",
            "type"        => "office-hours",
            "title"       => $title,
            "description" => "",
            "start"       => (new DateTimeImmutable("$date $start", $tz))->format("c"),
            "end"         => (new DateTimeImmutable("$date $end", $tz))->format("c"),
            "allDay"      => false,
            "url"         => "",
        ];
    }

    return $items;
}

/* --- Shared helpers for posts with the date field group ------------------ */

/**
 * Published posts of $post_type in language $lang whose dates overlap $from..$to (Y-m-d, inclusive).
 */
function ka_calendar_dated_posts(string $post_type, string $from, string $to, string $lang): array {
    $f = str_replace("-", "", $from);
    $t = str_replace("-", "", $to);

    $args = [
        "post_type"      => $post_type,
        "post_status"    => "publish",
        "posts_per_page" => -1,
        "no_found_rows"  => true,
        "meta_query"     => [
            "relation" => "AND",
            // Starts on or before the end of the range...
            ["key" => KA_CALENDAR_PREFIX . "start_date", "value" => $t, "compare" => "<=", "type" => "CHAR"],
            // ...and ends on or after its start. No end date means a single day.
            [
                "relation" => "OR",
                ["key" => KA_CALENDAR_PREFIX . "end_date", "value" => $f, "compare" => ">=", "type" => "CHAR"],
                [
                    "relation" => "AND",
                    [
                        "relation" => "OR",
                        ["key" => KA_CALENDAR_PREFIX . "end_date", "compare" => "NOT EXISTS"],
                        ["key" => KA_CALENDAR_PREFIX . "end_date", "value" => "", "compare" => "="],
                    ],
                    ["key" => KA_CALENDAR_PREFIX . "start_date", "value" => $f, "compare" => ">=", "type" => "CHAR"],
                ],
            ],
        ],
    ];

    // Polylang: filter on its language taxonomy directly. Unlike relying on
    // Polylang's automatic query filtering, this also works in REST requests.
    if (function_exists("pll_languages_list")) {
        $args["tax_query"] = [[
            "taxonomy" => "language",
            "field"    => "slug",
            "terms"    => $lang,
        ]];
    }

    return get_posts($args);
}

/**
 * Reads the date fields of one post into ["start", "end", "allDay"],
 * or null if it has no valid start date.
 */
function ka_calendar_when(int $post_id): ?array {
    $tz   = wp_timezone();
    $meta = fn(string $key): string => (string) get_post_meta($post_id, KA_CALENDAR_PREFIX . $key, true);

    $sd = $meta("start_date");
    if (!preg_match('/^\d{8}$/', $sd)) {
        return null;
    }
    $ed = $meta("end_date");
    if (!preg_match('/^\d{8}$/', $ed) || $ed < $sd) {
        $ed = $sd;
    }

    $start_day = DateTimeImmutable::createFromFormat("!Ymd", $sd, $tz);
    $end_day   = DateTimeImmutable::createFromFormat("!Ymd", $ed, $tz);
    if (!$start_day || !$end_day) {
        return null;
    }

    $st      = $meta("start_time");
    $et      = $meta("end_time");
    $all_day = $meta("all_day") === "1" || $st === "";

    if ($all_day) {
        return [
            "start"  => $start_day->format("Y-m-d"),
            "end"    => $end_day->format("Y-m-d"),
            "allDay" => true,
        ];
    }

    $start_dt = new DateTimeImmutable($start_day->format("Y-m-d") . " $st", $tz);
    $end_dt   = $et !== ""
        ? new DateTimeImmutable($end_day->format("Y-m-d") . " $et", $tz)
        : $start_dt;
    if ($end_dt < $start_dt) {
        $end_dt = $start_dt;
    }

    return [
        "start"  => $start_dt->format("c"),
        "end"    => $end_dt->format("c"),
        "allDay" => false,
    ];
}

/* --- Calendar items (manual entries) ------------------------------------- */

function ka_calendar_items(string $from, string $to, string $lang): array {
    $items = [];

    foreach (ka_calendar_dated_posts("calendar_item", $from, $to, $lang) as $post) {
        $when = ka_calendar_when($post->ID);
        if (!$when) {
            continue;
        }

        $terms = get_the_terms($post, "calendar_item_type");

        $items[] = [
                "id"          => "item-" . $post->ID,
                "source"      => "calendar_item",
                "type"        => ($terms && !is_wp_error($terms)) ? $terms[0]->slug : "other",
                "title"       => get_the_title($post),
                "description" => (string) get_post_meta($post->ID, KA_CALENDAR_PREFIX . "description", true),
            ] + $when + ["url" => ""];
    }

    return $items;
}

/* --- Events -------------------------------------------------------------- */

function ka_calendar_events(string $from, string $to, string $lang): array {
    $items = [];

    foreach (ka_calendar_dated_posts("event", $from, $to, $lang) as $post) {
        $when = ka_calendar_when($post->ID);
        if (!$when) {
            continue;
        }

        $items[] = [
                "id"          => "event-" . $post->ID,
                "source"      => "event",
                "type"        => "event",
                "title"       => get_the_title($post),
                "description" => (string) get_post_meta($post->ID, KA_CALENDAR_PREFIX . "description", true),
            ] + $when + ["url" => get_permalink($post)];
    }

    return $items;
}

/* =========================================================================
 * 4. Combiner
 * ========================================================================= */

/**
 * All calendar entries between $from and $to (Y-m-d, inclusive) in language $lang,
 * sorted by start. Pass ka_lang() when calling from templates; empty means
 * the current or default Polylang language.
 */
function ka_calendar_range(string $from, string $to, string $lang = ""): array {
    $lang   = ka_calendar_lang($lang);
    $key    = "ka_cal_" . md5(get_option("ka_calendar_cache_v", "1") . "|$from|$to|$lang");
    $cached = get_transient($key);
    if (is_array($cached)) {
        return $cached;
    }

    $labels = ka_calendar_labels($lang);

    $items = array_merge(
        ka_calendar_events($from, $to, $lang),
        ka_calendar_items($from, $to, $lang),
        ka_calendar_office_hours($from, $to, $lang)
    );

    foreach ($items as &$item) {
        $item["typeLabel"] = $labels[$item["type"]] ?? $labels["other"];
    }
    unset($item);

    // All-day starts are "Y-m-d" and timed starts are ISO 8601, so a plain string
    // comparison puts all-day entries first on any given day.
    usort($items, fn($a, $b) => [$a["start"], $a["title"]] <=> [$b["start"], $b["title"]]);

    set_transient($key, $items, DAY_IN_SECONDS);
    return $items;
}

/* =========================================================================
 * 5. Cache invalidation
 * A version number is bumped instead of deleting individual transients;
 * old transients expire on their own. The version is part of every cache key,
 * which also covers all languages at once.
 * ========================================================================= */

function ka_calendar_bust_cache(): void {
    update_option("ka_calendar_cache_v", (string) microtime(true), false);
}

function ka_calendar_post_types(): array {
    return ["event", "calendar_item"];
}

// Priority 20: after ACF has written its meta during save_post.
foreach (ka_calendar_post_types() as $ka_type) {
    add_action("save_post_$ka_type", "ka_calendar_bust_cache", 20);
}
unset($ka_type);

// Covers publish, unpublish and trash
add_action("transition_post_status", function ($new, $old, $post) {
    if ($new !== $old && in_array($post->post_type, ka_calendar_post_types(), true)) {
        ka_calendar_bust_cache();
    }
}, 10, 3);

// The block editor sets terms in a separate request after save_post. This also
// fires when Polylang changes a post's language.
add_action("set_object_terms", function ($object_id, $terms, $tt_ids, $taxonomy) {
    if ($taxonomy === "calendar_item_type" || $taxonomy === "language") {
        ka_calendar_bust_cache();
    }
}, 10, 4);

// Office hours options (first save fires add_option_*, later saves update_option_*)
foreach (["office_dates", "office_start", "office_end"] as $ka_name) {
    add_action("update_option_options_$ka_name", "ka_calendar_bust_cache");
    add_action("add_option_options_$ka_name", "ka_calendar_bust_cache");
}
unset($ka_name);

/* =========================================================================
 * 6. REST endpoint
 * /wp-json/ka/v1/calendar?from=2026-09-01&to=2026-09-30&lang=en
 * ========================================================================= */

add_action("rest_api_init", function () {
    $is_ymd = function ($value): bool {
        $d = DateTimeImmutable::createFromFormat("!Y-m-d", (string) $value);
        return $d && $d->format("Y-m-d") === $value;
    };

    register_rest_route("ka/v1", "/calendar", [
        "methods"             => "GET",
        "permission_callback" => "__return_true", // published content only
        "args"                => [
            "from" => ["required" => true, "validate_callback" => $is_ymd],
            "to"   => ["required" => true, "validate_callback" => $is_ymd],
            // Validated against Polylang's languages by ka_calendar_lang()
            "lang" => ["required" => false],
        ],
        "callback"            => function (WP_REST_Request $request) {
            $from = $request["from"];
            $to   = $request["to"];

            $days = (strtotime($to) - strtotime($from)) / DAY_IN_SECONDS;
            if ($days < 0 || $days > 400) {
                return new WP_Error("ka_calendar_range", "Invalid date range.", ["status" => 400]);
            }

            return rest_ensure_response(ka_calendar_range($from, $to, (string) $request["lang"]));
        },
    ]);
});