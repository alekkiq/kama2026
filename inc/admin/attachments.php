
<?php

/**
 * Attachment Groups
 */

function kama_register_attachment_groups_meta_box() {
    add_meta_box(
        "kama_attachment_groups",
        "Liitteet",
        "kama_render_attachment_groups_meta_box",
        kama_article_post_types(),
        "normal",
        "default"
    );
}
add_action("add_meta_boxes", "kama_register_attachment_groups_meta_box");


/**
 * Render attachment groups.
 */
function kama_render_attachment_groups_meta_box($post) {
    wp_nonce_field(
        "kama_save_attachment_groups",
        "kama_attachment_groups_nonce"
    );

    $groups = get_post_meta(
        $post->ID,
        "_kama_attachment_groups",
        true
    );

    if (!is_array($groups)) {
        $groups = [];
    }
    ?>

    <div class="kama-attachment-groups">

        <div class="kama-attachment-groups__list">

            <?php foreach ($groups as $index => $group): ?>
                <?php kama_render_attachment_group($group, $index); ?>
            <?php endforeach; ?>

        </div>

        <template class="kama-attachment-group-template">
            <?php kama_render_attachment_group([], "__INDEX__"); ?>
        </template>

        <button type="button" class="button kama-attachment-groups__add">
            Lisää liiteryhmä
        </button>

    </div>

    <style>
        .kama-attachment-group {
            margin-block: 12px;
            padding: 12px;
            background: #f6f7f7;
            border: 1px solid #c3c4c7;
            border-radius: 4px;
        }
        .kama-attachment-group__header {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .kama-attachment-group__header input[type="text"] {
            flex: 1 1 auto;
            max-width: 25em;
        }
        .kama-attachment-group__handle {
            color: #787c82;
            cursor: grab;
        }
        .kama-attachment-group__files {
            display: grid;
            gap: 6px;
            margin: 12px 0;
        }
        .kama-attachment-group__files:empty {
            display: none;
        }
        .kama-attachment-group__file {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
            padding: 6px 8px;
            background: #fff;
            border: 1px solid #dcdcde;
            border-radius: 2px;
        }
        .kama-attachment-group__thumb {
            flex: none;
            width: 36px;
            height: 36px;
            object-fit: cover;
        }
        .kama-attachment-group__file-name {
            flex: 1;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .kama-attachment-group__file .button-link-delete {
            margin-inline-start: auto;
        }
    </style>

    <?php
}


/**
 * Render an individual attachment group.
 */
function kama_render_attachment_group($group, $index) {
    $title = $group["title"] ?? "";
    $files = $group["files"] ?? [];

    if (!is_array($files)) {
        $files = [];
    }
    ?>

    <div class="kama-attachment-group">

        <div class="kama-attachment-group__header">
            <span class="kama-attachment-group__handle dashicons dashicons-menu" aria-hidden="true"></span>

            <label class="screen-reader-text">Ryhmän nimi</label>
            <input type="text"
                   name="kama_attachment_groups[<?php echo esc_attr($index); ?>][title]"
                   value="<?php echo esc_attr($title); ?>"
                   placeholder="Ryhmän nimi (esim. sääntömuutos esitys)"
                   class="regular-text">

            <button type="button" class="button-link button-link-delete kama-attachment-group__remove">
                Poista ryhmä
            </button>
        </div>

        <ul class="kama-attachment-group__files">
            <?php foreach ($files as $attachment_id): ?>
                <?php
                $attachment = get_post($attachment_id);
                if (!$attachment || $attachment->post_type !== "attachment") {
                    continue;
                }
                ?>
                <li class="kama-attachment-group__file" data-attachment-id="<?php echo esc_attr($attachment_id); ?>">
                    <?php echo wp_get_attachment_image($attachment_id, [36, 36], true, ["class" => "kama-attachment-group__thumb"]); ?>
                    <span class="kama-attachment-group__file-name">
                    <?php echo esc_html(get_the_title($attachment_id)); ?>
                </span>
                    <button type="button" class="button-link button-link-delete kama-attachment-group__remove-file">
                        Poista
                    </button>
                    <input type="hidden"
                           name="kama_attachment_groups[<?php echo esc_attr($index); ?>][files][]"
                           value="<?php echo esc_attr($attachment_id); ?>">
                </li>
            <?php endforeach; ?>
        </ul>

        <button type="button" class="button kama-attachment-group__add-files">
            Lisää tiedostoja ryhmään
        </button>
    </div>

    <?php
}


/**
 * Save attachment groups.
 */
function kama_save_attachment_groups($post_id) {
    if (
        !isset($_POST["kama_attachment_groups_nonce"]) ||
        !wp_verify_nonce(
            sanitize_text_field(
                wp_unslash($_POST["kama_attachment_groups_nonce"])
            ),
            "kama_save_attachment_groups"
        )
    ) {
        return;
    }

    if (
        wp_is_post_revision($post_id) ||
        (defined("DOING_AUTOSAVE") && DOING_AUTOSAVE)
    ) {
        return;
    }

    if (!current_user_can("edit_post", $post_id)) {
        return;
    }

    if (!in_array(get_post_type($post_id), kama_article_post_types(), true)) {
        return;
    }

    $submitted = isset($_POST["kama_attachment_groups"])
        ? wp_unslash($_POST["kama_attachment_groups"])
        : [];

    if (!is_array($submitted)) {
        $submitted = [];
    }

    $groups = [];

    foreach ($submitted as $group) {
        if (!is_array($group)) {
            continue;
        }

        $title = sanitize_text_field($group["title"] ?? "");

        $files = isset($group["files"]) && is_array($group["files"])
            ? array_map("absint", $group["files"])
            : [];

        $files = array_values(array_unique(array_filter(
            $files,
            fn($id) => get_post_type($id) === "attachment"
        )));

        // Ignore completely empty groups.
        if (!$title && !$files) {
            continue;
        }

        $groups[] = [
            "title" => $title,
            "files" => $files,
        ];
    }

    if (!$groups) {
        delete_post_meta($post_id, "_kama_attachment_groups");
        return;
    }

    update_post_meta(
        $post_id,
        "_kama_attachment_groups",
        $groups
    );
}
add_action("save_post", "kama_save_attachment_groups");