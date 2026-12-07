
document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('senderProfileForm');

    if (!form) return;

    const saveButton =
        document.getElementById('saveSenderProfileBtn') ||
        form.querySelector('.sender-profile-save-btn');

    const modalId = 'senderProfileModal';
    const isModalForm = !!document.getElementById(modalId);

    if (!saveButton) return;

    form.noValidate = true;

    const fields = ['sender_name', 'reply_to_email'];

    function getXsrfToken() {
        const cookie = document.cookie
            .split('; ')
            .find(row => row.startsWith('XSRF-TOKEN='));

        return cookie
            ? decodeURIComponent(cookie.split('=').slice(1).join('='))
            : null;
    }

    function getHeaders() {
        const headers = {
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        };

        const token = getXsrfToken();

        if (token) {
            headers['X-XSRF-TOKEN'] = token;
        }

        return headers;
    }

    function clearFieldError(field) {
        const input = document.getElementById(field);
        const errorElement = document.getElementById(field + '_error');

        if (input) {
            input.classList.remove('is-invalid');
            input.removeAttribute('aria-invalid');
        }

        if (errorElement) {
            errorElement.textContent = '';
            errorElement.classList.remove('is-visible');
        }
    }

    function clearAllFieldErrors() {
        fields.forEach(clearFieldError);
    }

    function showFieldError(field, message) {
        const input = document.getElementById(field);
        const errorElement = document.getElementById(field + '_error');

        if (!input || !errorElement) return false;

        input.classList.add('is-invalid');
        input.setAttribute('aria-invalid', 'true');

        errorElement.textContent = message;
        errorElement.classList.add('is-visible');

        return true;
    }

    function getValidationErrors(result) {
        if (!Array.isArray(result.messages)) {
            return [];
        }

        return result.messages
            .filter(item => item && item.type === 'error' && item.message)
            .map(item => ({
                field: item.field || null,
                message: item.message
            }));
    }

    fields.forEach(function (field) {
        const input = document.getElementById(field);

        if (input) {
            input.addEventListener('input', function () {
                clearFieldError(field);
            });
        }
    });

    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        clearAllFieldErrors();

        const senderName = document.getElementById('sender_name')?.value.trim();
        const replyToEmail = document.getElementById('reply_to_email')?.value.trim();

        if (!senderName || !replyToEmail) {
            AppConfirmation.error(
                'Please complete all required fields.',
                'Missing Information'
            );
            return;
        }

        const originalButtonText = saveButton.textContent;

        saveButton.disabled = true;
        saveButton.textContent = 'Saving...';

        try {
            const response = await fetch(form.action, {
                method: 'PUT',
                headers: getHeaders(),
                credentials: 'same-origin',
                body: JSON.stringify({
                    sender_name: senderName,
                    reply_to_email: replyToEmail
                })
            });

            const result = await response.json();

            if (!response.ok || result.success !== true) {

                const validationErrors = getValidationErrors(result);

                if (response.status === 422 && validationErrors.length > 0) {
                    const unhandledErrors = [];

                    validationErrors.forEach(function (error) {
                        const displayed = fields.includes(error.field)
                            ? showFieldError(error.field, error.message)
                            : false;

                        if (!displayed) {
                            unhandledErrors.push(error);
                        }
                    });

                    if (unhandledErrors.length > 0) {
                        await AppConfirmation.messages(
                            unhandledErrors,
                            'Please Check Your Information'
                        );
                    }

                    return;
                }

                const serverMessages = Array.isArray(result.messages)
                    ? result.messages.filter(item => item && item.message)
                    : [];

                if (serverMessages.length > 0) {
                    await AppConfirmation.messages(
                        serverMessages,
                        'Unable to Update Sender Profile'
                    );
                } else {
                    AppConfirmation.error(
                        'Unable to update Sender Profile. Please try again.',
                        'Something went wrong'
                    );
                }

                return;
            }

            if (
                isModalForm &&
                window.PopUpForms &&
                typeof window.PopUpForms.close === 'function'
            ) {
                window.PopUpForms.close(modalId);
            }

            const successMessage = Array.isArray(result.messages)
                ? result.messages.find(item => item.type === 'success')
                : null;

            await AppConfirmation.success(
                successMessage?.message || 'Sender Profile updated successfully.',
                'Sender Profile Updated'
            );

            const successUrl = form.dataset.successUrl;

            if (successUrl) {
                window.location.href = successUrl;
            } else {
                window.location.reload();
            }

        } catch (error) {
            AppConfirmation.error(
                'Unable to complete your request. Please try again.',
                'Something went wrong'
            );
        } finally {
            saveButton.disabled = false;
            saveButton.textContent = originalButtonText;
        }
    });

});
