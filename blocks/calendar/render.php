<?php

$lang  = ka_lang();
$today = wp_date("Y-m-d");

$context = Timber::context()
    + ka_calendar_month_context(substr($today, 0, 7), $lang)
    + ka_calendar_day_context($today, $lang)
    + [
        "lang"          => $lang,
        "month_options" => ka_calendar_month_options($lang),
        "wrapper_attributes" => get_block_wrapper_attributes([
            "class"                   => "ka-block-calendar min-w-0 max-w-full w-full",
            "data-calendar"           => "true",
            "data-calendar-month-url" => esc_url_raw(rest_url("ka/v1/calendar-month")),
            "data-calendar-day-url"   => esc_url_raw(rest_url("ka/v1/calendar-day")),
            "data-calendar-lang"      => $lang,
        ]),
    ];

Timber::render(
    "blocks/calendar/calendar.twig",
    $context
);