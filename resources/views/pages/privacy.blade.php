<x-layout title="Privacy" description="What Chanse Clinic does with the details you send through this website.">
    <section class="wrap notice prose">
        <h1>Your <span class="grad">details</span></h1>
        <p class="lead">This page covers what you send us through this website.</p>
        <h2>What we ask for</h2>
        <p>When you book a visit, we ask for a name, a phone number, the service you need and when you’d like to come. You can add a note if you want to. When you send a message, we ask for your name, your phone number and, if you like, your email address.</p>
        <h2>What we do with it</h2>
        <p>Our staff use it to call you and arrange your visit or answer your message. Notes and messages are stored encrypted. We don’t sell your details or use them for advertising, and this website has no advertising cookies.</p>
        @if (config('clinic.visit_retention_months'))
            <p>We delete finished requests after {{ config('clinic.visit_retention_months') }} months.</p>
        @endif
        <h2>The newsletter</h2>
        <p>If you subscribe, we keep your email address to send you updates and health tips. Ask us at any time and we’ll take it off the list.</p>
        <h2>WhatsApp and Google Maps</h2>
        <p>WhatsApp and the map on our contact page are run by other companies. Their own privacy terms apply to what you send them, and the map may set Google’s cookies.</p>
        <h2>Seeing, correcting or deleting your details</h2>
        <p>Email <a href="mailto:{{ config('clinic.email') }}">{{ config('clinic.email') }}</a> or call <a href="tel:+{{ config('clinic.phone') }}">{{ App\Support\PhoneNumber::display(config('clinic.phone')) }}</a>.</p>
    </section>
</x-layout>
