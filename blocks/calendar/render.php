<?php

$lang = ka_lang();
$tz   = wp_timezone();

// Range shown: from the start of this month to the end of the month after next.
$from = (new DateTimeImmutable("first day of this month", $tz))->format("Y-m-d");
$to   = (new DateTimeImmutable("last day of +2 months", $tz))->format("Y-m-d");

// Prepare Timber context.
$context = Timber::context();

$context["items"] = ka_calendar_range($from, $to, $lang);
$context["from"]  = $from;
$context["to"]    = $to;
$context["lang"]  = $lang;

$context["wrapper_attributes"] = get_block_wrapper_attributes([
    "class" => "kama-block-calendar",
]);

$context["empty_text"] = __("No calendar entries.", "kama");

Timber::render(
    "blocks/calendar/calendar.twig",
    $context
);