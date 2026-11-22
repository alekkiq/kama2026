document.addEventListener("DOMContentLoaded", () => {
    const container = document.querySelector(".kama-attachment-groups");

    if (!container || !window.wp?.media) {
        return;
    }

    const list = container.querySelector(".kama-attachment-groups__list");
    const addGroupButton = container.querySelector(".kama-attachment-groups__add");
    const template = container.querySelector(".kama-attachment-group-template");

    function createGroup() {
        const group = template.content.firstElementChild.cloneNode(true);
        list.appendChild(group);
        group.querySelector("input[type=text]").focus();
        return group;
    }

    /**
     * Open the WordPress Media Library.
     */
    function openMediaLibrary(onSelect) {
        const frame = wp.media({
            title: "Select attachments",
            button: {
                text: "Add selected files",
            },
            multiple: true,
        });

        frame.on("open", () => {
            frame.state().get("selection").reset();
        });

        frame.on("select", () => {
            const selection = frame.state().get("selection");

            selection.each((attachment) => {
                onSelect(attachment.toJSON());
            });
        });

        frame.open();
    }

    /**
     * Add a file to a group.
     */
    function addFile(group, file) {
        const files = group.querySelector(".kama-attachment-group__files");
        const id = Number(file.id);

        if (files.querySelector(`input[value="${id}"]`)) {
            return;
        }

        const item = document.createElement("li");
        item.className = "kama-attachment-group__file";
        item.dataset.attachmentId = id;

        const thumb = document.createElement("img");
        thumb.className = "kama-attachment-group__thumb";
        thumb.src = file.sizes?.thumbnail?.url || file.icon;
        thumb.alt = "";

        const name = document.createElement("span");
        name.className = "kama-attachment-group__file-name";
        name.textContent = file.title || file.filename;   // same label as PHP

        const remove = document.createElement("button");
        remove.type = "button";
        remove.className = "button-link button-link-delete kama-attachment-group__remove-file";
        remove.textContent = "Poista";

        const input = document.createElement("input");
        input.type = "hidden";
        input.value = id;

        item.append(thumb, name, remove, input);
        files.appendChild(item);
    }

    /**
     * Event delegation.
     */
    container.addEventListener("click", (event) => {
        const target = event.target;

        // Add group.
        if (target.closest(".kama-attachment-groups__add")) {
            createGroup();
            return;
        }

        // Remove group.
        if (target.closest(".kama-attachment-group__remove")) {
            target.closest(".kama-attachment-group").remove();
            return;
        }

        // Remove file.
        if (target.closest(".kama-attachment-group__remove-file")) {
            target.closest(".kama-attachment-group__file").remove();
            return;
        }

        // Add files.
        if (target.closest(".kama-attachment-group__add-files")) {
            const group = target.closest(".kama-attachment-group");

            openMediaLibrary((file) => {
                addFile(group, file);
            });
        }
    });

    /**
     * Re-index fields before submitting.
     */
    const form = container.closest("form");

    form?.addEventListener("submit", () => {
        list.querySelectorAll(".kama-attachment-group").forEach((group, index) => {
            const title = group.querySelector(
                ".kama-attachment-group__header input"
            );

            title.name = `kama_attachment_groups[${index}][title]`;

            group.querySelectorAll(".kama-attachment-group__file").forEach((file) => {
                const input = file.querySelector("input");

                input.name = `kama_attachment_groups[${index}][files][]`;
            });
        });
    });
});