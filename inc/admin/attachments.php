
<?php

/**
 * Attachment Groups
 */

function ka_register_attachment_groups_meta_box() {
    add_meta_box(
        "ka_attachment_groups",
        "Liitteet",
        "ka_render_attachment_groups_meta_box",
        ka_article_post_types(),
        "normal",
        "default"
    );
}
add_action("add_meta_boxes", "ka_register_attachment_groups_meta_box");


/**
 * Render attachment groups.
 */
function ka_render_attachment_groups_meta_box($post) {
    wp_nonce_field(
        "ka_save_attachment_groups",
        "ka_attachment_groups_nonce"
    );

    $groups = get_post_meta(
        $post->ID,
        "_ka_attachment_groups",
        true
    );

    if (!is_array($groups)) {
        $groups = [];
    }
    ?>

    <div class="ka-attachment-groups">

        <div class="ka-attachment-groups__list">

            <?php foreach ($groups as $index => $group): ?>
                <?php ka_render_attachment_group($group, $index); ?>
            <?php endforeach; ?>

        </div>

        <template class="ka-attachment-group-template">
            <?php ka_render_attachment_group([], "__INDEX__"); ?>
        </template>

        <button type="button" class="button ka-attachment-groups__add">
            Lisää liiteryhmä
        </button>

    </div>

    <style>
        .ka-attachment-group {
            margin-block: 12px;
            padding: 12px;
            background: #f6f7f7;
            border: 1px solid #c3c4c7;
            border-radius: 4px;
        }
        .ka-attachment-group__header {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .ka-attachment-group__header input[type="text"] {
            flex: 1 1 auto;
            max-width: 25em;
        }
        .ka-attachment-group__handle {
            color: #787c82;
            cursor: grab;
        }
        .ka-attachment-group__files {
            display: grid;
            gap: 6px;
            margin: 12px 0;
        }
        .ka-attachment-group__files:empty {
            display: none;
        }
        .ka-attachment-group__file {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
            padding: 6px 8px;
            background: #fff;
            border: 1px solid #dcdcde;
            border-radius: 2px;
        }
        .ka-attachment-group__thumb {
            flex: none;
            width: 36px;
            height: 36px;
            object-fit: cover;
        }
        .ka-attachment-group__file-name {
            flex: 1;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .ka-attachment-group__file .button-link-delete {
            margin-inline-start: auto;
        }
    </style>

    <?php
}


/**
 * Render an individual attachment group.
 */
function ka_render_attachment_group($group, $index) {
    $title = $group["title"] ?? "";
    $files = $group["files"] ?? [];

    if (!is_array($files)) {
        $files = [];
    }
    ?>

    <div class="ka-attachment-group">

        <div class="ka-attachment-group__header">
            <span class="ka-attachment-group__handle dashicons dashicons-menu" aria-hidden="true"></span>

            <label class="screen-reader-text">Ryhmän nimi</label>
            <input type="text"
                   name="ka_attachment_groups[<?php echo esc_attr($index); ?>][title]"
                   value="<?php echo esc_attr($title); ?>"
                   placeholder="Ryhmän nimi (esim. sääntömuutos esitys)"
                   class="regular-text">

            <button type="button" class="button-link button-link-delete ka-attachment-group__remove">
                Poista ryhmä
            </button>
        </div>

        <ul class="ka-attachment-group__files">
            <?php foreach ($files as $attachment_id): ?>
                <?php
                $attachment = get_post($attachment_id);
                if (!$attachment || $attachment->post_type !== "attachment") {
                    continue;
                }
                ?>
                <li class="ka-attachment-group__file" data-attachment-id="<?php echo esc_attr($attachment_id); ?>">
                    <?php echo wp_get_attachment_image($attachment_id, [36, 36], true, ["class" => "ka-attachment-group__thumb"]); ?>
                    <span class="ka-attachment-group__file-name">
                    <?php echo esc_html(get_the_title($attachment_id)); ?>
                </span>
                    <button type="button" class="button-link button-link-delete ka-attachment-group__remove-file">
                        Poista
                    </button>
                    <input type="hidden"
                           name="ka_attachment_groups[<?php echo esc_attr($index); ?>][files][]"
                           value="<?php echo esc_attr($attachment_id); ?>">
                </li>
            <?php endforeach; ?>
        </ul>

        <button type="button" class="button ka-attachment-group__add-files">
            Lisää tiedostoja ryhmään
        </button>
    </div>

    <?php
}


/**
 * Save attachment groups.
 */
function ka_save_attachment_groups($post_id) {
    if (
        !isset($_POST["ka_attachment_groups_nonce"]) ||
        !wp_verify_nonce(
            sanitize_text_field(
                wp_unslash($_POST["ka_attachment_groups_nonce"])
            ),
            "ka_save_attachment_groups"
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

    if (!in_array(get_post_type($post_id), ka_article_post_types(), true)) {
        return;
    }

    $submitted = isset($_POST["ka_attachment_groups"])
        ? wp_unslash($_POST["ka_attachment_groups"])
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
        delete_post_meta($post_id, "_ka_attachment_groups");
        return;
    }

    update_post_meta(
        $post_id,
        "_ka_attachment_groups",
        $groups
    );
}
add_action("save_post", "ka_save_attachment_groups");