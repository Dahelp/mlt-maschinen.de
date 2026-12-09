"use strict";
(() => {
  const nav = document.querySelector("#main-nav");
  const toggle = document.querySelector("[data-menu-toggle]");
  toggle?.addEventListener("click", () => {
    const open = toggle.getAttribute("aria-expanded") !== "true";
    toggle.setAttribute("aria-expanded", String(open));
    toggle.setAttribute("aria-label", open ? "Menü schließen" : "Menü öffnen");
    nav?.classList.toggle("is-open", open);
  });
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && nav?.classList.contains("is-open")) {
      nav.classList.remove("is-open");
      toggle?.setAttribute("aria-expanded", "false");
      toggle?.setAttribute("aria-label", "Menü öffnen");
      toggle?.focus();
    }
  });
  try {
    const theme = localStorage.getItem("mlt-theme");
    if (
      !document.documentElement.dataset.design &&
      ["light", "dark"].includes(theme)
    )
      document.documentElement.dataset.theme = theme;
  } catch {}
  document
    .querySelector("[data-theme-toggle]")
    ?.addEventListener("click", () => {
      const current =
        document.documentElement.dataset.theme ||
        (matchMedia("(prefers-color-scheme:dark)").matches ? "dark" : "light");
      const next = current === "dark" ? "light" : "dark";
      document.documentElement.dataset.theme = next;
      try {
        localStorage.setItem("mlt-theme", next);
      } catch {}
    });
  const dialog = document.querySelector("[data-gallery-dialog]");
  document.querySelectorAll(".video-picture").forEach((container) => {
    const video = container.querySelector("video");
    const play = container.querySelector("[data-video-play]");
    const error = container.querySelector("[data-video-error]");
    if (!video || !play) return;
    play.hidden = false;
    play.addEventListener("click", async () => {
      try {
        if (error) error.hidden = true;
        await video.play();
      } catch {
        play.hidden = true;
        if (error) error.hidden = false;
      }
    });
    video.addEventListener("playing", () => {
      play.hidden = true;
    });
    video.addEventListener("ended", () => {
      play.hidden = false;
    });
  });
  const items = [...document.querySelectorAll("[data-gallery-item]")];
  const images = [
    ...new Map(
      items.map((item) => [
        item.dataset.image,
        { src: item.dataset.image, alt: item.dataset.alt },
      ]),
    ).values(),
  ];
  let index = 0;
  const display = () => {
    if (!dialog || !images.length) return;
    const image = dialog.querySelector("[data-gallery-image]");
    image.src = images[index].src;
    image.alt = images[index].alt;
    dialog.querySelector("[data-gallery-caption]").textContent =
      images[index].alt;
  };
  items.forEach((item) =>
    item.addEventListener("click", () => {
      index = images.findIndex((image) => image.src === item.dataset.image);
      display();
      dialog.showModal();
    }),
  );
  dialog
    ?.querySelector("[data-gallery-close]")
    ?.addEventListener("click", () => dialog.close());
  dialog
    ?.querySelector("[data-gallery-prev]")
    ?.addEventListener("click", () => {
      index = (index - 1 + images.length) % images.length;
      display();
    });
  dialog
    ?.querySelector("[data-gallery-next]")
    ?.addEventListener("click", () => {
      index = (index + 1) % images.length;
      display();
    });
  dialog?.addEventListener("click", (event) => {
    if (event.target === dialog) dialog.close();
  });
  document.querySelectorAll('form[method="post"]').forEach((form) =>
    form.addEventListener("submit", () => {
      const button = form.querySelector('button[type="submit"]');
      if (button) {
        button.disabled = true;
        button.setAttribute("aria-busy", "true");
      }
    }),
  );
})();
