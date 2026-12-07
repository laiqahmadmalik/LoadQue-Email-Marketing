<div class="contact-modal-overlay"
     id="categoryModal"
     data-popup-overlay
     aria-hidden="true">

    <div class="contact-modal">

        <div class="contact-modal-header">
            <div>
                <h2 id="categoryModalTitle">Add Category</h2>
                <p>Enter a name and optional description for this category.</p>
            </div>

            <button type="button"
                    class="contact-modal-close"
                    data-popup-close="categoryModal"
                    aria-label="Close">
                &times;
            </button>
        </div>

        <form id="categoryForm" novalidate>

            <input type="hidden" id="categoryCode">

            <div class="contact-form-body">
                <div class="contact-form-grid">

                    <div class="form-group full-width">
                        <label for="categoryName">Category Name *</label>
                        <input type="text"
                               id="categoryName"
                               maxlength="255"
                               required>
                        <div class="field-error" id="categoryName_error"></div>
                    </div>

                    <div class="form-group full-width">
                        <label for="categoryDescription">Description</label>
                        <textarea id="categoryDescription"
                                  maxlength="5000"
                                  rows="4"></textarea>
                        <div class="field-error"
                             id="categoryDescription_error"></div>
                    </div>

                </div>
            </div>

            <div class="contact-modal-footer">

                <button type="button"
                        class="contact-cancel-btn"
                        data-popup-close="categoryModal">
                    Cancel
                </button>

                <button type="submit"
                        class="contact-save-btn"
                        id="saveCategoryBtn">
                    Save Category
                </button>

            </div>

        </form>
    </div>
</div>