<?php

/**
 * Custom framework for building ACF-like options pages with fields
 *
 * Options page fields can be accessed with `options_{field_name}`
 *
 * @package KaMA_Theme
 * @since 3.5.0
 */

defined("ABSPATH") || exit;

const KAMA_OPTIONS_PREFIX = "options_";

function kama_options_registry(?array $add = null): array {
    static $pages = [];

    if ($add) {
        $pages[$add["menu_slug"]] = $add;
    }

    return $pages;
}

function kama_register_options_page(array $args): void {
    $args = wp_parse_args($args, [
        "page_title"  => "Options",
        "menu_title"  => "",
        "menu_slug"   => "theme-options",
        "submenu_title" => "",
        "parent_slug" => "",                       // empty = top-level menu
        "capability"  => "edit_posts",             // same default as ACF
        "icon_url"    => "dashicons-admin-generic",
        "position"    => null,
        "sections"    => [],
    ]);
    $args["menu_title"] = $args["menu_title"] ?: $args["page_title"];

    kama_options_registry($args);
}

add_action("admin_menu", function() {
    foreach (kama_options_registry() as $page) {
        $render = function () use ($page) {
            kama_options_render_page($page);
        };

        if ($page["parent_slug"]) {
            $hook = add_submenu_page(
                $page["parent_slug"], $page["page_title"], $page["menu_title"], $page["capability"], $page["menu_slug"], $render
            );
        } else {
            $hook = add_menu_page(
                $page["page_title"], $page["menu_title"], $page["capability"], $page["menu_slug"], $render, $page["icon_url"], $page["position"]
            );

            // Rename the auto-generated first submenu item (otherwise it repeats the top-level label)
            if ($page["submenu_title"]) {
                add_submenu_page(
                    $page["menu_slug"], $page["page_title"], $page["submenu_title"], $page["capability"], $page["menu_slug"], $render
                );
            }
        }

        if ($hook) {
            add_action("load-$hook", function() use ($page) {
                kama_options_handle_save($page);
            });
        }
    }
});

function kama_get_option(string $field_name, $default = "") {
    $value = get_option(KAMA_OPTIONS_PREFIX . $field_name, null);
    return (null === $value || "" === $value) ? $default : $value;
}

function kama_options_sanitize_field(array $field, $value) {
    if (isset($field["sanitize_callback"]) && is_callable($field["sanitize_callback"])) {
        return call_user_func($field["sanitize_callback"], $value);
    }

    $value = is_scalar($value) ? (string) $value : "";

    switch ($field["type"] ?? "text") {
        case "textarea":
            return sanitize_textarea_field($value);
        case "email":
            return sanitize_email($value);
        case "url":
            return esc_url_raw($value);
        case "number":
            return is_numeric($value) ? $value + 0 : "";
        case "checkbox":
            return "1" === $value ? "1" : "";
        case "date":
            $d = DateTime::createFromFormat("!Y-m-d", $value);
            return ($d && $d->format("Y-m-d") === $value) ? $value : "";
        case "time":
            return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) ? $value : "";
        default:
            return sanitize_text_field($value);
    }
}

function kama_options_handle_save(array $page): void {
    if ("POST" !== ($_SERVER["REQUEST_METHOD"] ?? "") || !isset($_POST["kama_options_nonce"])) {
        return;
    }

    $nonce = sanitize_text_field(wp_unslash($_POST["kama_options_nonce"]));

    if (!wp_verify_nonce($nonce, "kama_options_" . $page["menu_slug"])) {
        wp_die(esc_html__("Security check failed.", "ka"), "", ["response" => 403,]);
    }
    if (!current_user_can($page["capability"])) {
        wp_die(esc_html__("You do not have permission to perform this action.", "ka"), "", ["response" => 403,]);
    }

    $input = isset($_POST["kama_fields"]) ? wp_unslash($_POST["kama_fields"]) : [];

    foreach ($page["sections"] as $section) {
        foreach ($section["fields"] as $field) {
            $raw = $input[$field["name"]] ?? "";
            update_option(
                KAMA_OPTIONS_PREFIX . $field["name"],
                kama_options_sanitize_field($field, $raw),
                false
            );
        }
    }

    wp_safe_redirect(add_query_arg("updated", "1", menu_page_url($page["menu_slug"], false)));
    exit;
}

function kama_options_render_field(array $field): void {
    $name = $field["name"];
    $type = $field["type"] ?? "text";
    $id = "kama-field-$name";
    $value = get_option(KAMA_OPTIONS_PREFIX . $name, $field["default"] ?? "");
    $attrs = sprintf(
        'id="%s" name="kama_fields[%s]" placeholder="%s"',
        esc_attr( $id ),
        esc_attr( $name ),
        esc_attr( $field["placeholder"] ?? "" )
    );

    if ($type === "checkbox") {
        printf(
            '<label><input type="checkbox" id="%s" name="kama_fields[%s]" value="1" %s> %s</label>',
            esc_attr($id), esc_attr($name), checked($value, "1", false),
            esc_html($field["checkbox_label"] ?? "Yes")
        );
    } elseif ($type === "textarea") {
        printf(
            '<textarea %s rows="%d" class="large-text">%s</textarea>',
            $attrs, (int)($field['rows'] ?? 6), esc_textarea($value)
        );
    } else {
        printf(
            '<input type="%s" %s value="%s" class="large-text">',
            esc_attr( in_array( $type, [ "email", "url", "number", "date", "time" ], true ) ? $type : "text" ),
            $attrs, esc_attr( $value )
        );
    }

    if (!empty($field["instructions"])) {
        echo '<p class="description">' . wp_kses_post( $field["instructions"] ) . '</p>';
    }
}

function kama_options_render_page(array $page): void {
    ?>
    <div class="wrap">
        <h1><?php echo esc_html( $page['page_title'] ); ?></h1>

        <?php if ( isset( $_GET['updated'] ) ) : ?>
            <div class="notice notice-success is-dismissible"><p>Asetukset päivitetty.</p></div>
        <?php endif; ?>

        <form method="post" action="">
            <?php wp_nonce_field( 'kama_options_' . $page['menu_slug'], 'kama_options_nonce' ); ?>

            <div id="poststuff">
                <div id="post-body" class="metabox-holder columns-2">

                    <div id="postbox-container-1" class="postbox-container">
                        <div class="postbox">
                            <div class="postbox-header"><h2 class="hndle">Tallenna</h2></div>
                            <div class="inside">
                                <?php submit_button( 'Päivitä', 'primary large', 'submit', false ); ?>
                            </div>
                        </div>
                    </div>

                    <div id="postbox-container-2" class="postbox-container">
                        <?php foreach ( $page['sections'] as $section ) : ?>
                            <div class="postbox">
                                <div class="postbox-header">
                                    <h2 class="hndle"><?php echo esc_html( $section['title'] ); ?></h2>
                                </div>
                                <div class="inside">
                                    <table class="form-table" role="presentation">
                                        <?php foreach ( $section['fields'] as $field ) : ?>
                                            <tr>
                                                <th scope="row">
                                                    <label for="kama-field-<?php echo esc_attr( $field['name'] ); ?>">
                                                        <?php echo esc_html( $field['label'] ); ?>
                                                    </label>
                                                </th>
                                                <td><?php kama_options_render_field( $field ); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </table>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                </div>
            </div>
        </form>
    </div>
    <?php
}