<?php

$lang = ka_lang();

$tz = wp_timezone();

$month = (new DateTimeImmutable(
    "first day of this month",
    $tz
))->format("Y-m");

$selected_date = wp_date('Y-m-d');

$context = Timber::context();

// Month grid and its data.
$context += ka_calendar_month_context($month, $lang);

// Month selector options.
$context["month_options"] = ka_calendar_month_options($lang);

// Navigation boundaries.
$context += ka_calendar_month_navigation($month, $lang);

$context["selected_date"] = $selected_date;

$agenda = ka_calendar_day_context($selected_date, $lang);

$context["selected_date"] = $agenda["selected_date"];
$context["agenda_items"] = $agenda["items"];
$context["agenda_has_items"] = $agenda["has_items"];
$context["is_today"] = $agenda["is_today"];

$context["lang"] = $lang;
$context["strings"] = $agenda["strings"];

$context["wrapper_attributes"] = get_block_wrapper_attributes([
    "class"                 => "ka-block-calendar min-w-0 max-w-full w-full",
    "data-calendar"         => "true",
    "data-calendar-month-url" => esc_url_raw(rest_url("ka/v1/calendar-month")),
    "data-calendar-day-url" => esc_url_raw(rest_url("ka/v1/calendar-day")),
    "data-calendar-lang"    => $lang,
]);

$context["empty_text"] = __("No calendar entries.", "kama");

Timber::render(
    "blocks/calendar/calendar.twig",
    $context
);