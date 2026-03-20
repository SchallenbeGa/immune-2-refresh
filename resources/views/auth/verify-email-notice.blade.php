<div class="verify-email-notice" id="verify-email-notice">
    <h2>Verify Your Email</h2>
    <p>{{ $message }}</p>

    @auth
    <form hx-post="{{ route('htmx.verification.send') }}" hx-target="#verify-email-notice" hx-swap="innerHTML">
        @csrf
        <button type="submit">Resend Verification Email</button>
    </form>

    <!-- Live HTMX check every 5 seconds -->
    <div
        hx-get="{{ route('htmx.verification.status') }}"
        hx-trigger="every 5s"
        hx-target="#verify-email-notice"
        hx-swap="none"
    ></div>
    @endauth
</div>
