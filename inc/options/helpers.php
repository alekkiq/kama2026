<?php

/**
 * Helpers related to options page functionality
 *
 * @package KaMA_Theme
 * @since 1.0.0
 */

/**
 * Reads "{name}_{lang}", falling back to the default language, then to $default.
 * ka_get_option_l("office_season") reads office_season_fi or office_season_en.
 */
function ka_get_option_l(string $name, $default = "") {
    $default_lang = function_exists("pll_default_language") ? pll_default_language() : "fi";

    foreach (array_unique([ka_lang(), $default_lang]) as $lang) {
        $value = ka_get_option("{$name}_{$lang}");
        if ("" !== $value) {
            return $value;
        }
    }
    return $default;
}

/**
 * Valid office dates as Y-m-d => DateTimeImmutable (midnight, site timezone),
 * deduplicated and sorted. Invalid and blank lines are dropped.
 */
function ka_office_dates(): array {
    $dates = [];

    foreach (preg_split('/\R/', (string) ka_get_option("office_dates"), -1, PREG_SPLIT_NO_EMPTY) as $line) {
        $line = trim($line);
        $d    = DateTimeImmutable::createFromFormat("!Y-m-d", $line, wp_timezone());
        if ($d && $d->format("Y-m-d") === $line) {
            $dates[$line] = $d;
        }
    }

    ksort($dates);
    return $dates;
}

/**
 * Office hours for the current language.
 * Returns ["season" => string, "time" => string, "dates" => string[]].
 * "dates" is empty once every date has passed.
 */
function ka_office_hours(int $limit = 0): array {
    $is_fi = ka_lang() === "fi";
    $days  = $is_fi
        ? ["ma", "ti", "ke", "to", "pe", "la", "su"]
        : ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"];
    $fmt   = $is_fi ? "j.n." : "j M";
    $today = wp_date("Y-m-d");
    $dates = [];

    foreach (ka_office_dates() as $ymd => $d) {
        if ($ymd < $today) {
            continue;
        }
        $dates[] = $days[(int) $d->format("N") - 1] . " " . $d->format($fmt);
    }

    if ($limit > 0) {
        $dates = array_slice($dates, 0, $limit);
    }

    $start = ka_get_option("office_start");
    $end   = ka_get_option("office_end");
    $time  = ($start && $end)
        ? str_replace(":", ".", $start) . "–" . str_replace(":", ".", $end)
        : ka_get_option("office_time"); // legacy fallback, remove once migrated

    return [
        "season" => ka_get_option_l("office_season"),
        "time"   => $time,
        "dates"  => $dates,
    ];
}

/**
 * Returns the banner text and URL if the banner is enabled and within the date range.
 */
function ka_banner(): array {
    if (!ka_get_option("banner_enabled")) return [];

    $today = wp_date("Y-m-d");
    $start = ka_get_option("banner_start");
    $end = ka_get_option("banner_end");

    if (($start && $today < $start) || ($end && $today > $end)) return [];

    $is_fi = function_exists("pll_current_language") && pll_current_language() === "fi";

    $text = ka_get_option($is_fi ? "banner_text_fi" : "banner_text_en")
        ?: ka_get_option("banner_text_en");

    $link_text = ka_get_option($is_fi ? "banner_link_text_fi" : "banner_link_text_en")
        ?: ka_get_option("banner_link_text_en");

    if (!$text) return [];

    return [
        "text" => $text,
        "link_text" => $link_text,
        "url" => ka_get_option("banner_url"),
        "external_link" => ka_get_option("banner_link_external"),
    ];
}

/**
 * Reading time of posts
 */
function ka_reading_time($post_id = null): int {
    $post_id = $post_id ?: get_the_ID();
    if (!$post_id) {
        return 0;
    }

    $content = get_post_field('post_content', $post_id);
    $text    = wp_strip_all_tags(strip_shortcodes($content));

    // Unicode-aware split: str_word_count() mishandles ä, ö and å.
    $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);
    $count = $words ? count($words) : 0;

    // Words per minute; Finnish words are long, so default below the English ~200.
    $wpm = (int) apply_filters('ka_reading_wpm', 180);

    return max(1, (int) ceil($count / max(1, $wpm)));
}