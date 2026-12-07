document.addEventListener('DOMContentLoaded', function () {

    // ==========================================
    // TAGS - ELEMENTS AND STATE
    // ==========================================

    const tagsTable = document.getElementById('tagsTable');
    const tagSearch = document.getElementById('tagSearch');
    const tagTableInfo = document.getElementById('tagTableInfo');

    const addTagBtn = document.getElementById('addTagBtn');
    const tagModal = document.getElementById('tagModal');
    const tagForm = document.getElementById('tagForm');
    const tagCodeInput = document.getElementById('tagCode');
    const tagNameInput = document.getElementById('tagName');
    const tagModalTitle = document.getElementById('tagModalTitle');
    const saveTagBtn = document.getElementById('saveTagBtn');
    const tagNameError = document.getElementById('tagName_error');

    const previousBtn = document.getElementById('tagsPreviousBtn');
    const nextBtn = document.getElementById('tagsNextBtn');
    const pageInfo = document.getElementById('tagsPageInfo');
    const perPageSelect = document.getElementById('tagsPerPage');

    const canManageTags =
        document.querySelector('[data-can-manage-tags]')
            ?.dataset.canManageTags === 'true';

    const removeContactConfirmation =
        document.querySelector('[data-can-manage-tags]')
         ?.dataset.removeContactConfirmation || '';
    const deleteEmptyTagConfirmation =
        document.querySelector('[data-can-manage-tags]')
            ?.dataset.deleteEmptyConfirmation || '';

    const deleteAssignedTagConfirmation =
        document.querySelector('[data-can-manage-tags]')
            ?.dataset.deleteAssignedConfirmation || '';
    let tags = [];
    let tagsByCode = {};

    let currentPage = 1;
    let lastPage = 1;

    let searchTimer = null;

    let currentTagCode = null;
    let currentTagContactsPage = 1;
    let selectedTagContactIds = new Set();
    let availableTagContactIds = [];

    let tagAddContactsSearchTimer = null;
    let tagContactsSearchTimer = null;
    // ==========================================
    // SHARED HELPERS
    // ==========================================

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function getHeaders(includeJson = false) {

        const headers = {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        };

        if (includeJson) {
            headers['Content-Type'] = 'application/json';
        }

        const csrfToken = document.querySelector(
            'meta[name="csrf-token"]'
        )?.getAttribute('content');

        if (csrfToken) {
            headers['X-CSRF-TOKEN'] = csrfToken;
        }

        return headers;
    }

    function getResponseMessage(result) {

        if (Array.isArray(result?.messages)) {
            return result.messages[0]?.message || null;
        }

        if (typeof result?.messages === 'string') {
            return result.messages;
        }

        return result?.message || null;
    }

    function getErrorMessage(error) {
        if (error?.message && error.message !== 'Failed to fetch') {
            return error.message;
        }

        return 'Unable to complete your request. Please try again.';
    }

    function formatDate(dateValue) {

        if (!dateValue) return '—';

        return new Date(dateValue).toLocaleDateString();
    }

    // ==========================================
    // LOAD TAGS
    // ==========================================

    async function loadTags() {

        if (!tagsTable || !tagTableInfo) return;

        const search = tagSearch?.value.trim() || '';
        const perPage = perPageSelect?.value || 25;

        tagsTable.innerHTML = `
            <tr>
                <td colspan="4" class="message">
                    Loading tags...
                </td>
            </tr>
        `;

        try {

            const params = new URLSearchParams({
                search: search,
                per_page: perPage,
                page: currentPage
            });

            const response = await fetch(
                `/api/v1/contact-tags?${params.toString()}`,
                {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: getHeaders()
                }
            );

            const result = await response.json();

            if (!response.ok) {
                throw new Error(
                    getResponseMessage(result) ||
                    'The server could not complete the request.'
                );
            }

            tags = result.data || [];
            tagsByCode = {};

            tags.forEach(tag => {
                tagsByCode[tag.tag_code] = tag;
            });

            const meta = result.meta || {};

            currentPage = meta.current_page || 1;
            lastPage = meta.last_page || 1;

            renderTags(tags);

            tagTableInfo.textContent =
                `Showing ${meta.from || 0}–${meta.to || 0} of ${meta.total || 0} tags`;

            if (pageInfo) {
                pageInfo.textContent =
                    `Page ${currentPage} of ${lastPage}`;
            }

            if (previousBtn) {
                previousBtn.disabled = currentTagContactsPage <= 1;
            }

            if (nextBtn) {
                nextBtn.disabled = currentTagContactsPage >= lastPage;
            }

        } catch (error) {

            console.error('Tags loading error:', error);

            tagsTable.innerHTML = `
                <tr>
                    <td colspan="4" class="message">
                        ${escapeHtml(getErrorMessage(error))}
                    </td>
                </tr>
            `;

            tagTableInfo.textContent = 'Error loading tags';

            await window.AppConfirmation.error(
                getErrorMessage(error)
            );
        }
    }


    function viewIcon(tagCode) {
        return `
            <button type="button" class="action-btn view-btn"
                data-action="view"
                data-code="${escapeHtml(tagCode)}"
                data-tooltip="View Contacts"
                aria-label="View tag contacts">
                <svg viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                    <circle cx="12" cy="12" r="3"/>
                </svg>
            </button>
        `;
    }

    function addContactIcon(tagCode) {
        return `
            <button type="button" class="action-btn add-contact-btn"
                data-action="add-contact"
                data-code="${escapeHtml(tagCode)}"
                data-tooltip="Add Contacts"
                aria-label="Add contacts to tag">
                <svg viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                    <circle cx="10" cy="7" r="4"/>
                    <path d="M20 8v6"/>
                    <path d="M23 11h-6"/>
                </svg>
            </button>
        `;
    }

    function editIcon(tagCode) {
        return `
            <button type="button" class="action-btn edit-btn"
                data-action="edit"
                data-code="${escapeHtml(tagCode)}"
                data-tooltip="Edit"
                aria-label="Edit tag">
                <svg viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 20h9"/>
                    <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"/>
                </svg>
            </button>
        `;
    }

    function deleteIcon(tagCode) {
        return `
            <button type="button" class="action-btn delete-btn"
                data-action="delete"
                data-code="${escapeHtml(tagCode)}"
                data-tooltip="Delete"
                aria-label="Delete tag">
                <svg viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 6h18"/>
                    <path d="M8 6V4h8v2"/>
                    <path d="m19 6-1 14H6L5 6"/>
                    <path d="M10 11v5"/>
                    <path d="M14 11v5"/>
                </svg>
            </button>
        `;
    }


    // ==========================================
    // RENDER TAGS
    // ==========================================


    function renderTags(tagList) {

        if (!tagList.length) {
            tagsTable.innerHTML = `
                <tr>
                    <td colspan="4" class="message">No tags found.</td>
                </tr>
            `;
            return;
        }

        tagsTable.innerHTML = tagList.map(tag => {

            const actions = `
                ${addContactIcon(tag.tag_code)}
                ${viewIcon(tag.tag_code)}
                ${canManageTags ? editIcon(tag.tag_code) : ''}
                ${canManageTags ? deleteIcon(tag.tag_code) : ''}
            `;

            return `
                <tr data-tag-code="${escapeHtml(tag.tag_code)}">
                    <td>${escapeHtml(tag.name)}</td>
                    <td class="tag-contacts-count">
                        ${escapeHtml(tag.contacts_count ?? 0)}
                    </td>
                    <td>${escapeHtml(formatDate(tag.created_at))}</td>
                    <td class="actions-cell">${actions}</td>
                </tr>
            `;

        }).join('');
    }

    function updateTagContactCount(tagCode, change = -1) {

        const tag = tagsByCode[tagCode];

        if (!tag) return;

        tag.contacts_count = Math.max(
            0,
            Number(tag.contacts_count || 0) + change
        );

        const row = Array.from(
            tagsTable.querySelectorAll('tr[data-tag-code]')
        ).find(item => item.dataset.tagCode === tagCode);

        const countCell = row?.querySelector('.tag-contacts-count');

        if (countCell) {
            countCell.textContent = tag.contacts_count;
        }
    }


// ==========================================
// ADD CONTACTS TO TAG
// ==========================================

tagsTable?.addEventListener('click', function (event) {

    const button = event.target.closest('[data-action="add-contact"]');

    if (!button) return;

    const tagCode = button.dataset.code;
    const tag = tagsByCode[tagCode];

    if (!tag) return;

    currentTagCode = tag.tag_code;
    currentTagContactsPage = 1;

    selectedTagContactIds.clear();
    availableTagContactIds = [];

    document.getElementById('tagAddContactsTitle').textContent =
        `Add Contacts to ${tag.name}`;

    document.getElementById('tagAddContactsSearch').value = '';

    const selectAll = document.getElementById(
        'tagAddContactsSelectAll'
    );

    if (selectAll) {
        selectAll.checked = false;
        selectAll.indeterminate = false;
    }

    updateSelectedTagContactCount();

    window.PopUpForms.open('tagAddContactsModal');

    loadAvailableTagContacts(currentTagCode, 1);
});


// ==========================================
// LOAD AVAILABLE CONTACTS
// ==========================================

async function loadAvailableTagContacts(tagCode, page = 1) {

    const tableBody = document.getElementById('tagAddContactsTable');
    const tableInfo = document.getElementById('tagAddContactsTableInfo');

    const searchInput = document.getElementById(
        'tagAddContactsSearch'
    );

    const perPageSelect = document.getElementById(
        'tagAddContactsPerPage'
    );

    if (!tableBody || !tableInfo) return;

    const search = searchInput?.value.trim() || '';
    const perPage = perPageSelect?.value || 25;

    tableBody.innerHTML = `
        <tr>
            <td colspan="5" class="message">Loading contacts...</td>
        </tr>
    `;

    try {

        const params = new URLSearchParams({
            search: search,
            per_page: perPage,
            page: page
        });

        const response = await fetch(
            `/api/v1/contact-tags/${encodeURIComponent(tagCode)}/available-contacts?${params.toString()}`,
            {
                method: 'GET',
                credentials: 'same-origin',
                headers: getHeaders()
            }
        );

        const result = await response.json();

        if (!response.ok) {
           throw new Error(
                getResponseMessage(result) ||
                'The server could not complete the request.'
            );
        }

        const contacts = result.data || [];
        const meta = result.meta || {};
        currentTagContactsPage = Number(meta.current_page || page || 1);

        const lastPage = Number(meta.last_page || 1);

        if (contacts.length === 0) {

            tableBody.innerHTML = `
                <tr>
                    <td colspan="5" class="message">
                        No available contacts found.
                    </td>
                </tr>
            `;

        } else {

            tableBody.innerHTML = contacts.map(contact => {

                const contactId = String(contact.contact_id);

                const categories = (contact.categories || [])
                    .map(category => escapeHtml(category.name))
                    .join(', ');

                return `
                    <tr>
                        <td>
                            <input
                                type="checkbox"
                                class="tag-contact-checkbox"
                                value="${escapeHtml(contactId)}"
                                ${selectedTagContactIds.has(contactId) ? 'checked' : ''}
                            >
                        </td>

                        <td>${escapeHtml(contact.contact || contact.brokerage_name || '-')}</td>
                        <td>${escapeHtml(contact.email || '-')}</td>
                        <td>${escapeHtml(contact.cell_phone || '-')}</td>
                        <td>${categories || '-'}</td>
                    </tr>
                `;

            }).join('');
        }

        availableTagContactIds = contacts.map(
            contact => String(contact.contact_id)
        );

        updateTagSelectAllCheckbox();
        updateSelectedTagContactCount();

        tableInfo.textContent =
            `Showing ${meta.from || 0}–${meta.to || 0} of ${meta.total || 0} available contacts`;

        const pageInfo = document.getElementById(
            'tagAddContactsPageInfo'
        );

        const previousBtn = document.getElementById(
            'tagAddContactsPreviousBtn'
        );

        const nextBtn = document.getElementById(
            'tagAddContactsNextBtn'
        );

        if (pageInfo) {
            pageInfo.textContent =
                `Page ${meta.current_page || 1} of ${meta.last_page || 1}`;
        }

        if (previousBtn) {
            previousBtn.disabled = currentTagContactsPage <= 1;
        }

        if (nextBtn) {
            nextBtn.disabled = currentTagContactsPage >= lastPage;
        }

    } catch (error) {

        console.error('Available tag contacts error:', error);

        tableBody.innerHTML = `
            <tr>
                <td colspan="5" class="message">
                    ${escapeHtml(getErrorMessage(error))}
                </td>
            </tr>
        `;

        tableInfo.textContent = 'Error loading contacts';
    }
}


// ==========================================
// UPDATE SELECTED CONTACT COUNT
// ==========================================

function updateSelectedTagContactCount() {

    const countElement = document.getElementById(
        'tagAddContactsSelectedCount'
    );

    const assignButton = document.getElementById(
        'assignTagContactsBtn'
    );

    const count = selectedTagContactIds.size;

    if (countElement) {
        countElement.textContent = count;
    }

    if (assignButton) {
        assignButton.disabled = count === 0;
    }
}


// ==========================================
// UPDATE SELECT ALL CHECKBOX
// ==========================================

function updateTagSelectAllCheckbox() {

    const selectAll = document.getElementById(
        'tagAddContactsSelectAll'
    );

    if (!selectAll) return;

    const checkboxes = document.querySelectorAll(
        '#tagAddContactsTable .tag-contact-checkbox'
    );

    const checkedCount = Array.from(checkboxes)
        .filter(checkbox => selectedTagContactIds.has(checkbox.value))
        .length;

    selectAll.checked =
        checkboxes.length > 0 &&
        checkedCount === checkboxes.length;

    selectAll.indeterminate =
        checkedCount > 0 &&
        checkedCount < checkboxes.length;
}


// ==========================================
// CONTACT SELECTION
// ==========================================

document.getElementById('tagAddContactsTable')
    ?.addEventListener('change', function (event) {

        if (!event.target.classList.contains('tag-contact-checkbox')) {
            return;
        }

        const contactId = event.target.value;

        if (event.target.checked) {
            selectedTagContactIds.add(contactId);
        } else {
            selectedTagContactIds.delete(contactId);
        }

        updateSelectedTagContactCount();
        updateTagSelectAllCheckbox();
    });


// ==========================================
// SELECT ALL CONTACTS ON CURRENT PAGE
// ==========================================

document.getElementById('tagAddContactsSelectAll')
    ?.addEventListener('change', function () {

        availableTagContactIds.forEach(contactId => {

            if (this.checked) {
                selectedTagContactIds.add(contactId);
            } else {
                selectedTagContactIds.delete(contactId);
            }
        });

        document.querySelectorAll(
            '#tagAddContactsTable .tag-contact-checkbox'
        ).forEach(checkbox => {
            checkbox.checked = this.checked;
        });

        updateSelectedTagContactCount();
    });


// ==========================================
// AVAILABLE CONTACTS SEARCH
// ==========================================

document.getElementById('tagAddContactsSearch')
    ?.addEventListener('input', function () {

        clearTimeout(tagAddContactsSearchTimer);

        tagAddContactsSearchTimer = setTimeout(function () {

            currentTagContactsPage = 1;

            if (currentTagCode) {
                loadAvailableTagContacts(
                    currentTagCode,
                    currentTagContactsPage
                );
            }

        }, 400);
    });


// ==========================================
// AVAILABLE CONTACTS PAGE SIZE
// ==========================================

document.getElementById('tagAddContactsPerPage')
    ?.addEventListener('change', function () {

        currentTagContactsPage = 1;

        if (currentTagCode) {
            loadAvailableTagContacts(
                currentTagCode,
                currentTagContactsPage
            );
        }
    });


// ==========================================
// AVAILABLE CONTACTS PAGINATION
// ==========================================

// ADD TAG CONTACTS - PREVIOUS PAGE

document.getElementById('tagAddContactsPreviousBtn')
    ?.addEventListener('click', function () {

        if (currentTagContactsPage > 1 && currentTagCode) {
            loadAvailableTagContacts(
                currentTagCode,
                currentTagContactsPage - 1
            );
        }
    });


// ADD TAG CONTACTS - NEXT PAGE

document.getElementById('tagAddContactsNextBtn')
    ?.addEventListener('click', function () {

        const pageInfo = document.getElementById(
            'tagAddContactsPageInfo'
        );

        const match = pageInfo?.textContent.match(/Page\s+(\d+)\s+of\s+(\d+)/);

        if (!match || !currentTagCode) return;

        const current = Number(match[1]);
        const last = Number(match[2]);

        if (current < last) {
            loadAvailableTagContacts(
                currentTagCode,
                current + 1
            );
        }
    });


// ==========================================
// ASSIGN SELECTED CONTACTS TO TAG
// ==========================================

document.getElementById('assignTagContactsBtn')
    ?.addEventListener('click', async function () {

        if (!currentTagCode || selectedTagContactIds.size === 0) {
            return;
        }

        const assignButton = this;

        const tagCode = currentTagCode;

        const selectedContactIds = Array.from(
            selectedTagContactIds
        );

        assignButton.disabled = true;
        assignButton.textContent = 'Assigning...';

        try {

            const response = await fetch(
                `/api/v1/contact-tags/${encodeURIComponent(tagCode)}/contacts`,
                {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: getHeaders(true),
                    body: JSON.stringify({
                        contact_ids: selectedContactIds
                    })
                }
            );

            const result = await response.json();

            if (!response.ok) {
                throw new Error(
                    getResponseMessage(result) ||
                    'The server could not complete the request.'
                );
            }

            selectedTagContactIds.clear();
            availableTagContactIds = [];

            updateSelectedTagContactCount();

            // Update only the affected tag's count.
            updateTagContactCount(
                tagCode,
                selectedContactIds.length
            );

            // Show success without closing the Add Contacts popup first.
            const successMessage = getResponseMessage(result);

            if (!successMessage) {
                throw new Error('The server did not return a success message.');
            }

            await window.AppConfirmation.success(
                successMessage,
                'Contacts Assigned'
            );

            // Close Add Contacts after the success popup is dismissed.
            window.PopUpForms.close('tagAddContactsModal');

        } catch (error) {

            await window.AppConfirmation.error(
               getErrorMessage(error)
            );

        } finally {

            assignButton.disabled = false;
            assignButton.textContent = 'Assign Selected';

            updateSelectedTagContactCount();
        }
    });

    // ==========================================
    // TAG CONTACTS - VIEW AND REMOVE
    // ==========================================

    async function loadTagContacts(tagCode, page = 1, options = {}) {

        const tableBody = document.getElementById('tagContactsTable');
        const tableInfo = document.getElementById('tagContactsTableInfo');
        const searchInput = document.getElementById('tagContactsSearch');
        const perPageSelect = document.getElementById('tagContactsPerPage');

        if (!tableBody || !tableInfo) return;

        const search = searchInput?.value.trim() || '';
        const perPage = perPageSelect?.value || 25;

        if (!options.silent) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="5" class="message">Loading contacts...</td>
                </tr>
            `;
        }

        try {

            const params = new URLSearchParams({
                search: search,
                per_page: perPage,
                page: page
            });

            const response = await fetch(
                `/api/v1/contact-tags/${encodeURIComponent(tagCode)}/contacts?${params.toString()}`,
                {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: getHeaders()
                }
            );

            const result = await response.json();

            if (!response.ok) {
                throw new Error(
                    getResponseMessage(result) ||
                    'The server could not complete the request.'
                );
            }

            const contacts = result.data || [];
            const meta = result.meta || {};

            currentTagContactsPage = Number(meta.current_page || page || 1);

            const tagContactsLastPage = Number(meta.last_page || 1);

            if (contacts.length === 0) {

                tableBody.innerHTML = `
                    <tr>
                        <td colspan="5" class="message">
                            No contacts assigned to this tag.
                        </td>
                    </tr>
                `;

            } else {

                tableBody.innerHTML = contacts.map(contact => {

                    const categories = (contact.categories || [])
                        .map(category => escapeHtml(category.name))
                        .join(', ');

                    return `
                        <tr>
                            <td>${escapeHtml(contact.contact || contact.brokerage_name || '-')}</td>
                            <td>${escapeHtml(contact.email || '-')}</td>
                            <td>${escapeHtml(contact.cell_phone || '-')}</td>
                            <td>${categories || '-'}</td>
                            <td class="actions-cell">
                                <button
                                    type="button"
                                    class="action-btn remove-tag-contact-btn"
                                    data-remove-tag-contact
                                    data-contact-id="${escapeHtml(contact.contact_id)}"
                                    data-tooltip="Remove"
                                    aria-label="Remove contact from tag">

                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2.5"
                                        stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path d="M18 6L6 18"/>
                                        <path d="M6 6L18 18"/>
                                    </svg>

                                </button>
                            </td>
                        </tr>
                    `;

                }).join('');
            }

            tableInfo.textContent =
                `Showing ${meta.from || 0}–${meta.to || 0} of ${meta.total || 0} contacts`;

            const pageInfo = document.getElementById('tagContactsPageInfo');
            const previousBtn = document.getElementById('tagContactsPreviousBtn');
            const nextBtn = document.getElementById('tagContactsNextBtn');

            if (pageInfo) {
                pageInfo.textContent =
                    `Page ${meta.current_page || 1} of ${meta.last_page || 1}`;
            }

            if (previousBtn) {
                previousBtn.disabled = currentTagContactsPage <= 1;
            }

            if (nextBtn) {
                nextBtn.disabled =
                    currentTagContactsPage >= tagContactsLastPage;
            }

        } catch (error) {

            console.error('Tag contacts error:', error);

            tableBody.innerHTML = `
                <tr>
                    <td colspan="5" class="message">
                        ${escapeHtml(getErrorMessage(error))}
                    </td>
                </tr>
            `;

            tableInfo.textContent = 'Error loading contacts';

            await window.AppConfirmation.error(
                getErrorMessage(error)
            );
        }
    }


    // ==========================================
    // TAG TABLE ACTIONS
    // ==========================================

    tagsTable?.addEventListener('click', async function (event) {

        const button = event.target.closest('[data-action]');

        if (!button) return;

        const tagCode = button.dataset.code;
        const action = button.dataset.action;
        const tag = tagsByCode[tagCode];

        if (!tag) return;

        // VIEW TAG CONTACTS
        if (action === 'view') {

            currentTagCode = tag.tag_code;
            currentTagContactsPage = 1;

            document.getElementById('tagContactsTitle').textContent =
                tag.name;

            document.getElementById('tagContactsDescription').textContent =
                'Contacts assigned to this tag.';

            document.getElementById('tagContactsSearch').value = '';

            window.PopUpForms.open('tagContactsModal');

            await loadTagContacts(
                currentTagCode,
                currentTagContactsPage
            );

            return;
        }

        // EDIT TAG
        if (action === 'edit') {

            if (!canManageTags) return;

            openEditTag(tag);

            return;
        }

        // DELETE TAG
        if (action === 'delete') {

            if (!canManageTags) return;

            const assignedCount = Number(tag.contacts_count || 0);

            const confirmationMessage = assignedCount > 0
                ? deleteAssignedTagConfirmation
                : deleteEmptyTagConfirmation;

            const confirmed = await window.AppConfirmation.confirm({

                title: 'Delete Tag',

                message: confirmationMessage || 'Are you sure you want to delete this tag?',

                type: 'warning',
                icon: '!',
                confirmText: 'Delete',
                cancelText: 'Cancel',
                keepOpenOnConfirm: true,
            });

            if (!confirmed) return;

            button.disabled = true;

            try {

                const response = await fetch(
                    `/api/v1/contact-tags/${encodeURIComponent(tagCode)}`,
                    {
                        method: 'DELETE',
                        credentials: 'same-origin',
                        headers: getHeaders()
                    }
                );

                const result = await response.json();

                if (!response.ok) {
                    throw new Error(
                        getResponseMessage(result) ||
                        'The server could not complete the request.'
                    );
                }

                const successMessage = getResponseMessage(result);

                if (!successMessage) {
                    throw new Error('The server did not return a success message.');
                }

                await window.AppConfirmation.success(
                    successMessage,
                    'Tag Deleted'
                );

                await loadTags();

            } catch (error) {

                button.disabled = false;

                await window.AppConfirmation.error(
                    getErrorMessage(error)
                );
            }

            return;
        }

    });


    // ==========================================
    // TAG CONTACTS PAGINATION
    // ==========================================

    document.getElementById('tagContactsPreviousBtn')
        ?.addEventListener('click', function () {

            if (currentTagContactsPage > 1) {

                currentTagContactsPage--;

                loadTagContacts(
                    currentTagCode,
                    currentTagContactsPage
                );
            }
        });

    document.getElementById('tagContactsNextBtn')
        ?.addEventListener('click', function () {

            currentTagContactsPage++;

            loadTagContacts(
                currentTagCode,
                currentTagContactsPage
            );
        });


    // ==========================================
    // TAG CONTACTS SEARCH
    // ==========================================

    const tagContactsSearch = document.getElementById(
        'tagContactsSearch'
    );

    tagContactsSearch?.addEventListener('input', function () {

        clearTimeout(tagContactsSearchTimer);

        tagContactsSearchTimer = setTimeout(function () {

            currentTagContactsPage = 1;

            if (currentTagCode) {
                loadTagContacts(
                    currentTagCode,
                    currentTagContactsPage
                );
            }

        }, 400);
    });


    // ==========================================
    // TAG CONTACTS PAGE SIZE
    // ==========================================

    document.getElementById('tagContactsPerPage')
        ?.addEventListener('change', function () {

            currentTagContactsPage = 1;

            if (currentTagCode) {
                loadTagContacts(
                    currentTagCode,
                    currentTagContactsPage
                );
            }
        });


    // ==========================================
    // REMOVE CONTACT FROM TAG
    // ==========================================

    document.getElementById('tagContactsTable')
        ?.addEventListener('click', async function (event) {

            const button = event.target.closest(
                '[data-remove-tag-contact]'
            );

            if (!button || !currentTagCode) return;

            const contactId = button.dataset.contactId;

            const confirmed = await window.AppConfirmation.confirm({

                title: 'Remove Contact',

                message: removeContactConfirmation || 'Are you sure you want to continue?',

                type: 'warning',
                icon: '!',
                confirmText: 'Remove',
                cancelText: 'Cancel',
                keepOpenOnConfirm: true,
            });

            if (!confirmed) return;

            button.disabled = true;

            try {
                const response = await fetch(
                    `/api/v1/contacts/${encodeURIComponent(contactId)}/tags/${encodeURIComponent(currentTagCode)}`,
                    {
                        method: 'DELETE',
                        credentials: 'same-origin',
                        headers: getHeaders()
                    }
                );
                const result = await response.json();

                if (!response.ok) {
                    throw new Error(
                        getResponseMessage(result) ||
                        'The server could not complete the request.'
                    );
                }
                // Refresh assigned contacts.

                await loadTagContacts(
                   currentTagCode,
                    currentTagContactsPage,
                    { silent: true }
                );


                // Update only this tag's contact count.
                updateTagContactCount(currentTagCode);

                const successMessage = getResponseMessage(result);

                if (!successMessage) {
                    throw new Error('The server did not return a success message.');
                }

                await window.AppConfirmation.success(
                    successMessage,
                    'Contact Removed'
                );

            } catch (error) {

                button.disabled = false;

                await window.AppConfirmation.error(
                    getErrorMessage(error)
                );
            }
        });


    // ==========================================
    // SEARCH
    // ==========================================

    tagSearch?.addEventListener('input', function () {

        clearTimeout(searchTimer);

        searchTimer = setTimeout(function () {
            currentPage = 1;
            loadTags();
        }, 400);
    });

    // ==========================================
    // PAGE SIZE
    // ==========================================

    perPageSelect?.addEventListener('change', function () {
        currentPage = 1;
        loadTags();
    });

    // ==========================================
    // PAGINATION
    // ==========================================

    previousBtn?.addEventListener('click', function () {

        if (currentPage > 1) {
            currentPage--;
            loadTags();
        }
    });

    nextBtn?.addEventListener('click', function () {

        if (currentPage < lastPage) {
            currentPage++;
            loadTags();
        }
    });

    // ==========================================
    // INITIAL LOAD
    // ==========================================

    // ==========================================
    // ADD / EDIT TAG
    // ==========================================

    function clearTagErrors() {
        tagNameError.textContent = '';
        tagNameInput.classList.remove('input-error');
    }

    function showTagErrors(errors) {

        clearTagErrors();

        if (errors.name) {
            tagNameError.textContent = errors.name[0];
            tagNameInput.classList.add('input-error');
        }
    }

    function openAddTag() {

        tagForm.reset();
        clearTagErrors();

        tagCodeInput.value = '';
        tagModalTitle.textContent = 'Add Tag';
        saveTagBtn.textContent = 'Save Tag';

        window.PopUpForms.open('tagModal');
        tagNameInput.focus();
    }

    function openEditTag(tag) {

        tagForm.reset();
        clearTagErrors();

        tagCodeInput.value = tag.tag_code;
        tagNameInput.value = tag.name;

        tagModalTitle.textContent = 'Edit Tag';
        saveTagBtn.textContent = 'Update Tag';

        window.PopUpForms.open('tagModal');
        tagNameInput.focus();
    }

    // OPEN ADD TAG POPUP

    if (addTagBtn && canManageTags) {
        addTagBtn.addEventListener('click', openAddTag);
    }

    // SAVE TAG

    tagForm?.addEventListener('submit', async function (event) {

        event.preventDefault();

        clearTagErrors();

        const code = tagCodeInput.value.trim();
        const name = tagNameInput.value.trim();

        if (!name) {
            showTagErrors({
                name: ['Please enter a tag name.']
            });

            tagNameInput.focus();
            return;
        }

        const isEditing = code !== '';

        const url = isEditing
            ? `/api/v1/contact-tags/${encodeURIComponent(code)}`
            : '/api/v1/contact-tags';

        saveTagBtn.disabled = true;
        saveTagBtn.textContent = isEditing ? 'Updating...' : 'Saving...';

        try {

            const response = await fetch(url, {
                method: isEditing ? 'PUT' : 'POST',
                credentials: 'same-origin',
                headers: getHeaders(true),
                body: JSON.stringify({ name })
            });

            const result = await response.json();

            if (!response.ok) {

                if (response.status === 422 && result.errors) {
                    showTagErrors(result.errors);
                    return;
                }

                throw new Error(
                    getResponseMessage(result) ||
                    'The server could not complete the request.'
                );
            }

            const successMessage = getResponseMessage(result);

            if (!successMessage) {
                throw new Error('The server did not return a success message.');
            }

            // Show success while the Add/Edit Tag modal is still open.
            await window.AppConfirmation.success(
                successMessage,
                isEditing ? 'Tag Updated' : 'Tag Created'
            );

            // Close the form after the success popup is dismissed.
            window.PopUpForms.close('tagModal');

            tagForm.reset();

            currentPage = 1;
            await loadTags();

        } catch (error) {

            await window.AppConfirmation.error(
                getErrorMessage(error)
            );

        } finally {

            saveTagBtn.disabled = false;
            saveTagBtn.textContent = tagCodeInput.value
                ? 'Update Tag'
                : 'Save Tag';
        }
    });

    loadTags();

});
