<?php

$context = Timber::context();

$roles = get_terms([
    "taxonomy"   => "board_role",
    "hide_empty" => false,
]);

if (is_wp_error($roles)) {
    $roles = [];
}

// Use the default language to identify each role consistently.
$default_lang = function_exists("pll_default_language")
    ? pll_default_language("slug")
    : "fi";

// Define the desired order of organizational roles.
$role_order = [
    "chairperson"      => 0,
    "vice-chairperson" => 1,
    "treasurer"        => 2,
    "deputy-member"    => 4,
    "mascot"           => 5,
];

// Attach a canonical slug and sorting priority to each displayed term.
$roles = array_map(function ($term) use ($default_lang, $role_order) {
    $translations = function_exists("pll_get_term_translations")
        ? pll_get_term_translations($term->term_id)
        : [];

    $canonical_term_id = $translations[$default_lang]
        ?? $term->term_id;

    $canonical_term = get_term($canonical_term_id, "board_role");

    $slug = (
        $canonical_term && !is_wp_error($canonical_term)
    )
        ? $canonical_term->slug
        : $term->slug;

    return [
        "term"     => $term,
        "priority" => $role_order[$slug] ?? 3,
    ];
}, $roles);

// Sort by organizational priority, then alphabetically by displayed name.
usort($roles, function ($a, $b) {
    $priority_comparison = $a["priority"] <=> $b["priority"];

    if ($priority_comparison !== 0) {
        return $priority_comparison;
    }

    return strnatcasecmp(
        $a["term"]->name,
        $b["term"]->name
    );
});

$context["roles"] = $roles;

$context["wrapper_attributes"] = get_block_wrapper_attributes([
    "class" => "kama-block-board-roles min-w-0 max-w-full w-full",
]);

Timber::render(
    "blocks/board-roles/board-roles.twig",
    $context
);