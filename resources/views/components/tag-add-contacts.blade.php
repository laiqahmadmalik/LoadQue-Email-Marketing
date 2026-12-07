<div class="contact-modal-overlay"
     id="tagAddContactsModal"
     data-popup-overlay
     aria-hidden="true">

    <div class="contact-modal tag-contacts-modal">

        <div class="contact-modal-header">
            <div>
                <h2 id="tagAddContactsTitle">Add Contacts</h2>
                <p>Select contacts to assign to this tag.</p>
            </div>

            <button type="button"
                    class="contact-modal-close"
                    data-popup-close="tagAddContactsModal"
                    aria-label="Close">
                &times;
            </button>
        </div>

        <div class="contact-form-body">

            <div class="organization-toolbar">
                <input
                    type="search"
                    id="tagAddContactsSearch"
                    class="search"
                    placeholder="Search contacts..."
                >

                <div id="tagAddContactsTableInfo"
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
                                       id="tagAddContactsSelectAll"
                                       aria-label="Select all contacts on this page">
                            </th>
                            <th>Contact</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Categories</th>
                        </tr>
                    </thead>

                    <tbody id="tagAddContactsTable">
                        <tr>
                            <td colspan="5" class="message">
                                Loading contacts...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            @include('components.pagination', [
                'idPrefix' => 'tagAddContacts'
            ])

            <div class="table-info">
                Selected contacts:
                <strong id="tagAddContactsSelectedCount">0</strong>
            </div>

        </div>

        <div class="contact-modal-footer">
            <button type="button"
                    class="contact-cancel-btn"
                    data-popup-close="tagAddContactsModal">
                Cancel
            </button>

            <button type="button"
                    class="contact-save-btn"
                    id="assignTagContactsBtn"
                    disabled>
                Assign Selected
            </button>
        </div>

    </div>
</div>
