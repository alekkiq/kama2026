<?php

$context = Timber::context();

// get the options from the options page
$context["info"] = [
    "association_name" => kama_get_option("association_name"),
    "vat_number"       => kama_get_option("vat_number"),
    "invoicing_address"=> kama_get_option("invoicing_address"),
    "broker_name"      => kama_get_option("broker_name"),
    "broker_number"    => kama_get_option("broker_number"),
];

$context["wrapper_attributes"] = get_block_wrapper_attributes([
    "class"                 => "kama-block-billing-info min-w-0 max-w-full w-full",
]);

Timber::render(
    "blocks/billing-info/billing-info.twig",
    $context
);