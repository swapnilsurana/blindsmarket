<div class="tf-mini-cart-items">
    @forelse($cartItems as $item)
        <div class="tf-mini-cart-item">
            <div class="tf-mini-cart-image">
                <a href="{{ route('product-detial', $item->product_id) }}">
                    <img src="{{ $item->product->image_url ?? asset('assets/img/default.png') }}" alt="">
                </a>
            </div>
            <div class="tf-mini-cart-info">
                <div class="d-flex justify-content-between">
                    <a class="title link text-md fw-medium" href="{{ route('product-detial', $item->product_id) }}">
                        {{ $item->product->name }}
                    </a>
                    <i class="icon icon-close remove fs-12" data-id="{{ $item->id }}"></i>
                </div>

                <p class="price-wrap text-sm fw-medium">
                    <span class="new-price text-primary">${{ number_format($item->custom_price, 2) }}</span>
                </p>

                <div class="wg-quantity small">
                    <button class="btn-quantity minus-btn" data-id="{{ $item->id }}">-</button>
                    <input class="quantity-product font-4" type="text" value="{{ $item->quantity }}">
                    <button class="btn-quantity plus-btn" data-id="{{ $item->id }}">+</button>
                </div>
            </div>
        </div>
    @empty
        <p class="text-center py-3">Your cart is empty.</p>
    @endforelse
</div>
