@csrf
<input type="hidden" name="submission_key" value="{{ old('submission_key', (string) Str::uuid()) }}">
<div class="trap" aria-hidden="true"><label>Leave this empty<input name="company_website" tabindex="-1" autocomplete="off"></label></div>
@error('submission_key')<p class="bad" role="alert">{{ $message }}</p>@enderror
@error('company_website')<p class="bad" role="alert">{{ $message }}</p>@enderror
