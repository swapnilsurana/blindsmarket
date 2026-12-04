<div class="row g-4">

    @if($products->count())
        @foreach($products as $product)
            <div class="col-6 col-md-4 col-lg-3 product-card1">
                <a href="{{ route('product.detail', $product->slug) }}">
                    <div class="cushion-card p-3">

                        <div class="cushion-img-wrapper">
                            @if($product->primary_image && $product->primary_image !== 'products/')
                                <img loading="lazy"
                                     src="{{ asset('storage/' . $product->primary_image) }}"
                                     alt="{{ $product->name }}" loading="lazy">
                            @elseif($product->secondary_image && $product->secondary_image !== 'products/')
                                <img loading="lazy"
                                     src="{{ asset('storage/' . $product->secondary_image) }}"
                                     alt="{{ $product->name }}" loading="lazy">
                            @else
                                <img loading="lazy"
                                     src="{{ asset('storage/products/PlaceholderImage01.png') }}"
                                     alt="{{ $product->name }}" loading="lazy">
                            @endif
                        </div>

                        <div>
                            <h5 class="fw_head">
                                {{ strlen($product->name) > 18 ? substr($product->name, 0, 18).'...' : $product->name }}
                            </h5>

                            <p class="mb-1">
                                from <span class="price-tag">£{{ number_format($product->start_from, 2) }}</span> <small class="text-muted">incl. VAT</small>
                            </p>
                        </div>

                        @php $tag = $product->tags->first(); @endphp

                        @if ($tag)
                            <div class="product_badge">
                                <span>{{ $tag->name }}</span>
                            </div>
                        @endif

                    </div>
                </a>
            </div>
        @endforeach
    @endif
</div>


{{-- SHOW EMPTY MESSAGE ONLY ON FIRST PAGE --}}
@if($products->isEmpty() && request()->page <= 1)
    <div class="col-12 text-center py-5">
        <h5 class="mb-2">No products found</h5>
        <p class="text-muted">Please try a different category or check back later.</p>
    </div>
@endif
