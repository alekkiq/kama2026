<?php

$context = Timber::context();

$lang = kama_lang();

// Organizational roles.
$leadership_roles = [
    "chairperson",
    "vice-chairperson",
    "treasurer",
];

$deputy_role = "deputy-member";
$mascot_role = "mascot";

$posts = get_posts([
    "post_type"      => "board_member",
    "post_status"    => "publish",
    "posts_per_page" => -1,
    "meta_query"     => [
        [
            "key"     => "on_current_board",
            "value"   => "1",
            "compare" => "=",
        ],
    ],
]);

// Define the four display groups in their desired order.
$groups = [
    "leadership" => [
        "title"   => __("Puheenjohtajisto", "kama"),
        "members" => [],
    ],
    "board" => [
        "title"   => __("Muu hallitus", "kama"),
        "members" => [],
    ],
    "deputies" => [
        "title"   => __("Varajäsenet", "kama"),
        "members" => [],
    ],
    "mascot" => [
        "title"   => __("Maskotti", "kama"),
        "members" => [],
    ],
];

foreach ($posts as $post) {
    $terms = get_the_terms($post->ID, "board_role");

    if (empty($terms) || is_wp_error($terms)) {
        continue;
    }

    $roles = [];

    foreach ($terms as $term) {
        // Resolve the Finnish term as the canonical role identifier.
        $translations = function_exists("pll_get_term_translations")
            ? pll_get_term_translations($term->term_id)
            : [];

        $canonical_term_id = $translations[$lang]
            ?? $term->term_id;

        $canonical_term = get_term($canonical_term_id, "board_role");

        if (!$canonical_term || is_wp_error($canonical_term)) {
            continue;
        }

        // Resolve the translated term for the displayed role name.
        $display_term_id = function_exists("pll_get_term")
            ? pll_get_term($canonical_term_id, $lang)
            : $canonical_term_id;

        $display_term = get_term(
            $display_term_id ?: $canonical_term_id,
            "board_role"
        );

        if (!$display_term || is_wp_error($display_term)) {
            continue;
        }

        $roles[$canonical_term->slug] = [
            "slug" => $canonical_term->slug,
            "name" => $display_term->name,
        ];
    }

    if (empty($roles)) {
        continue;
    }

    // Assign each member to exactly one display group.
    $role_slugs = array_keys($roles);

    if (array_intersect($leadership_roles, $role_slugs)) {
        $group_key = "leadership";
    } elseif (in_array($mascot_role, $role_slugs, true)) {
        $group_key = "mascot";
    } elseif (in_array($deputy_role, $role_slugs, true)) {
        $group_key = "deputies";
    } else {
        $group_key = "board";
    }

    $groups[$group_key]["members"][] = [
        "name"  => get_the_title($post),
        "image" => get_post_thumbnail_id($post),
        "role"  => $group_key === "leadership"
            ? array_values(array_intersect(
                $leadership_roles,
                array_keys($roles)
            ))[0]
            : null,
        "roles" => array_values($roles),
    ];
}

// Sort members by leadership role or surname.
foreach ($groups as $group_key => &$group) {
    if ($group_key === "leadership") {
        usort($group["members"], function ($a, $b) use ($leadership_roles) {
            return array_search($a["role"], $leadership_roles)
                <=> array_search($b["role"], $leadership_roles);
        });

        continue;
    }

    usort($group["members"], function ($a, $b) {
        $surname_a = mb_strtolower(
            preg_replace('/^.*\s/u', '', trim($a["name"]))
        );

        $surname_b = mb_strtolower(
            preg_replace('/^.*\s/u', '', trim($b["name"]))
        );

        $surname_comparison = strnatcmp($surname_a, $surname_b);

        return $surname_comparison !== 0
            ? $surname_comparison
            : strnatcasecmp($a["name"], $b["name"]);
    });
}
unset($group);

// Remove groups without members and pass them to Twig in display order.
$context["groups"] = array_values(array_filter(
    $groups,
    fn($group) => !empty($group["members"])
));

$context["wrapper_attributes"] = get_block_wrapper_attributes([
    "class"                 => "kama-block-board-members min-w-0 max-w-full w-full",
]);

Timber::render(
    "blocks/board-members/board-members.twig",
    $context
);