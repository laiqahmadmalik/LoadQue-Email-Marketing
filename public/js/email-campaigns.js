document.addEventListener('DOMContentLoaded', function () {

    // Initialize TinyMCE Email Editor
    /*
    tinymce.init({
        selector: '#campaign_content',
        height: 300,
        menubar: true,
        plugins: 'lists link image table code',
        toolbar: 'undo redo | blocks | bold italic underline | forecolor backcolor | alignleft aligncenter alignright | bullist numlist | link image | table | code',
        branding: false,
        promotion: false,
        resize: true
    });
    */

    // PAGE ELEMENTS
    const table = document.getElementById('campaignsTable');
    const tableInfo = document.getElementById('tableInfo');

    const perPageSelect = document.getElementById('campaignsPerPage');
    const pageInfo = document.getElementById('campaignsPageInfo');
    const previousBtn = document.getElementById('campaignsPreviousBtn');
    const nextBtn = document.getElementById('campaignsNextBtn');

    if (!table) return;

    // PAGE SETTINGS
    let currentPage = 1;
    let lastPage = 1;
    let isLoading = false;

    // ESCAPE HTML
    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char];
        });
    }

    // FORMAT DATE
    function formatDate(value) {
        if (!value) return '—';

        const date = new Date(value);

        if (Number.isNaN(date.getTime())) return '—';

        return date.toLocaleDateString(undefined, {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });
    }

    // FORMAT STATUS
    function formatStatus(status) {
        const normalized = String(status || 'draft').toLowerCase();

        const labels = {
            draft: 'Draft',
            scheduled: 'Scheduled',
            sending: 'Sending',
            sent: 'Sent'
        };

        const label = labels[normalized] || normalized;

        return `
            <span class="status status-${escapeHtml(normalized)}">
                ${escapeHtml(label)}
            </span>
        `;
    }

    // LOAD CAMPAIGNS
    async function loadCampaigns(page = 1) {

        if (isLoading) return;

        isLoading = true;
        currentPage = page;

        table.innerHTML = `
            <tr>
                <td colspan="6" class="message">
                    Loading campaigns...
                </td>
            </tr>
        `;

        tableInfo.textContent = 'Loading campaigns...';

        if (previousBtn) previousBtn.disabled = true;
        if (nextBtn) nextBtn.disabled = true;

        try {

            const params = new URLSearchParams({
                page: currentPage
            });

            const response = await fetch(
                `/api/v1/email-campaigns?${params.toString()}`,
                {
                    headers: {
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                }
            );

            if (!response.ok) {
                throw new Error(
                    response.status === 401
                        ? 'Please log in again to view campaigns.'
                        : 'Unable to load campaigns. Please try again.'
                );
            }

            const result = await response.json();

            const pagination = result.meta || {};
            const links = result.links || {};

            currentPage = pagination.current_page || 1;
            lastPage = pagination.last_page || 1;

            if (!result.data || result.data.length === 0) {

                table.innerHTML = `
                    <tr>
                        <td colspan="6" class="message">
                            No campaigns found.
                        </td>
                    </tr>
                `;

            } else {

                table.innerHTML = result.data.map(campaign => {

                    const campaignId = Number(campaign.id);

                    return `
                        <tr>
                            <td>${escapeHtml(campaign.name)}</td>
                            <td>${escapeHtml(campaign.subject || '—')}</td>
                            <td>${formatStatus(campaign.status)}</td>
                            <td>${formatDate(campaign.scheduled_at)}</td>
                            <td>${formatDate(campaign.created_at)}</td>

                            <td class="actions-cell">

                                <button
                                    type="button"
                                    class="action-btn view-btn"
                                    data-action="view"
                                    data-id="${campaignId}"
                                    data-tooltip="View"
                                    aria-label="View campaign"
                                >
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </button>

                                <button
                                    type="button"
                                    class="action-btn edit-btn"
                                    data-action="edit"
                                    data-id="${campaignId}"
                                    data-tooltip="Edit"
                                    aria-label="Edit campaign"
                                >
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 20h9"/>
                                        <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/>
                                    </svg>
                                </button>

                                <button
                                    type="button"
                                    class="action-btn delete-btn"
                                    data-action="delete"
                                    data-id="${campaignId}"
                                    data-tooltip="Delete"
                                    aria-label="Delete campaign"
                                >
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 6h18"/>
                                        <path d="M8 6V4h8v2"/>
                                        <path d="m19 6-1 14H6L5 6"/>
                                        <path d="M10 11v5M14 11v5"/>
                                    </svg>
                                </button>

                            </td>
                        </tr>
                    `;
                }).join('');
            }

            // TABLE INFORMATION
            tableInfo.textContent =
                `Showing ${pagination.from ?? 0}-${pagination.to ?? 0} of ${pagination.total ?? 0} campaigns`;

            // PAGINATION INFORMATION
            if (pageInfo) {
                pageInfo.textContent =
                    `Page ${currentPage} of ${lastPage}`;
            }

            if (perPageSelect) {
                perPageSelect.value = '25';
            }

            if (previousBtn) {
                previousBtn.disabled = Number(meta.current_page || 1) <= 1;
            }

            if (nextBtn) {
                nextBtn.disabled =
                    Number(meta.current_page || 1) >= Number(meta.last_page || 1);
            }

        } catch (error) {

            table.innerHTML = `
                <tr>
                    <td colspan="6" class="message error-message">
                        ${escapeHtml(error.message)}
                    </td>
                </tr>
            `;

            tableInfo.textContent = 'Campaigns could not be loaded.';

            if (previousBtn) previousBtn.disabled = true;
            if (nextBtn) nextBtn.disabled = true;

        } finally {
            isLoading = false;
        }
    }

    // HANDLE CAMPAIGN ACTIONS
    table.addEventListener('click', async function (event) {

        const button = event.target.closest('[data-action]');

        if (!button) return;

        const campaignId = button.dataset.id;
        const action = button.dataset.action;

        const row = button.closest('tr');

        const campaignName =
            row?.querySelector('td')?.textContent.trim()
            || 'this campaign';

    // VIEW CAMPAIGN
    if (action === 'view') {

        button.disabled = true;

        try {
            const response = await fetch(
                `/api/v1/email-campaigns/${encodeURIComponent(campaignId)}`,
                {
                    headers: {
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                }
            );

            const result = await response.json();

            if (!response.ok) {
                throw new Error(
                    result.message || 'Unable to load campaign.'
                );
            }

            const campaign = result.data?.data ?? result.data ?? result;

            document.getElementById('viewCampaignName').textContent =
                campaign.name || '—';

            document.getElementById('viewCampaignSubject').textContent =
                campaign.subject || '—';

            document.getElementById('viewCampaignPreviewText').textContent =
                campaign.preview_text || '—';

            const previewFrame = document.getElementById('viewCampaignContent');

            previewFrame.srcdoc = campaign.content_html || '<p>No email content available.</p>';

            window.PopUpForms.open('emailCampaignViewModal');

        } catch (error) {
            console.error('Campaign preview error:', error);
            await AppConfirmation.error(error.message);

        } finally {
            button.disabled = false;
        }

        return;
    }
        // EDIT CAMPAIGN
    if (action === 'edit') {

        button.disabled = true;

        try {
            const response = await fetch(
                `/api/v1/email-campaigns/${encodeURIComponent(campaignId)}`,
                {
                    headers: {
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                }
            );

            const result = await response.json();

            if (!response.ok) {
                throw new Error(
                    result.message || 'Unable to load campaign.'
                );
            }

            const campaign = result.data?.data ?? result.data ?? result;

            document.getElementById('campaign_id').value = campaign.id;
            document.getElementById('campaign_name').value = campaign.name || '';
            document.getElementById('campaign_subject').value = campaign.subject || '';
            document.getElementById('campaign_preview_text').value = campaign.preview_text || '';

            window.PopUpForms.open('emailCampaignModal');
            document.getElementById('emailCampaignModalTitle').textContent =
            'Edit Email Campaign';

            if (window.tinymce?.get('campaign_content')) {
                window.tinymce.get('campaign_content').setContent(
                    campaign.content_html || ''
                );
            } else if (window.tinymce) {
                await window.tinymce.init({
                    selector: '#campaign_content',
                    height: 300,
                    width: '100%',
                    menubar: true,
                    plugins: 'lists link image table code',
                    toolbar: 'undo redo | blocks | bold italic underline | forecolor backcolor | alignleft aligncenter alignright | bullist numlist | link image | table | code',
                    branding: false,
                    promotion: false,
                    resize: true
                });

                window.tinymce.get('campaign_content')?.setContent(
                    campaign.content_html || ''
                );
            } else {
                document.getElementById('campaign_content').value =
                    campaign.content_html || '';
            }

        } catch (error) {
            console.error('Campaign edit error:', error);

            await AppConfirmation.error(error.message);

        } finally {
            button.disabled = false;
        }

        return;
    }

        // DELETE CAMPAIGN
        if (action === 'delete') {

            if (!window.AppConfirmation) {
                alert('Confirmation component is unavailable.');
                return;
            }

            const confirmed = await AppConfirmation.confirm({
                title: 'Delete Campaign',
                message: `Are you sure you want to delete <strong><u>${escapeHtml(campaignName)}</u></strong>?`,
                confirmText: 'Delete Campaign',
                cancelText: 'Cancel',
                icon: '!',
                type: 'warning'
            });

            if (!confirmed) return;

            button.disabled = true;

            try {

                const xsrfCookie = document.cookie
                    .split('; ')
                    .find(row => row.startsWith('XSRF-TOKEN='));

                const headers = {
                    'Accept': 'application/json'
                };

                if (xsrfCookie) {
                    headers['X-XSRF-TOKEN'] = decodeURIComponent(
                        xsrfCookie.split('=').slice(1).join('=')
                    );
                }

                const response = await fetch(
                    `/api/v1/email-campaigns/${encodeURIComponent(campaignId)}`,
                    {
                        method: 'DELETE',
                        headers: headers,
                        credentials: 'same-origin'
                    }
                );

                const result = await response.json();

                if (!response.ok) {
                    throw new Error(
                        result.message || 'Unable to delete campaign.'
                    );
                }

                await AppConfirmation.success(
                    `${campaignName} has been deleted.`,
                    'Campaign Deleted'
                );

                await loadCampaigns(currentPage);

            } catch (error) {

                await AppConfirmation.error(
                    error.message || 'Something went wrong while deleting the campaign.'
                );

            } finally {
                button.disabled = false;
            }
        }
    });


    // CREATE EMAIL CAMPAIGN - SAVE DRAFT
    const emailCampaignForm = document.getElementById('emailCampaignForm');
    const saveCampaignBtn = document.getElementById('saveEmailCampaignBtn');

    if (emailCampaignForm) {

        emailCampaignForm.addEventListener('submit', async function (event) {
            event.preventDefault();

            const formErrors = document.getElementById('emailCampaignFormErrors');
            const campaignId = document.getElementById('campaign_id').value.trim();
            const isEditing = campaignId !== '';

            // Clear previous errors
            document.querySelectorAll('#emailCampaignForm .field-error')
                .forEach(element => element.textContent = '');

            if (formErrors) {
                formErrors.style.display = 'none';
                formErrors.textContent = '';
            }

            // Get TinyMCE content
            const editor = window.tinymce?.get('campaign_content');

            const contentHtml = editor
                ? editor.getContent()
                : document.getElementById('campaign_content')?.value || '';

            const contentText = editor
                ? editor.getContent({ format: 'text' })
                : contentHtml.replace(/<[^>]*>/g, ' ').trim();

            const payload = {
                name: document.getElementById('campaign_name').value.trim(),
                subject: document.getElementById('campaign_subject').value.trim(),
                preview_text: document.getElementById('campaign_preview_text').value.trim(),
                content_html: contentHtml,
                content_text: contentText
            };

            const originalButtonText = saveCampaignBtn.textContent;

            try {
                saveCampaignBtn.disabled = true;
                saveCampaignBtn.textContent = isEditing ? 'Updating...' : 'Saving...';

                // Get Laravel CSRF cookie
                const xsrfCookie = document.cookie
                    .split('; ')
                    .find(row => row.startsWith('XSRF-TOKEN='));

                const headers = {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                };

                if (xsrfCookie) {
                    headers['X-XSRF-TOKEN'] = decodeURIComponent(
                        xsrfCookie.split('=').slice(1).join('=')
                    );
                }

                const response = await fetch(
                    isEditing
                        ? `/api/v1/email-campaigns/${encodeURIComponent(campaignId)}`
                        : '/api/v1/email-campaigns',
                    {
                        method: isEditing ? 'PUT' : 'POST',
                        headers: headers,
                        credentials: 'same-origin',
                        body: JSON.stringify(payload)
                    }
                );

                const result = await response.json();

                if (!response.ok) {
                    if (result.messages && Array.isArray(result.messages)) {
                        result.messages.forEach(message => {
                            if (message.field) {
                                const errorField = message.field === 'content_html'
                                    ? 'content'
                                    : message.field;

                                const errorElement = document.getElementById(
                                    `campaign_${errorField}_error`
                                );

                                if (errorElement) {
                                    errorElement.textContent = message.message;
                                }
                            }
                        });
                    }

                    throw new Error(
                        result.messages?.map(message => message.message).join('\n')
                        || result.message
                        || 'Unable to save campaign.'
                    );
                }

                if (window.AppConfirmation) {
                    await AppConfirmation.success(
                        isEditing
                            ? 'Your email campaign has been updated successfully.'
                            : 'Your email campaign has been saved as a draft.',
                        isEditing ? 'Campaign Updated' : 'Campaign Saved'
                    );
                } else {
                    alert(isEditing
                        ? 'Campaign updated successfully.'
                        : 'Campaign saved successfully.');
                }

                emailCampaignForm.reset();

                document.getElementById('campaign_id').value = '';

                if (editor) {
                    editor.setContent('');
                }

                document.getElementById('emailCampaignModalTitle').textContent =
                    'Create Email Campaign';

                document.querySelector(
                    '[data-popup-close="emailCampaignModal"]'
                )?.click();

                await loadCampaigns(1);

            } catch (error) {
                console.error('Campaign save error:', error);

                if (formErrors) {
                    formErrors.textContent = error.message;
                    formErrors.style.display = 'block';
                } else {
                    alert(error.message);
                }

            } finally {
                saveCampaignBtn.disabled = false;
                saveCampaignBtn.textContent = originalButtonText;
            }
        });

    }


    // PAGE SIZE
    if (perPageSelect) {
        perPageSelect.addEventListener('change', function () {
            loadCampaigns(1);
        });
    }

    // PREVIOUS PAGE
    if (previousBtn) {
        previousBtn.addEventListener('click', function () {
            if (currentPage > 1) {
                loadCampaigns(currentPage - 1);
            }
        });
    }

    // NEXT PAGE
    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            if (currentPage < lastPage) {
                loadCampaigns(currentPage + 1);
            }
        });
    }

    // INITIAL PAGE LOAD
    loadCampaigns();

});

/*
// Open Create Campaign popup
document.getElementById('createCampaignBtn')?.addEventListener('click', function () {
    window.PopUpForms.open('emailCampaignModal');
});
*/

// Open Create Campaign popup and initialize TinyMCE
document.getElementById('createCampaignBtn')?.addEventListener('click', function () {

    window.PopUpForms.open('emailCampaignModal');
    document.getElementById('emailCampaignModalTitle').textContent =
    'Create Email Campaign';

    // Initialize the editor only once, after the popup opens
    if (!tinymce.get('campaign_content')) {
        tinymce.init({
            selector: '#campaign_content',
            height: 300,
            width: '100%',
            menubar: true,
            plugins: 'lists link image table code',
            toolbar: 'undo redo | blocks | bold italic underline | forecolor backcolor | alignleft aligncenter alignright | bullist numlist | link image | table | code',
            branding: false,
            promotion: false,
            resize: true
        });
    }

});