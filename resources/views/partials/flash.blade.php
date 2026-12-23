@if (session('success') || session('error'))
    <div
        data-duitku-flash
        data-toast-type="{{ session('error') ? 'error' : 'success' }}"
        data-toast-message="{{ session('success') ?? session('error') }}"
        hidden
    ></div>
@endif
