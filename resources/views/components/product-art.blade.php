@props(['product'])
<div class="product-art art-{{ $product->illustration }}">@if($product->image)<img src="/media/{{ $product->image }}" alt="{{ $product->name }}" loading="lazy">@else<svg viewBox="0 0 320 280" aria-hidden="true"><use href="/products.svg#{{ $product->illustration }}"/></svg>@endif</div>
