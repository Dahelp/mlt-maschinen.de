"use strict";
(() => {
    const toggle = document.querySelector("[data-admin-menu]");
    const sidebar = document.querySelector("#admin-sidebar");
    const narrow = matchMedia("(max-width:767px)");
    const setOpen = (open) => {
        if (!sidebar) return;
        sidebar.classList.toggle("is-open", open);
        toggle?.setAttribute("aria-expanded", String(open));
        sidebar.inert = narrow.matches && !open;
    };
    setOpen(false);
    narrow.addEventListener("change", () => setOpen(false));
    toggle?.addEventListener("click", () => setOpen(!sidebar.classList.contains("is-open")));
    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape") {
            setOpen(false);
            toggle?.focus();
        }
    });
    document.querySelectorAll("[data-cover-select]").forEach((select) =>
        select.addEventListener("change", () => {
            const image = select.closest(".panel")?.querySelector("[data-cover-preview]");
            if (image)
                image.src = select.value
                    ? "/media/" + encodeURIComponent(select.value)
                    : "/assets/no-image.svg";
        }),
    );
    document.querySelectorAll("[data-confirm]").forEach((button) =>
        button.addEventListener("click", (event) => {
            if (!confirm(button.dataset.confirm)) event.preventDefault();
        }),
    );
    let dirty = false;
    const editor = document.querySelector("[data-editor-form]");
    editor?.addEventListener("input", () => {
        dirty = true;
    });
    editor?.addEventListener("change", () => {
        dirty = true;
    });
    editor?.addEventListener("submit", () => {
        dirty = false;
    });
    window.addEventListener("beforeunload", (event) => {
        if (dirty) {
            event.preventDefault();
            event.returnValue = "";
        }
    });
    document.querySelectorAll(".media-selector input[type=checkbox]").forEach((input) =>
        input.addEventListener("change", () => {
            const selector = input.closest(".media-selector");
            const count = selector.querySelectorAll("input:checked").length;
            selector.querySelector("summary span").textContent = count + " выбрано";
        }),
    );
})();
