<div class="contact-modal-overlay"
     id="categoryAddContactsModal"
     data-popup-overlay
     aria-hidden="true">

    <div class="contact-modal category-contacts-modal">

        <div class="contact-modal-header">
            <div>
                <h2 id="categoryAddContactsTitle">Add Contacts</h2>
                <p>Select contacts to assign to this category.</p>
            </div>

            <button type="button"
                    class="contact-modal-close"
                    data-popup-close="categoryAddContactsModal"
                    aria-label="Close">
                &times;
            </button>
        </div>

        <div class="contact-form-body">

            <div class="organization-toolbar">
                <input
                    type="search"
                    id="categoryAddContactsSearch"
                    class="search"
                    placeholder="Search contacts..."
                >

                <div id="categoryAddContactsTableInfo"
                     class="table-info">
                    Loading contacts...
                </div>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>
                                <input type="checkbox"
                                       id="categoryAddContactsSelectAll"
                                       aria-label="Select all contacts on this page">
                            </th>
                            <th>Contact</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Tags</th>
                        </tr>
                    </thead>

                    <tbody id="categoryAddContactsTable">
                        <tr>
                            <td colspan="5" class="message">
                                Loading contacts...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            @include('components.pagination', [
                'idPrefix' => 'categoryAddContacts'
            ])

            <div class="table-info">
                Selected contacts:
                <strong id="categoryAddContactsSelectedCount">0</strong>
            </div>

        </div>

        <div class="contact-modal-footer">
            <button type="button"
                    class="contact-cancel-btn"
                    data-popup-close="categoryAddContactsModal">
                Cancel
            </button>

            <button type="button"
                    class="contact-save-btn"
                    id="assignCategoryContactsBtn"
                    disabled>
                Assign Selected
            </button>
        </div>

    </div>
</div>
