
<?php

/**
 * Attachment Groups
 */

function ka_register_attachment_groups_meta_box() {
    foreach (["post", "event"] as $post_type) {
        add_meta_box(
            "ka_attachment_groups",
            "Liitteet",
            "ka_render_attachment_groups_meta_box",
            $post_type,
            "normal",
            "default"
        );
    }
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

        <button
            type="button"
            class="button ka-attachment-groups__add"
        >
            Lisää liiteryhmä
        </button>

    </div>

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

    <div class="ka-attachment-group"
        style="margin-block: 1rem; border-block-end: 1px solid darkgray; padding-block-end: 0.5rem;">

        <div class="ka-attachment-group__header">

            <input
                type="text"
                name="ka_attachment_groups[<?php echo esc_attr($index); ?>][title]"
                value="<?php echo esc_attr($title); ?>"
                placeholder="Group title"
                class="regular-text"
            >

            <button
                type="button"
                class="button-link-delete ka-attachment-group__remove"
            >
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

                    <span>
                        <?php echo esc_html(get_the_title($attachment_id)); ?>
                    </span>

                    <button
                        type="button"
                        class="button-link-delete ka-attachment-group__remove-file"
                    >
                        Poista
                    </button>

                    <input
                        type="hidden"
                        name="ka_attachment_groups[<?php echo esc_attr($index); ?>][files][]"
                        value="<?php echo esc_attr($attachment_id); ?>"
                    >

                </li>

            <?php endforeach; ?>

        </ul>

        <button
            type="button"
            class="button ka-attachment-group__add-files"
        >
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

    if (!in_array(get_post_type($post_id), ["post", "event"], true)) {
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