<div class="contact-modal-overlay"
     id="categoryContactsModal"
     data-popup-overlay
     aria-hidden="true">

    <div class="contact-modal category-contacts-modal">

        <div class="contact-modal-header">
            <div>
                <h2 id="categoryContactsTitle">Category Contacts</h2>
                <p id="categoryContactsDescription">
                    View and manage contacts assigned to this category.
                </p>
            </div>

            <button type="button"
                    class="contact-modal-close"
                    data-popup-close="categoryContactsModal"
                    aria-label="Close">
                &times;
            </button>
        </div>

        <div class="contact-form-body">

            <div class="organization-toolbar">
                <input
                    type="search"
                    id="categoryContactsSearch"
                    class="search"
                    placeholder="Search contacts..."
                >

                <div id="categoryContactsTableInfo" class="table-info">
                    Loading contacts...
                </div>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Contact</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Tags</th>
                            <th class="actions-heading">Actions</th>
                        </tr>
                    </thead>

                    <tbody id="categoryContactsTable">
                        <tr>
                            <td colspan="5" class="message">
                                Loading contacts...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            @include('components.pagination', [
                'idPrefix' => 'categoryContacts'
            ])

        </div>

        <div class="contact-modal-footer">
            <button type="button"
                    class="contact-cancel-btn"
                    data-popup-close="categoryContactsModal">
                Close
            </button>
        </div>

    </div>
</div>
