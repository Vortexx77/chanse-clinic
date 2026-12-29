@props(['name', 'alt', 'width', 'height'])
<img src="{{ asset("images/{$name}.webp") }}" alt="{{ $alt }}" width="{{ $width }}" height="{{ $height }}" {{ $attributes }}>
