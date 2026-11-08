<?php

/**
 * Miscellaneous helper functions.
 */

function ka_banner(): array {
    if (!ka_get_option("banner_enabled")) return [];

    $today = wp_date("Y-m-d");
    $start = ka_get_option("banner_start");
    $end = ka_get_option("banner_end");

    if (($start && $today < $start) || ($end && $today > $end)) return [];

    $is_fi = function_exists("pll_current_language") && pll_current_language() === "fi";
    $text = ka_get_option($is_fi ? "banner_text_fi" : "banner_text_en") ?: ka_get_option("banner_text_en");

    if (!$text) return [];

    return ["text" => $text, "url" => ka_get_option("banner_url") ?: "#"];
}