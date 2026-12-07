<div class="contact-modal-overlay"
     id="tagModal"
     data-popup-overlay
     aria-hidden="true">

    <div class="contact-modal">

        <div class="contact-modal-header">
            <div>
                <h2 id="tagModalTitle">Add Tag</h2>
                <p>Enter a name for this tag.</p>
            </div>

            <button type="button"
                    class="contact-modal-close"
                    data-popup-close="tagModal"
                    aria-label="Close">
                &times;
            </button>
        </div>

        <form id="tagForm" novalidate>

            <input type="hidden" id="tagCode">

            <div class="contact-form-body">
                <div class="contact-form-grid">

                    <div class="form-group full-width">
                        <label for="tagName">Tag Name *</label>
                        <input type="text"
                               id="tagName"
                               maxlength="255"
                               required>
                        <div class="field-error" id="tagName_error"></div>
                    </div>

                </div>
            </div>

            <div class="contact-modal-footer">

                <button type="button"
                        class="contact-cancel-btn"
                        data-popup-close="tagModal">
                    Cancel
                </button>

                <button type="submit"
                        class="contact-save-btn"
                        id="saveTagBtn">
                    Save Tag
                </button>

            </div>

        </form>
    </div>
</div>
