<?php

$context = Timber::context();

// get the contact info
$context["info"] = [
    "emails"   => [
        "common"        => kama_get_option("email"),
        "advocacy"      => kama_get_option("advocacy_email"),
        "board_member"  => kama_get_option("board_member_email"),
    ],
    "location" => [
        "campus"    => kama_get_option("campus"),
        "street"    => kama_get_option("street"),
        "postcode"  => kama_get_option("postcode"),
        "city"      => kama_get_option("city"),
        "directions"=> kama_get_option("directions"),
    ],
];

$context["wrapper_attributes"] = get_block_wrapper_attributes([
    "class"                 => "kama-block-contact-info min-w-0 max-w-full w-full",
]);

Timber::render(
    "blocks/contact-info/contact-info.twig",
    $context
);