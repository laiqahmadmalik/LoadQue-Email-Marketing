function escapeHtml(value) {

        return String(value)
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }
// CENTRAL API RESPONSE MESSAGE HANDLER
function getResponseMessage(result, fallback = 'Something went wrong.') {
    return result?.messages?.[0]?.message
        || result?.message
        || fallback;
}
let currentCategoryCode = null;
let currentCategoryPage = 1;
let selectedCategoryContactIds = new Set();
let availableCategoryContactIds = [];

document.addEventListener('DOMContentLoaded', function () {

    const tableBody = document.getElementById('categoriesTable');
    const tableInfo = document.getElementById('categoryTableInfo');
    const searchInput = document.getElementById('categorySearch');

    const perPageSelect = document.getElementById('categoriesPerPage');
    const previousBtn = document.getElementById('categoriesPreviousBtn');
    const nextBtn = document.getElementById('categoriesNextBtn');
    const pageInfo = document.getElementById('categoriesPageInfo');

    const addCategoryBtn = document.getElementById('addCategoryBtn');
    const categoryModal = document.getElementById('categoryModal');
    const categoryForm = document.getElementById('categoryForm');
    const categoryCodeInput = document.getElementById('categoryCode');
    const categoryNameInput = document.getElementById('categoryName');
    const categoryDescriptionInput = document.getElementById('categoryDescription');
    const categoryModalTitle = document.getElementById('categoryModalTitle');
    const saveCategoryBtn = document.getElementById('saveCategoryBtn');

    let currentPage = 1;
    let lastPage = 1;
    let searchTimer = null;
    let categoriesByCode = {};

    function getHeaders(includeCsrf = false) {

        const headers = {
            'Accept': 'application/json'
        };

        if (includeCsrf) {
            const xsrfCookie = document.cookie
                .split('; ')
                .find(row => row.startsWith('XSRF-TOKEN='));

            if (xsrfCookie) {
                headers['X-XSRF-TOKEN'] = decodeURIComponent(
                    xsrfCookie.split('=').slice(1).join('=')
                );
            }

            headers['Content-Type'] = 'application/json';
        }

        return headers;
    }
/*
    function getResponseMessage(result, fallback) {
        return result.messages?.[0]?.message
            || result.message
            || fallback;
    }
*/
    async function loadCategories() {

        tableBody.innerHTML =
            '<tr><td colspan="5" class="message">Loading categories...</td></tr>';

        const params = new URLSearchParams({
            page: currentPage,
            per_page: perPageSelect.value,
            search: searchInput.value.trim()
        });

        try {

            const response = await fetch(
                `/api/v1/contact-categories?${params.toString()}`,
                {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: getHeaders()
                }
            );

            const result = await response.json();

            if (!response.ok) {
                throw new Error(
                    getResponseMessage(result, 'Unable to load categories.')
                );
            }

            const categories = result.data || [];
            const meta = result.meta || {};

            currentPage = meta.current_page || 1;
            lastPage = meta.last_page || 1;

            categoriesByCode = {};

            categories.forEach(category => {
                categoriesByCode[category.category_code] = category;
            });

            renderCategories(categories, meta);

        } catch (error) {

            tableBody.innerHTML = `
                <tr>
                    <td colspan="5" class="message">
                        ${escapeHtml(error.message)}
                    </td>
                </tr>
            `;

            tableInfo.textContent = 'Unable to load categories.';
            console.error(error);
        }
    }

    window.refreshCategories = loadCategories;

    function renderCategories(categories, meta) {

        tableBody.innerHTML = '';

        if (categories.length === 0) {

            tableBody.innerHTML =
                '<tr><td colspan="5" class="message">No categories found.</td></tr>';

        } else {

            categories.forEach(function (category) {

                const row = document.createElement('tr');

                row.innerHTML = `
                    <td>${escapeHtml(category.name)}</td>
                    <td>${escapeHtml(category.description || '—')}</td>
                    <td>${Number(category.contact_count || 0)}</td>
                    <td>${formatDate(category.created_at)}</td>
                    <td class="actions-cell">
                        ${addContactIcon(category.category_code)}
                        ${viewIcon(category.category_code)}
                        ${document.querySelector('.organization-header')?.dataset.canManageCategories === 'true' ? editIcon(category.category_code) : ''}
                        ${document.querySelector('.organization-header')?.dataset.canManageCategories === 'true' ? deleteIcon(category.category_code) : ''}
                    </td>
                `;

                tableBody.appendChild(row);
            });
        }

        const total = meta.total || 0;
        const from = meta.from || 0;
        const to = meta.to || 0;

        tableInfo.textContent = total === 0
            ? 'Showing 0 categories'
            : `Showing ${from}–${to} of ${total} categories`;

        pageInfo.textContent = `Page ${currentPage} of ${lastPage}`;

        previousBtn.disabled = currentPage <= 1;
        nextBtn.disabled = currentPage >= lastPage;
    }


    // VIEW ICON
    function viewIcon(categoryCode) {
        return `
            <button
                type="button"
                class="action-btn view-btn"
                data-action="view"
                data-code="${escapeHtml(categoryCode)}"
                data-tooltip="View Contacts"
                aria-label="View category contacts"
            >
                <svg viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                    <circle cx="12" cy="12" r="3"/>
                </svg>
            </button>
        `;
    }

    // ADD CONTACT ICON
    function addContactIcon(categoryCode) {
        return `
            <button
                type="button"
                class="action-btn add-contact-btn"
                data-action="add-contact"
                data-code="${escapeHtml(categoryCode)}"
                data-tooltip="Add Contacts"
                aria-label="Add contacts to category"
            >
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


    // EDIT ICON
    function editIcon(categoryCode) {
        return `
            <button
                type="button"
                class="action-btn edit-btn"
                data-action="edit"
                data-code="${escapeHtml(categoryCode)}"
                data-tooltip="Edit"
                aria-label="Edit category"
            >
                <svg viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 20h9"/>
                    <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"/>
                </svg>
            </button>
        `;
    }

    // DELETE ICON
    function deleteIcon(categoryCode) {
        return `
            <button
                type="button"
                class="action-btn delete-btn"
                data-action="delete"
                data-code="${escapeHtml(categoryCode)}"
                data-tooltip="Delete"
                aria-label="Delete category"
            >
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

    function openAddCategory() {

        categoryForm.reset();
        categoryCodeInput.value = '';
        clearFieldErrors();

        categoryModalTitle.textContent = 'Add Category';
        saveCategoryBtn.textContent = 'Save Category';

        window.PopUpForms.open('categoryModal');
        categoryNameInput.focus();
    }

    function openEditCategory(category) {

        categoryForm.reset();
        clearFieldErrors();

        categoryCodeInput.value = category.category_code;
        categoryNameInput.value = category.name;
        categoryDescriptionInput.value = category.description || '';

        categoryModalTitle.textContent = 'Edit Category';
        saveCategoryBtn.textContent = 'Update Category';

        window.PopUpForms.open('categoryModal');
        categoryNameInput.focus();
    }

    function clearFieldErrors() {

        document.getElementById('categoryName_error').textContent = '';
        document.getElementById('categoryDescription_error').textContent = '';

        categoryNameInput.classList.remove('input-error');
        categoryDescriptionInput.classList.remove('input-error');
    }

    function showFieldErrors(errors) {

        clearFieldErrors();

        if (errors.name) {
            document.getElementById('categoryName_error').textContent =
                errors.name[0];

            categoryNameInput.classList.add('input-error');
        }

        if (errors.description) {
            document.getElementById('categoryDescription_error').textContent =
                errors.description[0];

            categoryDescriptionInput.classList.add('input-error');
        }
    }

    function formatDate(dateValue) {

        if (!dateValue) return '—';

        return new Date(dateValue).toLocaleDateString();
    }
    /*
    function escapeHtml(value) {

        return String(value)
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }
            */

    // OPEN ADD CATEGORY
    if (addCategoryBtn) {
        addCategoryBtn.addEventListener('click', openAddCategory);
    }

    // HANDLE CATEGORY ACTIONS
    tableBody.addEventListener('click', async function (event) {

        const button = event.target.closest('[data-action]');

        if (!button) return;

        const categoryCode = button.dataset.code;
        const action = button.dataset.action;

        const category = categoriesByCode[categoryCode];

        if (!category) return;

        // ADD CONTACTS TO CATEGORY
        if (action === 'add-contact') {
            currentCategoryCode = category.category_code;
            currentCategoryPage = 1;

            // Clear selections from any previously opened category.
            selectedCategoryContactIds.clear();
            availableCategoryContactIds = [];

            // Reset selection count and button state.
            updateSelectedCategoryContactCount();

            document.getElementById('categoryAddContactsTitle').textContent =
                `Add Contacts to ${category.name}`;

            document.getElementById('categoryAddContactsSearch').value = '';

            const selectAll = document.getElementById('categoryAddContactsSelectAll');

            if (selectAll) {
                selectAll.checked = false;
                selectAll.indeterminate = false;
            }

            window.PopUpForms.open('categoryAddContactsModal');

            loadAvailableCategoryContacts(
                currentCategoryCode,
                currentCategoryPage
            );

            return;
        }
        // VIEW CATEGORY CONTACTS
        if (action === 'view') {
            currentCategoryCode = category.category_code;
            currentCategoryPage = 1;

            document.getElementById('categoryContactsTitle').textContent = category.name;
            document.getElementById('categoryContactsDescription').textContent =
                'Contacts assigned to this category.';

            document.getElementById('categoryContactsSearch').value = '';
            window.PopUpForms.open('categoryContactsModal');

            loadCategoryContacts(category.category_code, 1);
            return;
        }

        // EDIT CATEGORY
        if (action === 'edit') {
            openEditCategory(category);
            return;
        }

        // DELETE CATEGORY
        if (action === 'delete') {

            if (!window.AppConfirmation) {
                alert('Confirmation component is unavailable.');
                return;
            }

            const confirmed = await window.AppConfirmation.confirm({
                title: 'Delete Category',
                message: `Are you sure you want to delete <strong><u>${escapeHtml(category.name)}</u></strong>?`,
                confirmText: 'Delete Category',
                cancelText: 'Cancel',
                icon: '!',
                type: 'warning'
            });

            if (!confirmed) return;

            button.disabled = true;

            try {

                const response = await fetch(
                    `/api/v1/contact-categories/${encodeURIComponent(categoryCode)}`,
                    {
                        method: 'DELETE',
                        credentials: 'same-origin',
                        headers: getHeaders(true)
                    }
                );

                const result = await response.json();

                if (!response.ok) {
                    throw new Error(
                        getResponseMessage(result, 'Unable to delete category.')
                    );
                }

                await window.AppConfirmation.success(
                    getResponseMessage(result, 'Category deleted successfully.'),
                    'Category Deleted'
                );

                await loadCategories();

            } catch (error) {

                await window.AppConfirmation.error(
                    error.message || 'Something went wrong while deleting the category.'
                );

            } finally {
                button.disabled = false;
            }
        }

    });

    // SAVE CATEGORY
    categoryForm.addEventListener('submit', async function (event) {

        event.preventDefault();

        clearFieldErrors();

        const categoryCode = categoryCodeInput.value.trim();
        const name = categoryNameInput.value.trim();
        const description = categoryDescriptionInput.value.trim();

        if (!name) {
            showFieldErrors({
                name: ['Please enter a category name.']
            });
            categoryNameInput.focus();
            return;
        }

        const isEditing = categoryCode !== '';

        const url = isEditing
            ? `/api/v1/contact-categories/${encodeURIComponent(categoryCode)}`
            : '/api/v1/contact-categories';

        saveCategoryBtn.disabled = true;
        saveCategoryBtn.textContent = isEditing ? 'Updating...' : 'Saving...';

        try {

            const response = await fetch(url, {
                method: isEditing ? 'PUT' : 'POST',
                credentials: 'same-origin',
                headers: getHeaders(true),
                body: JSON.stringify({
                    name: name,
                    description: description || null
                })
            });

            const result = await response.json();

            if (!response.ok) {

                if (response.status === 422 && result.errors) {
                    showFieldErrors(result.errors);
                    return;
                }

                throw new Error(
                    getResponseMessage(result, 'Unable to save category.')
                );
            }

            window.PopUpForms.close('categoryModal');

            await window.AppConfirmation.success(
                getResponseMessage(
                    result,
                    isEditing
                        ? 'Category updated successfully.'
                        : 'Category created successfully.'
                ),
                isEditing ? 'Category Updated' : 'Category Created'
            );

            currentPage = 1;
            await loadCategories();

        } catch (error) {

            await window.AppConfirmation.error(
                error.message || 'Something went wrong while saving the category.'
            );

        } finally {

            saveCategoryBtn.disabled = false;
            saveCategoryBtn.textContent = categoryCodeInput.value
                ? 'Update Category'
                : 'Save Category';
        }
    });

    // SEARCH
    searchInput.addEventListener('input', function () {

        clearTimeout(searchTimer);

        searchTimer = setTimeout(function () {
            currentPage = 1;
            loadCategories();
        }, 300);
    });

    // PAGE SIZE
    perPageSelect.addEventListener('change', function () {
        currentPage = 1;
        loadCategories();
    });

    // PREVIOUS PAGE
    previousBtn.addEventListener('click', function () {

        if (currentPage > 1) {
            currentPage--;
            loadCategories();
        }
    });

    // NEXT PAGE
    nextBtn.addEventListener('click', function () {

        if (currentPage < lastPage) {
            currentPage++;
            loadCategories();
        }
    });

    // INITIAL LOAD
    loadCategories();
    // CATEGORY CONTACTS PAGINATION
    document.getElementById('categoryContactsPreviousBtn')
        ?.addEventListener('click', function () {
            if (currentCategoryPage > 1) {
                currentCategoryPage--;
                loadCategoryContacts(currentCategoryCode, currentCategoryPage);
            }
        });

    document.getElementById('categoryContactsNextBtn')
        ?.addEventListener('click', function () {
            currentCategoryPage++;
            loadCategoryContacts(currentCategoryCode, currentCategoryPage);
        });

    // ADD CATEGORY CONTACTS PAGINATION

    document.getElementById('categoryAddContactsPreviousBtn')
        ?.addEventListener('click', function () {
            if (currentCategoryPage > 1) {
                currentCategoryPage--;
                loadAvailableCategoryContacts(
                    currentCategoryCode,
                    currentCategoryPage
                );
            }
        });

    document.getElementById('categoryAddContactsNextBtn')
        ?.addEventListener('click', function () {
            currentCategoryPage++;
            loadAvailableCategoryContacts(
                currentCategoryCode,
                currentCategoryPage
            );
        });

    // CATEGORY CONTACTS SEARCH
    const categoryContactsSearch = document.getElementById(
        'categoryContactsSearch'
    );

    let categoryContactsSearchTimeout;

    categoryContactsSearch?.addEventListener('input', function () {
        clearTimeout(categoryContactsSearchTimeout);

        categoryContactsSearchTimeout = setTimeout(function () {
            currentCategoryPage = 1;

            if (currentCategoryCode) {
                loadCategoryContacts(currentCategoryCode, currentCategoryPage);
            }
        }, 400);
    });

    // ADD CATEGORY CONTACTS SEARCH

    const categoryAddContactsSearch = document.getElementById(
        'categoryAddContactsSearch'
    );

    let categoryAddContactsSearchTimeout;

    categoryAddContactsSearch?.addEventListener('input', function () {
        clearTimeout(categoryAddContactsSearchTimeout);

        categoryAddContactsSearchTimeout = setTimeout(function () {
            currentCategoryPage = 1;

            if (currentCategoryCode) {
                loadAvailableCategoryContacts(
                    currentCategoryCode,
                    currentCategoryPage
                );
            }
        }, 400);
    });

    // ==========================================
    // AVAILABLE CONTACTS SELECTION
    // ==========================================

    // Individual contact selection
    document.getElementById('categoryAddContactsTable')
    ?.addEventListener('change', function (event) {

        if (!event.target.classList.contains('category-contact-checkbox')) {
            return;
        }

        const contactId = event.target.value;

        if (event.target.checked) {
            selectedCategoryContactIds.add(contactId);
        } else {
            selectedCategoryContactIds.delete(contactId);
        }

        updateSelectedCategoryContactCount();
        updateCategorySelectAllCheckbox();
    });

    // Select all contacts on the current page
    document.getElementById('categoryAddContactsSelectAll')
        ?.addEventListener('change', function () {

            availableCategoryContactIds.forEach(function (contactId) {
                if (this.checked) {
                    selectedCategoryContactIds.add(contactId);
                } else {
                    selectedCategoryContactIds.delete(contactId);
                }
            }, this);

            document.querySelectorAll('.category-contact-checkbox')
                .forEach(function (checkbox) {
                    checkbox.checked = document
                        .getElementById('categoryAddContactsSelectAll').checked;
                });

            updateSelectedCategoryContactCount();
     });


 // ASSIGN SELECTED CONTACTS TO CATEGORY
    document.getElementById('assignCategoryContactsBtn')
        ?.addEventListener('click', async function () {

            if (!currentCategoryCode || selectedCategoryContactIds.size === 0) {
                return;
            }

            const assignButton = this;
            const selectedContactIds = Array.from(selectedCategoryContactIds);

            assignButton.disabled = true;
            assignButton.textContent = 'Assigning...';

            try {
                const response = await fetch(
                    `/api/v1/contact-categories/${encodeURIComponent(currentCategoryCode)}/contacts`,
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
                        getResponseMessage(result, 'Unable to assign contacts.')
                    );
                }

                // Clear selected contacts.
                selectedCategoryContactIds.clear();
                availableCategoryContactIds = [];

                updateSelectedCategoryContactCount();

                // Close Add Contacts popup first.
                window.PopUpForms.close('categoryAddContactsModal');

                // Refresh category counts.
                await loadCategories();

                // Show success message after closing the popup.
                await window.AppConfirmation.success(
                    getResponseMessage(result, 'Contacts assigned successfully.'),
                    'Contacts Assigned'
                );

            } catch (error) {

                await window.AppConfirmation.error(
                    error.message || 'Unable to assign contacts.'
                );

            } finally {
                assignButton.disabled = false;
                assignButton.textContent = 'Assign Selected';
                updateSelectedCategoryContactCount();
            }
        });


});

// ==========================================
// CATEGORY CONTACTS - LOAD AND DISPLAY
// ==========================================

async function loadCategoryContacts(categoryCode, page = 1) {
    const tableBody = document.getElementById('categoryContactsTable');
    const tableInfo = document.getElementById('categoryContactsTableInfo');
    const searchInput = document.getElementById('categoryContactsSearch');
    const perPageSelect = document.getElementById('categoryContactsPerPage');

    if (!tableBody || !tableInfo) return;

    const search = searchInput?.value.trim() || '';
    const perPage = perPageSelect?.value || 25;
/*
    // Get the correct message from the API response.
    function getResponseMessage(result, fallback) {
        return result.messages?.[0]?.message
            || result.message
            || fallback;
    }
*/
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
            `/api/v1/contact-categories/${encodeURIComponent(categoryCode)}/contacts?${params.toString()}`,
            {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }
        );

        const result = await response.json();

        if (!response.ok) {
            throw new Error(
                getResponseMessage(result, 'Unable to load contacts.')
            );
        }

        const contacts = result.data || [];
        const meta = result.meta || {};

        if (contacts.length === 0) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="5" class="message">
                        No contacts assigned to this category.
                    </td>
                </tr>
            `;
        } else {
            tableBody.innerHTML = contacts.map(contact => {
                const tags = (contact.tags || [])
                    .map(tag => escapeHtml(tag.name))
                    .join(', ');

                return `
                    <tr>
                        <td>${escapeHtml(contact.contact || '-')}</td>
                        <td>${escapeHtml(contact.email || '-')}</td>
                        <td>${escapeHtml(contact.cell_phone || '-')}</td>
                        <td>${tags || '-'}</td>
                        <td class="actions-cell">
                            <button
                                type="button"
                                class="action-btn remove-category-contact-btn"
                                data-remove-category-contact
                                data-contact-id="${escapeHtml(contact.contact_id)}"
                                data-tooltip="Remove"
                                aria-label="Remove ${escapeHtml(contact.contact || 'contact')} from category">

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

        const pageInfo = document.getElementById('categoryContactsPageInfo');
        const previousBtn = document.getElementById('categoryContactsPreviousBtn');
        const nextBtn = document.getElementById('categoryContactsNextBtn');

        if (pageInfo) {
            pageInfo.textContent =
                `Page ${meta.current_page || 1} of ${meta.last_page || 1}`;
        }

        if (previousBtn) {
            previousBtn.disabled = Number(meta.current_page || 1) <= 1;
        }

        if (nextBtn) {
            nextBtn.disabled =
                Number(meta.current_page || 1) >= Number(meta.last_page || 1);
        }

        // REMOVE CONTACT FROM CATEGORY
        tableBody.querySelectorAll('[data-remove-category-contact]')
            .forEach(button => {

                button.addEventListener('click', async function () {

                    const contactId = this.dataset.contactId;

                    const confirmed = await window.AppConfirmation.confirm({
                        title: 'Remove Contact',
                        message: 'Are you sure you want to remove this contact from this category?',
                        type: 'warning',
                        icon: '!',
                        confirmText: 'Remove',
                        cancelText: 'Cancel'
                    });

                    if (!confirmed) return;

                    const removeButton = this;

                    removeButton.disabled = true;
                    removeButton.textContent = 'Removing...';

                    try {
                        const xsrfCookie = document.cookie
                            .split('; ')
                            .find(row => row.startsWith('XSRF-TOKEN='));

                        const headers = {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        };

                        if (xsrfCookie) {
                            headers['X-XSRF-TOKEN'] = decodeURIComponent(
                                xsrfCookie.split('=').slice(1).join('=')
                            );
                        }

                        const removeResponse = await fetch(
                            `/api/v1/contacts/${encodeURIComponent(contactId)}/categories/${encodeURIComponent(categoryCode)}`,
                            {
                                method: 'DELETE',
                                credentials: 'same-origin',
                                headers: headers
                            }
                        );

                        const removeResult = await removeResponse.json();

                        if (!removeResponse.ok) {
                            throw new Error(
                                getResponseMessage(
                                    removeResult,
                                    'Unable to remove contact.'
                                )
                            );
                        }

                        // Refresh the assigned contacts list.
                        await loadCategoryContacts(categoryCode, page);

                        // Refresh category counts on the main page.
                        if (typeof window.refreshCategories === 'function') {
                            await window.refreshCategories();
                        }

                        // Show success after refreshing.
                        await window.AppConfirmation.success(
                            getResponseMessage(
                                removeResult,
                                'Contact removed from category successfully.'
                            ),
                            'Contact Removed'
                        );

                    } catch (error) {

                        removeButton.disabled = false;
                        removeButton.textContent = 'Remove';

                        await window.AppConfirmation.error(
                            error.message || 'Unable to remove contact.'
                        );
                    }
                });
            });

    } catch (error) {

        console.error('Category contacts error:', error);

        tableBody.innerHTML = `
            <tr>
                <td colspan="5" class="message">
                    ${escapeHtml(error.message || 'Unable to load contacts. Please try again.')}
                </td>
            </tr>
        `;

        tableInfo.textContent = 'Error loading contacts';
    }
}
// ==========================================
// CATEGORY - LOAD AVAILABLE CONTACTS
// ==========================================

async function loadAvailableCategoryContacts(categoryCode, page = 1) {
    const tableBody = document.getElementById('categoryAddContactsTable');
    const tableInfo = document.getElementById('categoryAddContactsTableInfo');

    if (!tableBody || !tableInfo) return;

    const search = document.getElementById(
        'categoryAddContactsSearch'
    )?.value.trim() || '';

    const perPage = document.getElementById(
        'categoryAddContactsPerPage'
    )?.value || 25;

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
            `/api/v1/contact-categories/${encodeURIComponent(categoryCode)}/available-contacts?${params}`,
            {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }
        );

        const result = await response.json();

        if (!response.ok) {
            throw new Error(
                getResponseMessage(result, 'Unable to load available contacts.')
            );
        }

        const contacts = result.data || [];
        const meta = result.meta || {};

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
                const tags = (contact.tags || [])
                    .map(tag => escapeHtml(tag.name))
                    .join(', ');

                return `
                    <tr>
                        <td>
                            <input
                                type="checkbox"
                                class="category-contact-checkbox"
                                value="${escapeHtml(contact.contact_id)}"
                                ${selectedCategoryContactIds.has(contact.contact_id) ? 'checked' : ''}
                                aria-label="Select ${escapeHtml(contact.contact || contact.brokerage_name || 'contact')}"
                            >
                        </td>
                        <td>${escapeHtml(contact.contact || contact.brokerage_name || '-')}</td>
                        <td>${escapeHtml(contact.email || '-')}</td>
                        <td>${escapeHtml(contact.cell_phone || '-')}</td>
                        <td>${tags || '-'}</td>
                    </tr>
                `;
            }).join('');
        }

        availableCategoryContactIds = contacts.map(
            contact => contact.contact_id
        );

        updateCategorySelectAllCheckbox();
        updateSelectedCategoryContactCount();

        tableInfo.textContent =
            `Showing ${meta.from || 0}–${meta.to || 0} of ${meta.total || 0} available contacts`;

        const pageInfo = document.getElementById(
            'categoryAddContactsPageInfo'
        );
        const previousBtn = document.getElementById(
            'categoryAddContactsPreviousBtn'
        );
        const nextBtn = document.getElementById(
            'categoryAddContactsNextBtn'
        );

        if (pageInfo) {
            pageInfo.textContent =
                `Page ${meta.current_page || 1} of ${meta.last_page || 1}`;
        }

        if (previousBtn) {
            previousBtn.disabled = Number(meta.current_page || 1) <= 1;
        }

        if (nextBtn) {
            nextBtn.disabled =
                Number(meta.current_page || 1) >= Number(meta.last_page || 1);
        }

        const selectAll = document.getElementById(
            'categoryAddContactsSelectAll'
        );
        /*
        if (selectAll) {
            selectAll.checked = false;
            selectAll.indeterminate = false;
        }
            */

    } catch (error) {
        console.error('Available category contacts error:', error);

        tableBody.innerHTML = `
            <tr>
                <td colspan="5" class="message">
                    ${escapeHtml(error.message || 'Unable to load available contacts. Please try again.')}
                </td>
            </tr>
        `;

        tableInfo.textContent = 'Error loading contacts';
    }
}

// ==========================================
// UPDATE SELECTED CONTACT COUNT
// ==========================================

function updateSelectedCategoryContactCount() {
    const countElement = document.getElementById(
        'categoryAddContactsSelectedCount'
    );

    const assignButton = document.getElementById(
        'assignCategoryContactsBtn'
    );

    const count = selectedCategoryContactIds.size;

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

function updateCategorySelectAllCheckbox() {
    const selectAll = document.getElementById(
        'categoryAddContactsSelectAll'
    );

    if (!selectAll) return;

    const checkboxes = document.querySelectorAll(
        '.category-contact-checkbox'
    );

    const checkedCount = Array.from(checkboxes)
        .filter(checkbox => selectedCategoryContactIds.has(checkbox.value))
        .length;

    selectAll.checked =
        checkboxes.length > 0 && checkedCount === checkboxes.length;

    selectAll.indeterminate =
        checkedCount > 0 && checkedCount < checkboxes.length;
}