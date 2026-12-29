<x-layout title="We have your request" :indexed="false">
    <section class="wrap notice">
        <span class="disc"><x-icon name="check"/></span>
        <h1>Thank you. We’ll <span class="grad">call you</span></h1>
        <p class="lead">Our front desk will call {{ $phone }} to confirm. Your visit isn’t fixed until we’ve spoken. If it’s urgent, don’t wait: call us now.</p>
        <div class="actions"><a class="btn btn-main" href="tel:+{{ config('clinic.phone') }}"><x-icon name="phone"/> Call now</a><a class="btn btn-line" href="{{ route('home') }}">Back to home</a></div>
    </section>
</x-layout>
