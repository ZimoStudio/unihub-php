document.addEventListener('DOMContentLoaded', () => {

    document.querySelectorAll('form').forEach((form) => {

        form.addEventListener('submit', () => {

            const button = form.querySelector(
                'button[type="submit"]'
            );

            if (button) {

                button.disabled = true;

                button.textContent = 'Sila tunggu…';

            }

        });

    });

});

document.addEventListener('click', function (event) {
    const thumbnail = event.target.closest('.product-thumbnail');

    if (!thumbnail) {
        return;
    }

    const imageUrl = thumbnail.dataset.image;
    const mainImage = document.getElementById('mainProductImage');

    if (!mainImage || !imageUrl) {
        return;
    }

    mainImage.src = imageUrl;

    document
        .querySelectorAll('.product-thumbnail')
        .forEach((item) => {
            item.classList.remove('active');
        });

    thumbnail.classList.add('active');
});


document.addEventListener("click", (event) => {
    const toggle = event.target.closest("[data-password-toggle]");

    if (!toggle) return;

    const inputId = toggle.dataset.passwordToggle;
    const input = document.getElementById(inputId);

    if (!input) return;

    const isPassword = input.type === "password";

    input.type = isPassword ? "text" : "password";

    toggle.innerHTML = isPassword
        ? '<i data-lucide="eye-off"></i>'
        : '<i data-lucide="eye"></i>';

    toggle.setAttribute(
        "aria-label",
        isPassword ? "Hide password" : "Show password"
    );

    if (window.lucide) {
        window.lucide.createIcons();
    }
});

document.querySelectorAll('.toast').forEach((toast) => {
    setTimeout(() => {
        toast.classList.add('is-hiding');

        setTimeout(() => {
            toast.remove();
        }, 300);
    }, 4000);
});
