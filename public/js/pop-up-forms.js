
document.addEventListener('DOMContentLoaded', function () {

    function open(modalId) {
        const modal = document.getElementById(modalId);

        if (!modal) {
            console.error(`Popup "${modalId}" was not found.`);
            return;
        }

        // Move focus outside the popup being hidden.
        const activeElement = document.activeElement;

        document.querySelectorAll('[data-popup-overlay].show')
            .forEach(function (openModal) {

                if (openModal.id !== modalId) {

                    if (openModal.contains(activeElement)) {
                        activeElement.blur();
                    }

                    openModal.classList.remove('show');
                    openModal.setAttribute('aria-hidden', 'true');
                }
            });
        //console.log('OPEN:', modalId);
        modal.classList.add('show');
        modal.setAttribute('aria-hidden', 'false');

        document.body.style.overflow = 'hidden';

        // Focus the first suitable interactive element.
        const focusTarget = modal.querySelector(
            'button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled])'
        );

        if (focusTarget) {
            focusTarget.focus({ preventScroll: true });
        }
    }

    function close(modalId) {
        const modal = document.getElementById(modalId);

        if (!modal) return;

        // Remove focus from elements inside the popup before hiding it.
        if (modal.contains(document.activeElement)) {
            document.activeElement.blur();
        }

        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');

        if (!document.querySelector('[data-popup-overlay].show')) {
            document.body.style.overflow = '';
        }
    }

    function reset(formId) {
        const form = document.getElementById(formId);

        if (form) {
            form.reset();
        }
    }

    window.PopUpForms = {
        open,
        close,
        reset
    };

    // Close buttons
    document.addEventListener('click', function (event) {
        const closeButton = event.target.closest('[data-popup-close]');

        if (closeButton) {
            close(closeButton.dataset.popupClose);
        }
    });

    // Escape key
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            document.querySelectorAll('[data-popup-overlay].show')
                .forEach(function (modal) {
                    close(modal.id);
                });
        }
    });

});
