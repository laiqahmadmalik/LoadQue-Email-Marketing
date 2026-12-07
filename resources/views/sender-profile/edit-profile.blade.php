<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Sender Profile - {{ config('branding.name') }}</title>

    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sender-profile-edit.css') }}">
</head>

<body>

<div class="app-layout">

    @include('components.sidebar', ['activePage' => 'settings'])

    <main class="main-content">

        <header class="topbar">
            <h2>Edit Sender Profile</h2>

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

        <div class="sender-profile-edit-content">

            <section class="sender-profile-edit-section">

                <h3>Sender Details</h3>

                @if ($errors->any())
                    <div class="sender-profile-error">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form
                    id="senderProfileForm"
                    method="POST"
                    action="{{ route('sender-profile.update') }}"
                    data-success-url="{{ route('sender-profile.show') }}"
                >
                    @csrf
                    @method('PUT')

                    <div class="sender-profile-form-group">
                        <label for="sender_name">Sender Name</label>
                        <input
                            type="text"
                            id="sender_name"
                            name="sender_name"
                            value="{{ old('sender_name', $senderProfile->sender_name) }}"
                            maxlength="255"
                            required
                        >
                    </div>

                    <div class="sender-profile-form-group">
                        <label for="from_email">From Email</label>
                        <input
                            type="email"
                            id="from_email"
                            value="{{ $senderProfile->from_email }}"
                            readonly
                        >
                        <small>This email address is managed by the platform and cannot be changed here.</small>
                    </div>

                    <div class="sender-profile-form-group">
                        <label for="reply_to_email">Reply-To Email</label>
                        <input
                            type="email"
                            id="reply_to_email"
                            name="reply_to_email"
                            value="{{ old('reply_to_email', $senderProfile->reply_to_email) }}"
                            maxlength="255"
                            required
                        >
                        <small>Replies to your campaigns will be sent to this email address.</small>
                    </div>

                    <div class="sender-profile-edit-actions">
                        <a href="{{ route('sender-profile.show') }}" class="sender-profile-cancel-btn">
                            Cancel
                        </a>

                        <button type="submit" class="sender-profile-save-btn">
                            Save Changes
                        </button>
                    </div>

                </form>

            </section>

        </div>

    </main>

</div>
@include('components.confirmation')

<script src="{{ asset('js/confirmation.js') }}"></script>
<script src="{{ asset('js/sender-profile.js') }}"></script>
</body>
</html>
