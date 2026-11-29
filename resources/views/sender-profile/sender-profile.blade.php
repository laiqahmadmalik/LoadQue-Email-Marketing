
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sender Profile - {{ config('branding.name') }}</title>

    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sender-profile.css') }}">
    <link rel="stylesheet" href="{{ asset('css/confirmation.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pop-up-forms.css') }}">
</head>

<body>

<div class="app-layout">

    @include('components.sidebar', ['activePage' => 'settings'])

    <main class="main-content">

        <header class="topbar">
            <h2>Sender Profile</h2>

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

        <div class="sender-profile-content">
        <!--
            <div class="sender-profile-welcome">
                <h1>Sender Profile</h1>
                <p>Manage your email sender information and verification status.</p>
            </div>
-->

            @if ($senderProfile)

               <div class="sender-profile-toolbar">
                    <button
                        type="button"
                        class="sender-profile-edit-btn"
                        onclick="PopUpForms.open('senderProfileModal')"
                    >
                        Edit Sender Profile
                    </button>
                </div>

                <section class="sender-profile-section">

                    <h3>Sender Details</h3>

                    <div class="sender-profile-details">

                        <div class="sender-profile-detail-row">
                            <span class="sender-profile-detail-label">Sender ID</span>
                            <span class="sender-profile-detail-value">
                                {{ $senderProfile->sender_code }}
                            </span>
                        </div>

                        <div class="sender-profile-detail-row">
                            <span class="sender-profile-detail-label">Sender Name</span>
                            <span class="sender-profile-detail-value">
                                {{ $senderProfile->sender_name }}
                            </span>
                        </div>

                        <div class="sender-profile-detail-row">
                            <span class="sender-profile-detail-label">From Email</span>
                            <span class="sender-profile-detail-value">
                                {{ $senderProfile->from_email }}
                            </span>
                        </div>

                        <div class="sender-profile-detail-row">
                            <span class="sender-profile-detail-label">Reply-To Email</span>
                            <span class="sender-profile-detail-value">
                                {{ $senderProfile->reply_to_email }}
                            </span>
                        </div>

                        <div class="sender-profile-detail-row">
                            <span class="sender-profile-detail-label">Reply-To Verification</span>
                            <span class="sender-profile-detail-value sender-profile-status
                                {{ $senderProfile->reply_to_verified_at ? 'sender-profile-status-active' : 'sender-profile-status-pending' }}">
                                {{ $senderProfile->reply_to_verified_at ? 'Verified' : 'Pending verification' }}
                            </span>
                        </div>

                        <div class="sender-profile-detail-row">
                            <span class="sender-profile-detail-label">Account Status</span>
                            <span class="sender-profile-detail-value sender-profile-status
                                {{ $senderProfile->is_active ? 'sender-profile-status-active' : 'sender-profile-status-inactive' }}">
                                {{ $senderProfile->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>

                    </div>

                </section>

            @else

                <section class="sender-profile-section">
                    <h3>Sender Details</h3>

                    <div class="sender-profile-empty-state">
                        No sender profile has been created for your account yet.
                    </div>
                </section>

            @endif

        </div>

    </main>

</div>
@include('components.edit-sender-profile')
@include('components.confirmation')

<script src="{{ asset('js/confirmation.js') }}" defer></script>
<script src="{{ asset('js/pop-up-forms.js') }}" defer></script>
<script src="{{ asset('js/sender-profile.js') }}" defer></script>
</body>
</html>
