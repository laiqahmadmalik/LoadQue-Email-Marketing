<aside class="sidebar">
    <div class="brand-logo">
        <img src="{{ asset('images/loadque-logo.png') }}"
             alt="LOADQUE Technologies">
    </div>

    <div class="brand-subtitle">
        {{ strtoupper(config('branding.tagline')) }}
    </div>

    <div class="nav-label">MAIN MENU</div>

    <a href="{{ route('dashboard') }}"
       class="nav-link {{ ($activePage ?? '') === 'dashboard' ? 'active' : '' }}">
        ▦ &nbsp; Dashboard
    </a>

    <a href="{{ route('contacts.index') }}"
       class="nav-link {{ ($activePage ?? '') === 'contacts' ? 'active' : '' }}">
        ♙ &nbsp; Contacts
    </a>

    <details class="nav-group"
        {{ in_array(($activePage ?? ''), ['categories', 'tags']) ? 'open' : '' }}>

        <summary class="nav-link nav-group-toggle
            {{ in_array(($activePage ?? ''), ['categories', 'tags']) ? 'active' : '' }}">
            ▤ &nbsp; Contact Organization
        </summary>

        <div class="nav-submenu">
            <a href="{{ route('contact-categories.index') }}"
               class="nav-link nav-sublink {{ ($activePage ?? '') === 'categories' ? 'active' : '' }}">
                Categories
            </a>

            <a href="{{ route('contact-tags.index') }}"
               class="nav-link nav-sublink {{ ($activePage ?? '') === 'tags' ? 'active' : '' }}">
                Tags
            </a>
        </div>
    </details>

    <a href="{{ route('campaigns.index') }}"
       class="nav-link {{ ($activePage ?? '') === 'campaigns' ? 'active' : '' }}">
        ✉ &nbsp; Campaigns
    </a>

    <a href="#" class="nav-link">▤ &nbsp; Reports</a>

    <div class="nav-label" style="margin-top: 25px;">
        MANAGEMENT
    </div>

    <a href="{{ route('sender-profile.show') }}"
       class="nav-link {{ ($activePage ?? '') === 'settings' ? 'active' : '' }}">
        ⚙ &nbsp; Sender Profile
    </a>
</aside>
