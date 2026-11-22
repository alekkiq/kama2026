<?php

/**
 * Calendar: normalizer for all sources, cache, month view and REST endpoints.
 *
 * Sources: events (post type "event"), manual entries (post type "calendar_item",
 * registered in register-calendar-item.php) and office hours (options page).
 * Events and calendar items share one flat ACF field group
 * with unprefixed meta keys.
 *
 * Depends on helpers.php: kama_get_option(), kama_office_dates(), kama_lang().
 *
 * Contents:
 *   1. Language (Polylang) helpers and labels
 *   2. Source adapters (office hours, calendar items, events)
 *   3. Combiner
 *   4. Cache invalidation
 *   5. Month view (grid for the calendar block)
 *   6. REST endpoints
 */

defined("ABSPATH") || exit;

const kama_CALENDAR_PREFIX = "";
const kama_CALENDAR_MONTHS_BACK  = 3;
const kama_CALENDAR_MONTHS_AHEAD = 6;
const kama_CALENDAR_MAX_VISIBLE  = 3; // entries shown per day cell before "+N"

/* =========================================================================
 * 1. Language (Polylang) helpers and labels
 * ========================================================================= */

/**
 * Resolves a language slug to one Polylang actually knows.
 * Order: the requested language, the current Polylang language, the default language.
 * Without Polylang, falls back to "fi".
 */
function kama_calendar_lang(?string $lang = null): string {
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
function kama_calendar_labels(string $lang): array {
    $labels = [
        "fi" => [
            "event"          => "Tapahtuma",
            "office-hours"   => "Toimistopäivystys",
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
 * 2. Source adapters
 * Every adapter returns entries in the common shape:
 *   id, source, type, title, description, start, end, allDay, url
 * All-day entries use "Y-m-d" (end inclusive), timed entries use ISO 8601.
 * ========================================================================= */

/* --- Office hours (options page) ----------------------------------------- */

function kama_calendar_office_hours(string $from, string $to, string $lang): array {
    $start = kama_get_option("office_start");
    $end   = kama_get_option("office_end");

    if (!$start || !$end) {
        return [];
    }

    $tz    = wp_timezone();
    $title = kama_calendar_labels($lang)["office-hours"];
    $items = [];

    foreach (array_keys(kama_office_dates()) as $date) {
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
function kama_calendar_dated_posts(string $post_type, string $from, string $to, string $lang): array {
    $f = str_replace("-", "", $from);
    $t = str_replace("-", "", $to);

    $args = [
        "post_type"      => $post_type,
        "post_status"    => "publish",
        "posts_per_page" => -1,
        "no_found_rows"  => true,
        "meta_query" => [
            "relation" => "AND",

            // The entry must start on or before the end of the requested range.
            [
                "key"     => kama_CALENDAR_PREFIX . "start_date",
                "value"   => $t,
                "compare" => "<=",
                "type"    => "CHAR",
            ],

            // Either:
            // 1. It spans multiple days and ends on/after the requested range starts.
            // 2. It is a single-day entry and its start is on/after the range starts.
            [
                "relation" => "OR",

                // Multi-day entries.
                [
                    "relation" => "AND",
                    [
                        "key"     => kama_CALENDAR_PREFIX . "multiple_days",
                        "value"   => "1",
                        "compare" => "=",
                    ],
                    [
                        "key"     => kama_CALENDAR_PREFIX . "end_date",
                        "value"   => $f,
                        "compare" => ">=",
                        "type"    => "CHAR",
                    ],
                ],

                // Single-day entries (including older entries without this field).
                [
                    "relation" => "AND",
                    [
                        "relation" => "OR",
                        [
                            "key"     => kama_CALENDAR_PREFIX . "multiple_days",
                            "value"   => "0",
                            "compare" => "=",
                        ],
                        [
                            "key"     => kama_CALENDAR_PREFIX . "multiple_days",
                            "compare" => "NOT EXISTS",
                        ],
                    ],
                    [
                        "key"     => kama_CALENDAR_PREFIX . "start_date",
                        "value"   => $f,
                        "compare" => ">=",
                        "type"    => "CHAR",
                    ],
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
function kama_calendar_when(int $post_id): ?array {
    $tz   = wp_timezone();
    $meta = fn(string $key): string => (string) get_post_meta($post_id, kama_CALENDAR_PREFIX . $key, true);

    $sd = $meta("start_date");
    if (!preg_match('/^\d{8}$/', $sd)) {
        return null;
    }
    $multiple_days = $meta("multiple_days") === "1";
    $ed = $multiple_days ? $meta("end_date") : $sd;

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

function kama_calendar_items(string $from, string $to, string $lang): array {
    $items = [];

    foreach (kama_calendar_dated_posts("calendar_item", $from, $to, $lang) as $post) {
        $when = kama_calendar_when($post->ID);
        if (!$when) {
            continue;
        }

        $terms = get_the_terms($post, "calendar_item_type");

        $items[] = [
                "id"          => "item-" . $post->ID,
                "source"      => "calendar_item",
                "type"        => ($terms && !is_wp_error($terms)) ? $terms[0]->slug : "other",
                "title"       => get_the_title($post),
                "description" => (string) get_post_meta($post->ID, kama_CALENDAR_PREFIX . "description", true),
            ] + $when + ["url" => ""];
    }

    return $items;
}

/* --- Events -------------------------------------------------------------- */

function kama_calendar_events(string $from, string $to, string $lang): array {
    $items = [];

    foreach (kama_calendar_dated_posts("event", $from, $to, $lang) as $post) {
        $when = kama_calendar_when($post->ID);
        if (!$when) {
            continue;
        }

        $items[] = [
                "id"          => "event-" . $post->ID,
                "source"      => "event",
                "type"        => "event",
                "title"       => get_the_title($post),
                "description" => (string) get_post_meta($post->ID, kama_CALENDAR_PREFIX . "description", true),
                "ticket_url" => get_field("kide_link", $post->ID),
            ] + $when + ["url" => get_permalink($post)];
    }

    return $items;
}

/* =========================================================================
 * 3. Combiner
 * ========================================================================= */

/**
 * All calendar entries between $from and $to (Y-m-d, inclusive) in language $lang,
 * sorted by start. Pass kama_lang() when calling from templates; empty means
 * the current or default Polylang language.
 */
function kama_calendar_range(string $from, string $to, string $lang = ""): array {
    $lang   = kama_calendar_lang($lang);
    $key    = "kama_cal_" . md5(get_option("kama_calendar_cache_v", "1") . "|$from|$to|$lang");
    $cached = get_transient($key);
    if (is_array($cached)) {
        return $cached;
    }

    $labels = kama_calendar_labels($lang);

    $items = array_merge(
        kama_calendar_events($from, $to, $lang),
        kama_calendar_items($from, $to, $lang),
        kama_calendar_office_hours($from, $to, $lang)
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
 * 4. Cache invalidation
 * A version number is bumped instead of deleting individual transients;
 * old transients expire on their own. The version is part of every cache key,
 * which also covers all languages at once.
 * ========================================================================= */

function kama_calendar_bust_cache(): void {
    update_option("kama_calendar_cache_v", (string) microtime(true), false);
}

function kama_calendar_post_types(): array {
    return ["event", "calendar_item"];
}

// Priority 20: after ACF has written its meta during save_post.
foreach (kama_calendar_post_types() as $kama_type) {
    add_action("save_post_$kama_type", "kama_calendar_bust_cache", 20);
}
unset($kama_type);

// Covers publish, unpublish and trash
add_action("transition_post_status", function ($new, $old, $post) {
    if ($new !== $old && in_array($post->post_type, kama_calendar_post_types(), true)) {
        kama_calendar_bust_cache();
    }
}, 10, 3);

// The block editor sets terms in a separate request after save_post. This also
// fires when Polylang changes a post's language.
add_action("set_object_terms", function ($object_id, $terms, $tt_ids, $taxonomy) {
    if ($taxonomy === "calendar_item_type" || $taxonomy === "language") {
        kama_calendar_bust_cache();
    }
}, 10, 4);

// Office hours options (first save fires add_option_*, later saves update_option_*)
foreach (["office_dates", "office_start", "office_end"] as $kama_name) {
    add_action("update_option_options_$kama_name", "kama_calendar_bust_cache");
    add_action("add_option_options_$kama_name", "kama_calendar_bust_cache");
}
unset($kama_name);

/* =========================================================================
 * 5. Month view
 * Builds the month grid for the calendar block. The same Twig template is
 * rendered on first load (render.php) and as an HTML fragment for month
 * navigation (view.js).
 * ========================================================================= */

/**
 * UI strings and date formats per language. Languages without their own list fall back to Finnish.
 */
function kama_calendar_ui(string $lang): array {
    static $cache = [];

    $lang = kama_calendar_lang($lang);
    if (isset($cache[$lang])) {
        return $cache[$lang];
    }

    $translations = [
        "fi" => [
            "months" => [
                "tammikuu", "helmikuu", "maaliskuu", "huhtikuu",
                "toukokuu", "kesäkuu", "heinäkuu", "elokuu",
                "syyskuu", "lokakuu", "marraskuu", "joulukuu",
            ],
            "weekdays_short" => [
                "ma", "ti", "ke", "to", "pe", "la", "su",
            ],
            "weekdays_long" => [
                "maanantai", "tiistai", "keskiviikko", "torstai",
                "perjantai", "lauantai", "sunnuntai",
            ],
        ],
        "en" => [
            "months" => [
                "January", "February", "March", "April",
                "May", "June", "July", "August",
                "September", "October", "November", "December",
            ],
            "weekdays_short" => [
                "Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun",
            ],
            "weekdays_long" => [
                "Monday", "Tuesday", "Wednesday", "Thursday",
                "Friday", "Saturday", "Sunday",
            ],
        ],
    ];

    $ui = $translations[$lang] ?? $translations["fi"];

    $strings = kama_calendar_with_locale($lang, fn() => [
        "date_format"     => get_option("date_format"),
        "time_format"     => get_option("time_format"),

        "todays_events"   => __("Today's events", "kama"),
        "events_of_day"   => __("Events for the day", "kama"),
        "no_events_today" => __("No events today.", "kama"),
        "today_label"     => __("Today", "kama"),
        "prev"            => __("Previous month", "kama"),
        "next"            => __("Next month", "kama"),
        "select_label"    => __("Month", "kama"),
        "more"            => __("+%d", "kama"),
        "more_label"      => __("Show all entries", "kama"),
        "day_open"        => __("Show entries for this day", "kama"),
        "close"           => __("Close", "kama"),
        "legend"          => __("Colour key", "kama"),
        "read_more"       => __("More information", "kama"),
        "empty_day"       => __("No events on the selected day.", "kama"),
        "error"           => __("Loading the calendar failed. Please try again.", "kama"),
    ]);

    return $cache[$lang] = array_merge($ui, $strings);
}

/**
 * Runs $fn with WordPress's locale switched to the Polylang language $lang.
 */
function kama_calendar_with_locale(string $lang, callable $fn) {
    $locale = null;

    if (function_exists("PLL") && PLL()->model) {
        $language = PLL()->model->get_language($lang);
        $locale   = $language ? $language->locale : null;
    }

    $switched = $locale ? switch_to_locale($locale) : false;

    try {
        return $fn();
    } finally {
        if ($switched) {
            restore_previous_locale();
        }
    }
}

/**
 * First day of the earliest and of the latest month the calendar may show (site timezone).
 */
function kama_calendar_month_bounds(): array {
    $this_month = (new DateTimeImmutable("first day of this month", wp_timezone()))->setTime(0, 0);

    return [
        $this_month->modify("-" . kama_CALENDAR_MONTHS_BACK . " months"),
        $this_month->modify("+" . kama_CALENDAR_MONTHS_AHEAD . " months"),
    ];
}

function kama_calendar_valid_month(string $month): bool {
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
        return false;
    }
    [$min, $max] = kama_calendar_month_bounds();
    return $month >= $min->format("Y-m") && $month <= $max->format("Y-m");
}

/**
 * Options for the month select: [["value" => "2026-11", "label" => "Marraskuu 2026"], ...]
 */
function kama_calendar_month_options(string $lang): array {
    $ui      = kama_calendar_ui($lang);
    [$min]   = kama_calendar_month_bounds();
    $options = [];

    for ($i = 0; $i <= kama_CALENDAR_MONTHS_BACK + kama_CALENDAR_MONTHS_AHEAD; $i++) {
        $m         = $min->modify("+$i months");
        $options[] = [
            "value" => $m->format("Y-m"),
            "label" => $ui["months"][(int) $m->format("n") - 1] . " " . $m->format("Y"),
        ];
    }

    return $options;
}

function kama_calendar_month_navigation(string $month, string $lang): array {
    $tz = wp_timezone();

    $current = DateTimeImmutable::createFromFormat("!Y-m", $month, $tz);

    if (!$current) {
        return [];
    }

    [$min_month, $max_month] = kama_calendar_month_bounds();

    $prev = $current->modify("-1 month");
    $next = $current->modify("+1 month");

    $ui = kama_calendar_ui($lang);

    $can_prev = $prev >= $min_month;
    $can_next = $next <= $max_month;

    return [
        "prev_month" => $can_prev ? $prev->format("Y-m") : "",
        "next_month" => $can_next ? $next->format("Y-m") : "",

        "prev_month_label" => $ui["months"][(int) $prev->format("n") - 1],
        "next_month_label" => $ui["months"][(int) $next->format("n") - 1],

        "can_prev" => $can_prev,
        "can_next" => $can_next,
    ];
}

/**
 * Turns one normalized calendar entry into the fields the Twig template needs.
 */
function kama_calendar_entry_view(array $entry, array $ui, array $labels): array {
    $date = fn(DateTimeInterface $d): string => $d->format($ui["date_format"]);
    $time = fn(DateTimeInterface $d): string => $d->format($ui["time_format"]);

    if ($entry["allDay"]) {
        $s          = new DateTimeImmutable($entry["start"]);
        $e          = new DateTimeImmutable($entry["end"]);
        $time_short = "";
        $when       = $entry["start"] === $entry["end"] ? $date($s) : $date($s) . " – " . $date($e);
    } else {
        $s          = new DateTimeImmutable($entry["start"]);
        $e          = new DateTimeImmutable($entry["end"]);
        $time_short = $time($s);

        if ($s->format("Y-m-d") === $e->format("Y-m-d")) {
            $when = $time($s) . ($e > $s ? "–" . $time($e) : "");
        } else {
            $when = $date($s) . " " . $time($s) . " – " . $date($e) . " " . $time($e);
        }
    }

    return [
        "id"          => $entry["id"],
        "title"       => $entry["title"],
        "description" => $entry["description"] ?? "",
        "url"         => $entry["url"] ?? "",
        "typeLabel"   => $entry["typeLabel"] ?? "",
        // Unknown types (e.g. a new term added later) fall back to the "other" colour
        "type_class"  => isset($labels[$entry["type"]]) ? $entry["type"] : "other",
        "time_short"  => $time_short,
        "when"        => $when,
        "ticket_url"  => $entry["ticket_url"] ?? "",
    ];
}

/**
 * Gets the context of a singular calendar day
 */
function kama_calendar_day_context(string $date, string $lang = ""): array {
    $lang = kama_calendar_lang($lang);

    $ui     = kama_calendar_ui($lang);
    $labels = kama_calendar_labels($lang);

    $today   = wp_date("Y-m-d");
    $entries = kama_calendar_range($date, $date, $lang);

    $items = array_map(
        fn($entry) => kama_calendar_entry_view($entry, $ui, $labels),
        $entries
    );

    return [
        "selected_date"    => $date,
        "is_today"         => $date === $today,
        "agenda_items"     => $items,
        "agenda_has_items" => !empty($items),
        "strings"          => $ui,
    ];
}

/**
 * Everything the month Twig template needs for $month ("Y-m") in $lang.
 */

function kama_calendar_month_context(string $month, string $lang): array {
    $lang   = kama_calendar_lang($lang);
    $ui     = kama_calendar_ui($lang);
    $labels = kama_calendar_labels($lang);
    $tz     = wp_timezone();

    $first = DateTimeImmutable::createFromFormat("!Y-m", $month, $tz);
    $last  = $first->modify("last day of this month");
    $today = wp_date("Y-m-d"); // site timezone, not the visitor's clock

    // Spread entries over the days they cover (multi-day entries repeat on every day)
    $by_day = [];

    foreach (kama_calendar_range($first->format("Y-m-d"), $last->format("Y-m-d"), $lang) as $entry) {
        $start = DateTimeImmutable::createFromFormat("!Y-m-d", substr($entry["start"], 0, 10), $tz);
        $end   = DateTimeImmutable::createFromFormat("!Y-m-d", substr($entry["end"], 0, 10), $tz);

        if (!$start || !$end) {
            continue;
        }

        $view = kama_calendar_entry_view($entry, $ui, $labels);

        for ($d = max($start, $first); $d <= min($end, $last); $d = $d->modify("+1 day")) {
            $by_day[$d->format("Y-m-d")][] = $view;
        }
    }

    // Generate complete calendar grid, including surrounding month's days.
    // Weeks start on Monday and end on Sunday.
    $grid_start = $first->modify("monday this week");
    $grid_end   = $last->modify("sunday this week");

    $cells = [];

    for ($d = $grid_start; $d <= $grid_end; $d = $d->modify("+1 day")) {
        $ymd      = $d->format("Y-m-d");
        $in_month = $d->format("m") === $first->format("m");

        $cells[] = [
            "in_month" => $in_month,
            "date"     => $ymd,
            "number"   => (int) $d->format("j"),
            "is_today" => $ymd === $today,
            "is_past"  => $ymd < $today,
            "label"    => $ui["weekdays_long"][(int) $d->format("N") - 1] . " " . $d->format($ui["date_format"]),
            "items"    => $in_month ? ($by_day[$ymd] ?? []) : [],
        ];
    }

    $weekdays = [];

    foreach ($ui["weekdays_short"] as $i => $short) {
        $weekdays[] = [
            "short" => $short,
            "long"  => $ui["weekdays_long"][$i],
        ];
    }

    return [
        "month"       => $month,
        "label"       => $ui["months"][(int) $first->format("n") - 1] . " " . $first->format("Y"),
        "weekdays"    => $weekdays,
        "weeks"       => array_chunk($cells, 7),
        "max_visible" => kama_CALENDAR_MAX_VISIBLE,
        "strings"     => $ui,
    ] + kama_calendar_month_navigation($month, $lang);
}

/* =========================================================================
 * 6. REST endpoints
 *   /wp-json/ka/v1/calendar?from=2026-09-01&to=2026-09-30&lang=en   (JSON data)
 *   /wp-json/ka/v1/calendar-month?month=2026-12&lang=en             (HTML fragment)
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
            // Validated against Polylang's languages by kama_calendar_lang()
            "lang" => ["required" => false],
        ],
        "callback"            => function (WP_REST_Request $request) {
            $from = $request["from"];
            $to   = $request["to"];

            $days = (strtotime($to) - strtotime($from)) / DAY_IN_SECONDS;
            if ($days < 0 || $days > 400) {
                return new WP_Error("kama_calendar_range", "Invalid date range.", ["status" => 400]);
            }

            return rest_ensure_response(kama_calendar_range($from, $to, (string) $request["lang"]));
        },
    ]);

    register_rest_route("ka/v1", "/calendar-month", [
        "methods"             => "GET",
        "permission_callback" => "__return_true", // published content only
        "args"                => [
            "month" => [
                "required"          => true,
                "validate_callback" => fn($value): bool => kama_calendar_valid_month((string) $value),
            ],
            "lang"  => ["required" => false],
        ],
        "callback" => function (WP_REST_Request $request) {
            $context = Timber::context() + kama_calendar_month_context((string) $request["month"], (string) $request["lang"]);

            return rest_ensure_response([
                "month"            => $context["month"],
                "label"            => $context["label"],
                "html"             => Timber::compile("blocks/calendar/calendar-month.twig", $context),
                "prev_month"       => $context["prev_month"],
                "next_month"       => $context["next_month"],
                "prev_month_label" => $context["prev_month_label"],
                "next_month_label" => $context["next_month_label"],
            ]);
        },
    ]);

    register_rest_route("ka/v1", "/calendar-day", [
        "methods"             => "GET",
        "permission_callback" => "__return_true", // published content only
        "args"                => [
            "date" => [
                "required"          => true,
                "validate_callback" => $is_ymd,
            ],
            "lang" => ["required" => false],
        ],
        "callback" => function (WP_REST_Request $request) {
            $day = kama_calendar_day_context((string) $request["date"], (string) $request["lang"]);

            return rest_ensure_response([
                "date"      => $day["selected_date"],
                "has_items" => $day["agenda_has_items"],
                "is_today"  => $day["is_today"],
                "html"      => Timber::compile("blocks/calendar/calendar-agenda.twig", Timber::context() + $day),
            ]);
        },
    ]);
});