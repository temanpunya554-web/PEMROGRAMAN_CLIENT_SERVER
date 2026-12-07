(() => {
    const navigation = document.querySelector("[data-dashboard-navigation]");
    const toggle = document.querySelector("[data-dashboard-menu-toggle]");
    if (!navigation || !toggle) return;

    const closeButtons = document.querySelectorAll("[data-dashboard-menu-close]");
    const closeNavigation = (restoreFocus = false) => {
        document.body.classList.remove("dashboard-menu-open");
        navigation.setAttribute("aria-hidden", "true");
        navigation.setAttribute("inert", "");
        toggle.setAttribute("aria-expanded", "false");
        toggle.setAttribute("aria-label", "Buka menu navigasi");
        if (restoreFocus) toggle.focus();
    };

    const openNavigation = () => {
        document.body.classList.add("dashboard-menu-open");
        navigation.removeAttribute("aria-hidden");
        navigation.removeAttribute("inert");
        toggle.setAttribute("aria-expanded", "true");
        toggle.setAttribute("aria-label", "Tutup menu navigasi");
        const closeButton = navigation.querySelector(".dashboard-menu-close");
        if (closeButton) closeButton.focus();
    };

    toggle.addEventListener("click", () => {
        if (toggle.getAttribute("aria-expanded") === "true") {
            closeNavigation(true);
        } else {
            openNavigation();
        }
    });

    closeButtons.forEach((button) => {
        button.addEventListener("click", () => closeNavigation(true));
    });

    navigation.addEventListener("click", (event) => {
        if (event.target.closest("a")) closeNavigation(true);
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && toggle.getAttribute("aria-expanded") === "true") {
            closeNavigation(true);
        }
    });
})();
