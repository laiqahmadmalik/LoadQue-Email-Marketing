<div class="campaign-modal-overlay"
     id="emailCampaignModal"
     data-popup-overlay
     aria-hidden="true">

    <div class="campaign-modal">

        <div class="campaign-modal-header">
            <div>
                <h2 id="emailCampaignModalTitle">Create Email Campaign</h2>
                <p>Enter the basic information for your new campaign.</p>
            </div>

            <button type="button"
                    class="campaign-modal-close"
                    data-popup-close="emailCampaignModal"
                    aria-label="Close">&times;</button>
        </div>

        <form id="emailCampaignForm" novalidate>
            <input type="hidden" id="campaign_id" name="campaign_id">

            <div class="campaign-form-body">

                <div class="campaign-form-grid">

                    <div class="campaign-form-group full-width">
                        <label for="campaign_name">Campaign Name *</label>

                        <input type="text"
                               id="campaign_name"
                               name="name"
                               maxlength="255"
                               placeholder="e.g. December Newsletter"
                               required>

                        <div class="field-error" id="campaign_name_error"></div>
                    </div>

                    <div class="campaign-form-group full-width">
                        <label for="campaign_subject">Email Subject</label>

                        <input type="text"
                               id="campaign_subject"
                               name="subject"
                               maxlength="255"
                               placeholder="Enter your email subject">

                        <div class="field-error" id="campaign_subject_error"></div>
                    </div>

                    <div class="campaign-form-group full-width">
                        <label for="campaign_preview_text">Preview Text</label>

                        <input
                            type="text"
                            id="campaign_preview_text"
                            name="preview_text"
                            maxlength="255"
                            placeholder="Example: Enjoy exclusive discounts this December. Shop now!">

                        <div class="field-error" id="campaign_preview_text_error"></div>
                    </div>

                    <div class="campaign-form-group full-width">
                        <label for="campaign_content">Email Content</label>

                        <textarea
                            id="campaign_content"
                            name="content_html"
                            placeholder="Write your email here..."></textarea>

                        <div class="field-error" id="campaign_content_error"></div>
                    </div>

                </div>

                <div id="emailCampaignFormErrors"
                     class="campaign-form-errors"
                     style="display:none;">
                </div>

            </div>

            <div class="campaign-modal-footer">

                <button type="button"
                        class="campaign-cancel-btn"
                        data-popup-close="emailCampaignModal">
                    Cancel
                </button>

                <button type="submit"
                        class="campaign-save-btn"
                        id="saveEmailCampaignBtn">
                    Save Draft
                </button>

            </div>

        </form>

    </div>

</div>



<!-- VIEW EMAIL CAMPAIGN POPUP -->
<div class="campaign-modal-overlay"
     id="emailCampaignViewModal"
     data-popup-overlay
     aria-hidden="true">

    <div class="campaign-modal">

        <div class="campaign-modal-header">
            <div>
                <h2 id="emailCampaignViewTitle">View Email Campaign</h2>
                <p>Review your email campaign before sending or scheduling.</p>
            </div>

            <button type="button"
                    class="campaign-modal-close"
                    data-popup-close="emailCampaignViewModal"
                    aria-label="Close">&times;</button>
        </div>

        <div class="campaign-form-body">

            <div class="campaign-form-grid">

                <div class="campaign-form-group full-width">
                    <label>Campaign Name</label>
                    <div id="viewCampaignName"></div>
                </div>

                <div class="campaign-form-group full-width">
                    <label>Email Subject</label>
                    <div id="viewCampaignSubject"></div>
                </div>

                <div class="campaign-form-group full-width">
                    <label>Preview Text</label>
                    <div id="viewCampaignPreviewText"></div>
                </div>

                <div class="campaign-form-group full-width">
                    <label>Email Content</label>

                    <iframe
                        id="viewCampaignContent"
                        title="Email campaign preview"
                        sandbox=""
                        style="width:100%; min-height:450px; border:1px solid #e2e8f0; border-radius:6px; background:#fff;">
                    </iframe>
                </div>

            </div>

        </div>

        <div class="campaign-modal-footer">

            <button type="button"
                    class="campaign-save-btn"
                    id="runCampaignNowBtn">
                Run Now
            </button>

            <button type="button"
                    class="campaign-cancel-btn"
                    id="scheduleCampaignBtn">
                Schedule
            </button>
<!--
            <button type="button"
                    class="campaign-cancel-btn"
                    data-popup-close="emailCampaignViewModal">
                Cancel
            </button>
-->

        </div>

    </div>

</div>
