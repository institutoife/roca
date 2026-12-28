@props(['name', 'alt', 'hero' => false, 'class' => '', 'width' => 1000, 'height' => 667, 'sizes' => '(max-width: 639px) calc(100vw - 40px), (max-width: 959px) calc(50vw - 40px), 390px'])
<img src="{{ asset('images/home/'.$name.'.webp') }}"
     srcset="{{ asset('images/home/'.$name.'-small.webp') }} 600w, {{ asset('images/home/'.$name.'.webp') }} {{ $hero ? '1400' : $width }}w"
     sizes="{{ $sizes }}" alt="{{ $alt }}" width="{{ $hero ? '1400' : $width }}" height="{{ $hero ? '933' : $height }}"
     class="{{ $class }}" loading="{{ $hero ? 'eager' : 'lazy' }}" decoding="async" @if($hero) fetchpriority="high" @endif>
