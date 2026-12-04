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

        // Swap broken medicine photos for the neutral placeholder.
        document.querySelectorAll("[data-medicine-image]").forEach(function (image) {
            const showPlaceholder = function () {
                const thumb = image.closest("[data-image-thumb]");
                if (!thumb) {
                    return;
                }

                thumb.classList.add("is-missing");
                thumb.setAttribute("role", "img");
                thumb.setAttribute("aria-label", thumb.getAttribute("data-fallback-label") || "Image unavailable");
                image.remove();
            };

            image.addEventListener("error", showPlaceholder);

            if (image.complete && image.naturalWidth === 0) {
                showPlaceholder();
            }
        });

        // Preview a selected medicine photo before the form is submitted.
        const imageInput = document.querySelector("[data-image-input]");
        const imagePreview = document.querySelector("[data-image-preview]");
        const imageError = document.querySelector("[data-image-error]");

        if (imageInput && imagePreview) {
            const allowed = ["image/jpeg", "image/png", "image/webp"];
            const maxBytes = Number(imageInput.getAttribute("data-max-bytes") || 2097152);

            imageInput.addEventListener("change", function () {
                if (imageError) {
                    imageError.hidden = true;
                    imageError.textContent = "";
                }

                const file = imageInput.files && imageInput.files[0];
                if (!file) {
                    return;
                }

                let message = "";
                if (allowed.indexOf(file.type) === -1) {
                    message = "Choose a JPG, PNG or WebP image.";
                } else if (file.size > maxBytes) {
                    message = "The image is larger than the 2 MB limit.";
                }

                if (message !== "") {
                    if (imageError) {
                        imageError.textContent = message;
                        imageError.hidden = false;
                    }
                    imageInput.value = "";
                    return;
                }

                let thumb = imagePreview.querySelector(".medicine-thumb");
                if (!thumb) {
                    thumb = document.createElement("span");
                    thumb.className = "medicine-thumb medicine-thumb--form";
                    imagePreview.appendChild(thumb);
                }

                thumb.classList.remove("is-missing");
                thumb.removeAttribute("role");
                thumb.removeAttribute("aria-label");

                let image = thumb.querySelector("img");
                if (!image) {
                    image = document.createElement("img");
                    image.setAttribute("decoding", "async");
                    thumb.insertBefore(image, thumb.firstChild);
                }

                const objectUrl = URL.createObjectURL(file);
                image.alt = "Preview of " + file.name;
                image.src = objectUrl;
                image.addEventListener("load", function () {
                    URL.revokeObjectURL(objectUrl);
                }, { once: true });
            });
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
