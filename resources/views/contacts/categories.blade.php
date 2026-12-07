<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Categories - {{ config('branding.name') }}</title>

    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/contacts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/contact-organization.css') }}">
    <link rel="stylesheet" href="{{ asset('css/confirmation.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pop-up-forms.css') }}">
</head>
<body>

<div class="app-layout">

    @include('components.sidebar', ['activePage' => 'categories'])

    <main class="main-content">

        <header class="topbar">
            <h2>Contact Categories</h2>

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
                data-can-manage-categories="{{ auth()->user()->isCompanyOwner() || auth()->user()->isCompanyAdmin() ? 'true' : 'false' }}">
                <div>
                    <h3>Categories</h3>
                    <p>Organize your contacts into meaningful groups.</p>
                </div>

                @if(auth()->user()->isCompanyOwner() || auth()->user()->isCompanyAdmin())
                    <button
                        type="button"
                        class="primary-btn"
                        id="addCategoryBtn"
                    >
                        + Add Category
                    </button>
                @endif
                <!--
                <<script>
                    window.canManageCategories = {{ auth()->user()->isCompanyOwner() || auth()->user()->isCompanyAdmin() ? 'true' : 'false' }};
                </script>
-->
            </div>

            <section class="card">

                <div class="organization-toolbar">
                    <input
                        type="search"
                        id="categorySearch"
                        class="search"
                        placeholder="Search categories..."
                    >

                    <div id="categoryTableInfo" class="table-info">
                        Loading categories...
                    </div>
                </div>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Contacts</th>
                                <th>Created</th>
                                <th class="actions-heading">Actions</th>
                            </tr>
                        </thead>

                        <tbody id="categoriesTable">
                            <tr>
                                <td colspan="5" class="message">
                                    Loading categories...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                @include('components.pagination', [
                    'idPrefix' => 'categories'
                ])

            </section>

        </div>

    </main>

</div>

@include('components.add-edit-category')
@include('components.category-view-contacts')
@include('components.category-add-contacts')
@include('components.confirmation')

<script src="{{ asset('js/confirmation.js') }}" defer></script>
<script src="{{ asset('js/pop-up-forms.js') }}" defer></script>
<script src="{{ asset('js/contact-categories.js') }}" defer></script>

</body>
</html>
