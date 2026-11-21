document.addEventListener("DOMContentLoaded", () => {
    const container = document.querySelector(".ka-attachment-groups");

    if (!container || !window.wp?.media) {
        return;
    }

    const list = container.querySelector(".ka-attachment-groups__list");
    const addGroupButton = container.querySelector(".ka-attachment-groups__add");

    /**
     * Create a new attachment group.
     */
    function createGroup() {
        const group = document.createElement("div");

        group.className = "ka-attachment-group";

        group.innerHTML = `
            <div class="ka-attachment-group__header">
                <input
                    type="text"
                    placeholder="Ryhmän nimi (esim. sääntömuutos esitys)"
                    class="regular-text"
                >

                <button
                    type="button"
                    class="button-link-delete ka-attachment-group__remove"
                >
                    Poista ryhmä
                </button>
            </div>

            <ul class="ka-attachment-group__files" style="margin-block: 1rem"></ul>

            <button
                type="button"
                class="button ka-attachment-group__add-files"
                style="margin-block-end: 1.5rem"
            >
                Lisää tiedostoja
            </button>
        `;

        list.appendChild(group);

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
        const files = group.querySelector(".ka-attachment-group__files");

        const id = Number(file.id);

        if (files.querySelector(`input[value="${id}"]`)) {
            return;
        }

        const item = document.createElement("li");
        item.className = "ka-attachment-group__file";
        item.dataset.attachmentId = id;

        const name = document.createElement("span");
        //console.log(file)
        name.textContent = file.filename || file.title;

        const remove = document.createElement("button");
        remove.type = "button";
        remove.className = "button-link-delete ka-attachment-group__remove-file";
        remove.style.marginInlineStart = "0.75rem";
        remove.textContent = "Poista";

        const input = document.createElement("input");
        input.type = "hidden";
        input.value = id;

        item.append(name, remove, input);
        files.appendChild(item);
    }

    /**
     * Event delegation.
     */
    container.addEventListener("click", (event) => {
        const target = event.target;

        // Add group.
        if (target.closest(".ka-attachment-groups__add")) {
            createGroup();
            return;
        }

        // Remove group.
        if (target.closest(".ka-attachment-group__remove")) {
            target.closest(".ka-attachment-group").remove();
            return;
        }

        // Remove file.
        if (target.closest(".ka-attachment-group__remove-file")) {
            target.closest(".ka-attachment-group__file").remove();
            return;
        }

        // Add files.
        if (target.closest(".ka-attachment-group__add-files")) {
            const group = target.closest(".ka-attachment-group");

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
        list.querySelectorAll(".ka-attachment-group").forEach((group, index) => {
            const title = group.querySelector(
                ".ka-attachment-group__header input"
            );

            title.name = `ka_attachment_groups[${index}][title]`;

            group.querySelectorAll(".ka-attachment-group__file").forEach((file) => {
                const input = file.querySelector("input");

                input.name = `ka_attachment_groups[${index}][files][]`;
            });
        });
    });
});