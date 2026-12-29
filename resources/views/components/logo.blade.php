@props(['size' => 42])
<img
    src="{{ asset('logo.jpg') }}"
    alt="Logo {{ $globalStoreSetting?->store_name ?? 'Bintang Florist & Digital Printing' }}"
    width="{{ $size }}"
    height="{{ $size }}"
    style="width: {{ $size }}px; height: {{ $size }}px; object-fit: cover; border-radius: 10px; border: 1px solid #e2e8f0; background: #fff; flex-shrink: 0; display: block;"
>
