@extends('layouts.app')

@section('content')
   <script src="https://js.stripe.com/v3/"></script>

    <style>
        .StripeElement {
            padding: 12px;
            background: #f5f5f5;
            border-radius: 6px;
            height: 45px;
        }

        .checkout-summary-table {
            width: 100%;
            table-layout: auto;
            margin-bottom: 0;
        }

        .checkout-summary-table td {
            vertical-align: middle;
        }

        .checkout-summary-table td:first-child {
            min-width: 0;
        }

        .checkout-summary-table td:last-child {
            width: 1%;
            min-width: 88px;
            padding-left: 16px;
            text-align: right;
            white-space: nowrap;
        }

        .checkout-summary-table td:last-child span {
            display: inline-block;
            white-space: nowrap;
        }
    </style>   

<nav class="dsdsd" aria-label="breadcrumb">
    <div class="container">
        <ol class="breadcrumb custom-breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            
            <li class="breadcrumb-item active" aria-current="page"><span>Checkout</span></li>
        </ol>
    </div>
</nav>






 <!-- Cart Section -->
        <div class="flat-spacing-13">
            <div class="container">
                <form id="payment-form">
                @csrf
                  <div class="row">
                    <div class="col-xl-8">
                    <div class="box-ip-checkout">
                         <div class="checkout_form_flil">
                         <div class="title text-lg fw-medium">Checkout</div><br>
                         <div class="row">
                         <div class="col-xl-6 col-lg-6 col-md-6 col-sm-6 col-12">
                             <div class="form-group">
                                <input class="form-control" id="firstname" placeholder="First name" type="text" name="first_name">
                            </div>
                         </div> 
                         <div class="col-xl-6 col-lg-6 col-md-6 col-sm-6 col-12">
                             <div class="form-group">
                                <input class="form-control" id="lastname" placeholder="Last name" type="text"  name="last_name">
                            </div>
                         </div>
                        <div class="col-xl-6 col-lg-6 col-md-6 col-sm-6 col-12">
                             <div class="form-group">
                               <input class="form-control"
								   id="phone"
								   type="text"
								   name="phone"
								   placeholder="Phone"
								   maxlength="12"
								   oninput="this.value = this.value.replace(/[^0-9]/g,'')">
                            </div>
                         </div>
                          <div class="col-xl-6 col-lg-6 col-md-6 col-sm-6 col-12">
                              <div class="form-group">
                                  <label for="country">Country</label>
                                  <select class="form-control" id="country" name="country" required autocomplete="country">
                                      <option value="GB" selected>United Kingdom</option>
                                  </select>
                              </div>
                          </div>
                          <div class="col-xl-12 col-lg-12 col-md-12 col-sm-12 col-12">
                              <div class="form-group">
                                  <label for="address">Address</label>
                                  <input class="form-control" id="address" type="text" name="address" placeholder="Address" autocomplete="address-line1" required>
                              </div>
                          </div>
                          <div class="col-xl-6 col-lg-6 col-md-6 col-sm-6 col-12">
                              <div class="form-group">
                                  <label for="city">Town/City</label>
                                  <input class="form-control" id="city" type="text" name="city" placeholder="Town/City" autocomplete="address-level2" required>
                              </div>
                          </div>
                          <div class="col-xl-6 col-lg-6 col-md-6 col-sm-6 col-12">
                              <div class="form-group">
                                  <label for="code">Postcode</label>
                                  <input class="form-control" id="code" type="text" name="zipcode" placeholder="e.g. SW1A 1AA" autocomplete="postal-code" maxlength="8" pattern="(?:GIR 0AA|[A-Z]{1,2}[0-9][0-9A-Z]? ?[0-9][A-Z]{2})" title="Enter a valid UK postcode (e.g. SW1A 1AA)" oninput="this.value = this.value.toUpperCase()" required>
                              </div>
                          </div>


                         </div>


                    </div>

                    <div class="box-ip-contact contact_inform_check">
                        @if(!auth()->check())
                        <div class="title">
                            <div class="text-lg fw-medium">Contact Information</div><br>
                            <a href="#login" data-bs-toggle="offcanvas" class="text-sm link">Email</a>
                        </div>
                    @endif

                        <fieldset class="tf-field style-2 style-3">
                            <input class="form-control" id="email" placeholder="Email" type="text"  name="email">
                        </fieldset>

                    </div>
                    <!--div class="box-ip-shipping">
                        <div class="title text-lg fw-medium">Shipping Method</div>
                        <fieldset class="mb_16">
                            <label for="freeship" class="check-ship">
                                <input type="radio" id="freeship" class="tf-check-rounded" name="checkshipping">
                                <span class="text text-sm">
                                    <span>Free Shipping (Estimate in 7/10 - 10/10/2025)</span>
                                    <span class="price">$00.00</span>
                                </span>
                            </label>
                        </fieldset>
                        <fieldset>
                            <label for="expship" class="check-ship">
                                <input type="radio" id="expship" class="tf-check-rounded" name="checkshipping"
                                    checked>
                                <span class="text text-sm">
                                    <span>Express Shipping (Estimate in 4/10 - 5/10/2025)</span>
                                    <span class="price">$10.00</span>
                                </span>
                            </label>
                        </fieldset>
                    </div>
                    <div class="box-ip-payment">
                        <div class="title">
                            <div class="text-lg fw-medium mb_4">Payment</div>
                            <p class="text-sm text-main">All transactions are secure and encrypted.</p>
                        </div>
                        <fieldset class="mb_12">
                            <label for="bank-transfer" class="check-payment">
                                <input type="checkbox" id="bank-transfer" class="tf-check-rounded"
                                    name="bank-transfer">
                                <span class="text-payment text-sm">Direct bank transfer</span>
                            </label>
                        </fieldset>
                        <p class="mb_16 text-main">Make your payment directly into our bank account. Please use
                            your Order ID as the payment reference.Your order will not be shipped until the
                            funds have cleared in our account.</p>
                        <div class="payment-method-box" id="payment-method-box">
                            <div class="payment-item mb_16">
                                <label for="delivery" class="payment-header collapsed" data-bs-toggle="collapse"
                                    data-bs-target="#delivery-payment" aria-controls="delivery-payment">
                                    <input type="radio" name="payment-method" class="tf-check-rounded"
                                        id="delivery">
                                    <span class="pay-title text-sm">Cash on delivery</span>
                                </label>
                                <div id="delivery-payment" class="collapse"
                                    data-bs-parent="#payment-method-box"></div>
                            </div>
                            <div class="payment-item mb_16">
                                <label for="credit-card" class="payment-header" data-bs-toggle="collapse"
                                    data-bs-target="#credit-card-payment" aria-controls="credit-card-payment">
                                    <input type="radio" name="payment-method" class="tf-check-rounded"
                                        id="credit-card" checked>
                                    <span class="pay-title text-sm">Credit Card</span>
                                </label>
                                <div id="credit-card-payment" class="collapse show"
                                    data-bs-parent="#payment-method-box">
                                    <div class="payment-body">
                                        <fieldset class="ip-card mb_16">
                                            <input type="text" class="style-2" placeholder="Card number">
                                            <img class="card-logo" width="41" height="12"
                                                src="images/payment/visa-2.png" alt="card">
                                        </fieldset>
                                        <div class="grid-2 mb_16">
                                            <input type="text" class="style-2"
                                                placeholder="Expiration date (MM/YY)">
                                            <input type="text" class="style-2" placeholder="Sercurity code">
                                        </div>
                                        <fieldset class="mb_16">
                                            <input type="text" class="style-2" placeholder="Name on card">
                                        </fieldset>
                                        <div class="cb-ship">
                                            <input type="checkbox" checked class="tf-check" id="checkShip">
                                            <label for="checkShip" class="text-sm text-main">Use shipping
                                                address as billing address</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="payment-item paypal-payment mb_16">
                                <label for="paypal" class="payment-header collapsed" data-bs-toggle="collapse"
                                    data-bs-target="#paypal-payment" aria-controls="paypal-payment">
                                    <input type="radio" name="payment-method" class="tf-check-rounded"
                                        id="paypal">
                                    <span class="pay-title text-sm">PayPal<img class="card-logo" width="78"
                                            height="20" src="images/payment/paypal-2.png" alt="apple"></span>
                                </label>
                                <div id="paypal-payment" class="collapse" data-bs-parent="#payment-method-box">
                                </div>
                            </div>
                        </div>
                        <p class="text-dark-6 text-sm">Your personal data will be used to process your order,
                            support your experience throughout this website, and for other purposes described in
                            our <a href="#"
                                class="fw-medium text-decoration-underline link text-sm">privacy policy.</a></p>

                    </div -->
                        <div id="card-element" class="StripeElement"></div>
                     </div>
                    </div>
                    <div class="col-xl-4">
                        <div class="tf-page-cart-sidebar">
                            <div class="cart-box order-box">
                                <div class="title text-lg fw-medium">In your cart</div>
                                <ul class="list-order-product">

									@forelse($cartItems as $item)
										@php
											$product = $item->product;
											$price = $item->custom_price !== null
                                                ? (float) $item->custom_price
                                                : \App\Services\CartService::addVat((float) ($product->price ?? 0));
											$total = $price * $item->quantity;
											$custom = $item->custom_attributes;
										@endphp

										<li class="order-item">
											<figure class="img-product">
											<a href="{{ route('product.detail', $product->slug) }}" class="img-box">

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
                                            </a>
												<span class="quantity">{{ $item->quantity }}</span>
											</figure>

											<div class="content">
												<div class="info">
													<p class="name text-sm fw-medium">{{ $product->name }}</p>

													<!--span class="variant text-xs text-dark-6">
														
													</span-->
												</div>

												<span class="price text-sm fw-medium">
													£ {{ number_format($total, 2) }}
												</span>
											</div>
										</li>

									@empty
										<p class="text-center text-muted">Your cart is empty.</p>
									@endforelse

								</ul>

                                <table class="table table-striped checkout-summary-table">

    {{-- Items Total --}}
    <tr>
        <td>Items Total ({{ cart_count() }} items)</td>
        <td>
            <span id="cartTotal">
                £ {{ number_format($subtotal, 2) }}
            </span>
        </td>
    </tr>


    {{-- Offer --}}
    @if(!empty($offers) && $offers->count() > 0)

        @foreach($offers as $offer)

        <tr class="offerRow">
            <td>
                Offer Applied:
                <strong>{{ $offer->title }}</strong>
            </td>

            <td class="text-danger">
                <span class="offers_list">
                    - £{{ number_format($offerDiscount, 2) }}
                </span>
            </td>
        </tr>

        @endforeach

    @endif


    {{-- Coupon --}}
    @if($couponDiscount > 0)

        <tr>
            <td>
                Coupon Applied:
                <strong>{{ session('coupon.code') }}</strong>
            </td>

            <td class="text-danger">
                - £{{ number_format($couponDiscount, 2) }}
            </td>
        </tr>

    @endif


    {{-- Subtotal after discount --}}
    <tr class="fw-bold">
        <td>Sub Total</td>
        <td>
            <span id="finalTotal">
                £ {{ number_format($subtotalAfterDiscount ?? ($grandTotal - $shipping - $priorityFee), 2) }}
            </span>
        </td>
    </tr>


    {{-- Shipping --}}
    <tr>
        <td>Shipping (Standard Delivery - Fixed)</td>
        <td>
            <span id="shipping_charge">
                £ {{ number_format($shipping, 2) }}
            </span>
        </td>
    </tr>

    <tr id="priorityRow" @if(! $prioritySelected) style="display:none;" @endif>
        <td>Priority Service</td>
        <td>
            <span id="priority_fee">
                £ {{ number_format($priorityFee, 2) }}
            </span>
        </td>
    </tr>


    {{-- VAT --}}
    <tr>
        <td>Includes VAT ({{ $vatPercent }}%)</td>
        <td>
            <span id="vat_amount">
                £ {{ number_format($vatAmount, 2) }}
            </span>
        </td>
    </tr>


    {{-- Final Total --}}
    <tr class="fw-bold">
        <td>Total incl. VAT</td>
        <td>
            <span id="grandTotal">
                £ {{ number_format($grandTotal, 2) }}
            </span>
        </td>
    </tr>

</table>
                <div class="priority-service-box mb-3">
                    @if($priorityValidation['eligible'])
                        <label class="d-flex gap-2 align-items-start">
                            <input type="checkbox" id="priority_service" name="priority_service" @checked($prioritySelected)>
                            <span>
                                <strong>Priority Service</strong><br>
                                <small>{{ $priorityValidation['message'] }} Additional charge: £{{ number_format($priorityValidation['priorityFee'], 2) }}.</small>
                            </span>
                        </label>
                        <small id="priority_message" class="text-success d-block mt-1">Estimated dispatch: {{ $priorityValidation['dispatchLabel'] }}</small>
                    @else
                        <div class="text-muted">
                            <strong>Priority Service unavailable</strong><br>
                            <small id="priority_message">{{ $priorityValidation['reason'] }}</small>
                        </div>
                    @endif
                </div>
                <div class="notes text-left"><h5>Important — Please Review Carefully</h5>

<p>As many of our products are made to measure, please confirm all measurements and selections before placing your order. For assistance, contact us at <a href="mailto:{{ site_settings()->contact_email }}">{{ site_settings()->contact_email }}</a> or <a href="tel:{{ site_settings()->contact_phone }}">{{ site_settings()->contact_phone }}</a>.</p>

                </div>                
                                <div class="btn-order">
                                    <button type="submit"  class="tf-btn btn-dark2" id="submit">Place order</button>
                                </div>
                            

                        </div>
                    </div>
                </div>
                              
            </div>
            </form>
        </div>
        <!-- /Cart Section -->
</div>

<script>
    const stripe = Stripe("{{ config('services.stripe.key') }}");

    const elements = stripe.elements();
    const card = elements.create("card");
    card.mount("#card-element");

    const form = document.getElementById("payment-form");

    const priorityCheckbox = document.getElementById('priority_service');
    if (priorityCheckbox) {
        priorityCheckbox.addEventListener('change', function () {
            fetch("{{ route('priority.toggle') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': "{{ csrf_token() }}"
                },
                body: JSON.stringify({
                    priority_service: this.checked,
                    postcode: document.getElementById('code').value
                })
            })
            .then(async res => {
                const data = await res.json();
                if (!res.ok || (this.checked && !data.validation.eligible)) {
                    throw new Error(data.validation?.reason || data.message || 'Priority Service is unavailable.');
                }
                location.reload();
            })
            .catch(err => {
                alert(err.message);
                this.checked = false;
            });
        });
    }
	
	form.addEventListener("submit", async (e) => {
    e.preventDefault();

    const postcodeInput = document.getElementById('code');
    postcodeInput.value = postcodeInput.value.trim().toUpperCase().replace(/\s+/g, '').replace(/(.{3})$/, ' $1');
    const ukPostcodePattern = /^(GIR 0AA|[A-Z]{1,2}[0-9][0-9A-Z]? [0-9][A-Z]{2})$/;
    if (!ukPostcodePattern.test(postcodeInput.value)) {
        alert('Please enter a valid UK postcode, for example SW1A 1AA.');
        postcodeInput.focus();
        return;
    }

    const btn = document.getElementById("submit");
    const defaultBtnText = btn.innerText;
    btn.disabled = true;
    btn.innerText = "Processing...";

    try {
        const intentResponse = await fetch("/checkout/create-intent", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "Accept": "application/json",
                "X-CSRF-TOKEN": "{{ csrf_token() }}"
            },
            body: JSON.stringify({
                amount: "{{ $grandTotal }}",
                first_name: document.getElementById('firstname').value,
                last_name: document.getElementById('lastname').value,
                phone: document.getElementById('phone').value,
                zipcode: document.getElementById('code').value,
                email: document.getElementById('email').value,
                city: document.getElementById('city').value,
                country: document.getElementById('country').value,
                address: document.getElementById('address').value,
                priority_service: document.getElementById('priority_service')?.checked ? 1 : 0,
            })
        });

        const secret = await intentResponse.json().catch(() => ({}));
        if (!intentResponse.ok) {
            throw new Error(secret.message || 'Unable to initialize payment. Please check your details and try again.');
        }

        if (!secret.clientSecret) {
            throw new Error("Stripe client secret missing!");
        }

        const result = await stripe.confirmCardPayment(secret.clientSecret, {
            payment_method: {
                card: card,
                billing_details: {
                    name: document.getElementById('firstname').value + ' ' + document.getElementById('lastname').value
                }
            }
        });

        if (result.error) {
            throw new Error(result.error.message || "Payment failed. Please try again.");
        }

        const paymentIntent = result.paymentIntent;

        const formData = new FormData();
        formData.append('_token', "{{ csrf_token() }}");
        formData.append('payment_intent_id', paymentIntent.id);
        formData.append('first_name', document.getElementById('firstname').value);
        formData.append('last_name', document.getElementById('lastname').value);
        formData.append('phone', document.getElementById('phone').value);
        formData.append('zipcode', document.getElementById('code').value);
        formData.append('email', document.getElementById('email').value);
        formData.append('city', document.getElementById('city').value);
        formData.append('country', document.getElementById('country').value);
        formData.append('address', document.getElementById('address').value);
        formData.append('total', "{{ $grandTotal }}");
        formData.append('session_id', "{{ session()->getId() }}");
        formData.append('priority_service', document.getElementById('priority_service')?.checked ? 1 : 0);

        const processResponse = await fetch("{{ route('checkout.process') }}", {
            method: "POST",
            headers: {
                "Accept": "application/json",
                "X-CSRF-TOKEN": "{{ csrf_token() }}"
            },
            body: formData
        });

        const contentType = processResponse.headers.get('content-type') || '';
        const processData = contentType.includes('application/json')
            ? await processResponse.json().catch(() => ({}))
            : {};

        if (!processResponse.ok) {
            const detail = processData.message || 'Unable to finalize your order.';
            alert(`Your payment succeeded (reference: ${paymentIntent.id}), but there was an issue recording your order: ${detail} Please contact customer support instead of paying again.`);
            btn.disabled = false;
            btn.innerText = defaultBtnText;
            return;
        }

        if (processData.redirect_url) {
            window.location.href = processData.redirect_url;
        } else if (processResponse.redirected && processResponse.url) {
            window.location.href = processResponse.url;
        } else {
            window.location.href = "{{ route('checkout.success') }}";
        }
    } catch (err) {
        console.error("Checkout error:", err);
        alert(err?.message || "Payment failed. Please try again.");
        btn.disabled = false;
        btn.innerText = defaultBtnText;
    }
});


</script>






@endsection
