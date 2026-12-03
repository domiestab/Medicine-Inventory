(function () {
    "use strict";

    document.addEventListener("DOMContentLoaded", function () {
        // Dismissible flash messages. Keep keyboard focus nearby after removal.
        document.querySelectorAll("[data-dismiss-alert]").forEach(function (button) {
            button.addEventListener("click", function () {
                const alert = button.closest(".alert");
                if (!alert) {
                    return;
                }

                const group = alert.parentElement;
                alert.remove();

                if (group && group.children.length === 0) {
                    group.remove();
                }

                const heading = document.querySelector("#main h1");
                if (heading) {
                    heading.setAttribute("tabindex", "-1");
                    heading.focus();
                }
            });
        });

        // Show / hide each password field, for example on login and register.
        document.querySelectorAll("[data-password-toggle]").forEach(function (passwordToggle) {
            const targetId = passwordToggle.getAttribute("aria-controls");
            const passwordInput = targetId ? document.getElementById(targetId) : null;

            if (!passwordInput) {
                return;
            }

            passwordToggle.addEventListener("click", function () {
                const isHidden = passwordInput.type === "password";
                passwordInput.type = isHidden ? "text" : "password";
                passwordToggle.setAttribute("aria-pressed", isHidden ? "true" : "false");
                passwordToggle.setAttribute("aria-label", isHidden ? "Hide password" : "Show password");

                const label = passwordToggle.querySelector("[data-toggle-label]");
                if (label) {
                    label.textContent = isHidden ? "Hide" : "Show";
                }

                passwordInput.focus();
                if (isHidden && typeof passwordInput.setSelectionRange === "function") {
                    const length = passwordInput.value.length;
                    passwordInput.setSelectionRange(length, length);
                }
            });
        });

        // Live character count for the description field.
        const description = document.querySelector("[data-description-input]");
        const descriptionCount = document.querySelector("[data-description-count]");

        if (description && descriptionCount) {
            const updateCount = function () {
                descriptionCount.textContent = Array.from(description.value).length.toLocaleString();
            };

            description.addEventListener("input", updateCount);
            updateCount();
        }

        // Focus the validation summary so screen reader users hear the errors.
        const errorSummary = document.querySelector("[data-focus-errors]");
        if (errorSummary) {
            errorSummary.focus();
        }

        // Prevent accidental double submissions while allowing browser validation.
        document.querySelectorAll("form[data-guard-submit]").forEach(function (form) {
            form.addEventListener("submit", function (event) {
                if (form.dataset.submitted === "1") {
                    event.preventDefault();
                    return;
                }

                form.dataset.submitted = "1";
            });
        });

        window.addEventListener("pageshow", function () {
            document.querySelectorAll("form[data-guard-submit]").forEach(function (form) {
                delete form.dataset.submitted;
            });
        });
    });
})();
