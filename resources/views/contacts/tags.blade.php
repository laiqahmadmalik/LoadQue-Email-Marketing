<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Contact Tags - {{ config('branding.name') }}</title>

    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/contacts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/contact-organization.css') }}">
    <link rel="stylesheet" href="{{ asset('css/confirmation.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pop-up-forms.css') }}">
</head>
<body>

<div class="app-layout">

    @include('components.sidebar', ['activePage' => 'tags'])

    <main class="main-content">

        <header class="topbar">
            <h2>Contact Tags</h2>

            <div class="topbar-actions">
                <div class="profile">
                    {{ auth()->user()->name }}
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

            <div class="organization-header"
                data-can-manage-tags="{{ auth()->user()->isCompanyOwner() || auth()->user()->isCompanyAdmin() ? 'true' : 'false' }}"
                data-remove-contact-confirmation="{{ app(\App\Services\ApplicationMessageService::class)->getMessage(1233)['message'] ?? '' }}"
                data-delete-empty-confirmation="{{ app(\App\Services\ApplicationMessageService::class)->getMessage(1234)['message'] ?? '' }}"
                data-delete-assigned-confirmation="{{ app(\App\Services\ApplicationMessageService::class)->getMessage(1235)['message'] ?? '' }}">
                <div>
                    <h3>Tags</h3>
                    <p>Organize and identify contacts using specific attributes.</p>
                </div>

                @if(auth()->user()->isCompanyOwner() || auth()->user()->isCompanyAdmin())
                    <button
                        type="button"
                        class="primary-btn"
                        id="addTagBtn"
                    >
                        + Add Tag
                    </button>
                @endif

            </div>

            <section class="card">

                <div class="organization-toolbar">
                    <input
                        type="search"
                        id="tagSearch"
                        class="search"
                        placeholder="Search tags..."
                    >

                    <div id="tagTableInfo" class="table-info">
                        Loading tags...
                    </div>
                </div>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Tag</th>
                                <th>Contacts</th>
                                <th>Created</th>
                                <th class="actions-heading">Actions</th>
                            </tr>
                        </thead>

                        <tbody id="tagsTable">
                            <tr>
                                <td colspan="4" class="message">
                                    Loading tags...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                @include('components.pagination', [
                    'idPrefix' => 'tags'
                ])

            </section>

        </div>

    </main>

</div>

{{-- Tag popups --}}
@include('components.add-edit-tag')
@include('components.tag-view-contacts')
@include('components.tag-add-contacts')

{{-- Shared confirmation popup --}}
@include('components.confirmation')

<script src="{{ asset('js/confirmation.js') }}" defer></script>
<script src="{{ asset('js/pop-up-forms.js') }}" defer></script>
<script src="{{ asset('js/contact-tags.js') }}" defer></script>

</body>
</html>
