<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Email Campaigns - {{ config('branding.name') }}</title>

    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/email-campaigns.css') }}">
    <link rel="stylesheet" href="{{ asset('css/confirmation.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pop-up-forms.css') }}">
</head>

<body>

<div class="app-layout">

    @include('components.sidebar', ['activePage' => 'campaigns'])

    <main class="main-content">

        <header class="topbar">
            <h2>Email Campaigns</h2>

            <div class="topbar-actions">
                <div class="profile">
                    {{ Auth::user()->name }}
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="logout-btn">
                        Logout
                    </button>
                </form>
            </div>
        </header>

        <div class="container">

            <div class="toolbar">

                <div>
                    <h1>Email Campaigns</h1>
                    <p>Manage your email marketing campaigns.</p>
                </div>

                <button
                    type="button"
                    class="primary-btn"
                    id="createCampaignBtn"
                >
                    + Create Campaign
                </button>

            </div>

            <section class="card">

                <div class="table-info" id="tableInfo">
                    Loading campaigns...
                </div>

                <div class="table-wrapper">

                    <table>
                        <thead>
                            <tr>
                                <th>Campaign Name</th>
                                <th>Email Subject</th>
                                <th>Status</th>
                                <th>Scheduled Date</th>
                                <th>Created Date</th>
                                <th class="actions-heading">Actions</th>
                            </tr>
                        </thead>

                        <tbody id="campaignsTable">
                            <tr>
                                <td colspan="6" class="message">
                                    Loading campaigns...
                                </td>
                            </tr>
                        </tbody>
                    </table>

                </div>

                @include('components.pagination', [
                    'idPrefix' => 'campaigns'
                ])

            </section>

        </div>

    </main>

</div>

@include('components.confirmation')
@include('components.create-email-campaign')
<script src="https://cdn.tiny.cloud/1/{{ config('services.tinymce.api_key') }}/tinymce/8/tinymce.min.js" referrerpolicy="origin"></script>

<script src="{{ asset('js/confirmation.js') }}" defer></script>
<script src="{{ asset('js/pop-up-forms.js') }}" defer></script>
<script src="{{ asset('js/email-campaigns.js') }}" defer></script>

</body>
</html>
