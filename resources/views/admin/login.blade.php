<!doctype html>
<html lang="en">
<x-admin.head title="Sign in" script="resources/js/login.js"/>
<body class="login">
<x-sprite/>
<main>
    <div class="login-top"><a class="brand" href="{{ route('home') }}"><img src="{{ asset('images/logo.webp') }}" alt="" width="380" height="303"><span><b>Chanse</b><span>Physician &amp; Children’s Clinic</span></span></a><x-theme-switch/></div>
    <form method="post" action="{{ route('admin.login.store') }}">
        @csrf
        <h1>Welcome <span class="grad">back</span></h1>
        <p>Sign in to see who is waiting for a call.</p>
        <label class="field" for="email">Email<input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required data-empty="Please enter your email." data-problem="Please check this email address." @error('email') aria-invalid="true" aria-describedby="email-problem" @enderror>@error('email')<span class="bad" id="email-problem" role="alert">{{ $message }}</span>@enderror</label>
        <div class="field"><label for="password">Password</label><div class="secret"><input id="password" name="password" type="password" autocomplete="current-password" required data-empty="Please enter your password."><button class="needs-script" type="button" aria-label="Show password" aria-pressed="false"><x-icon name="eye"/></button></div>@error('password')<span class="bad" role="alert">{{ $message }}</span>@enderror</div>
        <label class="tick"><input type="checkbox" name="remember" value="1"><span>Keep me signed in on this computer</span></label>
        <button class="btn btn-main">Sign in <x-icon name="arrow-right"/></button>
        <p class="hint">Forgot your password? Ask an administrator to set a new one.</p>
    </form>
</main>
<div class="scene" aria-hidden="true">
    <x-admin.arcs/>
    <div class="doorways"><span class="door tint"><x-picture name="cardio"/></span><span class="door tall"><x-site-image name="reception" alt="" width="1100" height="1400"/></span><span class="door"><x-site-image name="hero-care" alt="" width="1900" height="1268"/></span></div>
</div>
</body>
</html>
