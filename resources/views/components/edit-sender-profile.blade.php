<div class="contact-modal-overlay" id="senderProfileModal" data-popup-overlay aria-hidden="true">

    <div class="contact-modal">

        <div class="contact-modal-header">
            <div>
                <h2>Edit Sender Profile</h2>
                <p>Update your sender name and reply-to email address.</p>
            </div>

            <button
                type="button"
                class="contact-modal-close"
                data-popup-close="senderProfileModal"
                aria-label="Close"
            >&times;</button>
        </div>

        <form
            id="senderProfileForm"
            method="POST"
            action="{{ route('sender-profile.update') }}"
        >
            @csrf
            @method('PUT')

            <div class="contact-form-body">

                <div class="contact-form-grid">

                    <div class="form-group full-width">
                        <label for="sender_name">Sender Name *</label>
                        <input
                            type="text"
                            id="sender_name"
                            name="sender_name"
                            value="{{ old('sender_name', $senderProfile->sender_name) }}"
                            maxlength="255"
                            required
                        >
                        <div class="field-error" id="sender_name_error"></div>
                    </div>

                    <div class="form-group full-width">
                        <label for="from_email">From Email</label>
                        <input
                            type="email"
                            id="from_email"
                            value="{{ $senderProfile->from_email }}"
                            readonly
                        >
                    </div>

                    <div class="form-group full-width">
                        <label for="reply_to_email">Reply-To Email *</label>
                        <input
                            type="email"
                            id="reply_to_email"
                            name="reply_to_email"
                            value="{{ old('reply_to_email', $senderProfile->reply_to_email) }}"
                            maxlength="255"
                            required
                        >
                        <div class="field-error" id="reply_to_email_error"></div>
                    </div>

                </div>

            </div>

            <div class="contact-modal-footer">

                <button
                    type="button"
                    class="contact-cancel-btn"
                    data-popup-close="senderProfileModal"
                >
                    Cancel
                </button>

                <button
                    type="submit"
                    id="saveSenderProfileBtn"
                    class="contact-save-btn"
                >
                    Save Changes
                </button>

            </div>

        </form>

    </div>

</div>
