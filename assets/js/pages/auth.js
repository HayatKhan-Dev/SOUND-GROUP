document.addEventListener("DOMContentLoaded", () => {
    const passwordToggles = document.querySelectorAll("[data-password-toggle]");

    passwordToggles.forEach(toggle => {
        const passwordField = toggle.closest(".password-field")?.querySelector("input");
        const icon = toggle.querySelector("i");

        if (!passwordField || !icon) {
            console.error("Password toggle elements not found.");
            return;
        }

        toggle.addEventListener("click", () => {
            const shouldShow = passwordField.type === "password";
            passwordField.type = shouldShow ? "text" : "password";
            toggle.setAttribute(
                "aria-pressed",
                String(shouldShow)
            );
            toggle.setAttribute(
                "aria-label",
                shouldShow ? "Hide password" : "Show password"
            );
            icon.classList.toggle("fa-eye", !shouldShow);
            icon.classList.toggle("fa-eye-slash", shouldShow);
        });
    });
    console.log("SOUND authentication JavaScript loaded.");
});
