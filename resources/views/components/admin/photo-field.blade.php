@props(['of'])
{{-- Needs the script, which redraws the photo and so drops the place it was taken. --}}
<div class="photo-pick"><span class="frame"><x-portrait :member="$of" alt=""/></span><div><label class="btn btn-quiet needs-script"><x-icon name="image-up"/>{{ $of->photo ? 'Change photo' : 'Add photo' }}<input class="hide" type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label><small @class(['bad' => $errors->has('photo')])>{{ $errors->first('photo') ?: 'JPG, PNG or WebP, up to 5 MB' }}</small></div></div>
