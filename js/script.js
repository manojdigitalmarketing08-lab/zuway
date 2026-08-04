// Uses event delegation (not direct querySelector + addEventListener) because
// the header/footer markup is injected asynchronously after this script runs
// (see loadComponent() in index.html) — the elements below don't exist yet
// at DOMContentLoaded, so binding listeners directly to them silently fails.

function openMenu() {
    const nav = document.querySelector(".main-nav");
    const btn = document.querySelector(".menu-toggle");
    const backdrop = document.querySelector(".nav-backdrop");
    if (!nav || !btn || !backdrop) return;
    nav.classList.add("active");
    btn.classList.add("active");
    backdrop.classList.add("active");
    document.body.style.overflow = "hidden";
}

function closeMenu() {
    const nav = document.querySelector(".main-nav");
    const btn = document.querySelector(".menu-toggle");
    const backdrop = document.querySelector(".nav-backdrop");
    if (!nav || !btn || !backdrop) return;
    nav.classList.remove("active");
    btn.classList.remove("active");
    backdrop.classList.remove("active");
    document.body.style.overflow = "";
}

document.addEventListener("click", function (e) {
    if (e.target.closest(".menu-toggle")) {
        const nav = document.querySelector(".main-nav");
        nav && nav.classList.contains("active") ? closeMenu() : openMenu();
        return;
    }
    if (e.target.closest(".nav-backdrop")) {
        closeMenu();
        return;
    }
    if (e.target.closest(".main-nav a")) {
        closeMenu();
    }
});

document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") closeMenu();
});
