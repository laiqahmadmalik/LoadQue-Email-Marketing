<div class="contact-modal-overlay"
     id="tagContactsModal"
     data-popup-overlay
     aria-hidden="true">

    <div class="contact-modal tag-contacts-modal">

        <div class="contact-modal-header">
            <div>
                <h2 id="tagContactsTitle">Tag Contacts</h2>
                <p id="tagContactsDescription">
                    View and manage contacts assigned to this tag.
                </p>
            </div>

            <button type="button"
                    class="contact-modal-close"
                    data-popup-close="tagContactsModal"
                    aria-label="Close">
                &times;
            </button>
        </div>

        <div class="contact-form-body">

            <div class="organization-toolbar">
                <input type="search"
                       id="tagContactsSearch"
                       class="search"
                       placeholder="Search contacts...">

                <div id="tagContactsTableInfo" class="table-info">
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
                            <th>Categories</th>
                            <th class="actions-heading">Actions</th>
                        </tr>
                    </thead>

                    <tbody id="tagContactsTable">
                        <tr>
                            <td colspan="5" class="message">
                                Loading contacts...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            @include('components.pagination', [
                'idPrefix' => 'tagContacts'
            ])

        </div>

        <div class="contact-modal-footer">
            <button type="button"
                    class="contact-cancel-btn"
                    data-popup-close="tagContactsModal">
                Close
            </button>
        </div>

    </div>
</div>
