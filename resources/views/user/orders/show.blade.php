@extends('layouts.app')

@section('content')

  <style>

.order_details_prodct_list .order-wrapper{
    width:100%;
    max-width:1100px;
    margin:auto;
}

.order_details_prodct_list .order-header{
    display: grid;
    grid-template-columns: 120px 2fr 2fr 0.7fr 0.7fr 0.8fr 1fr;
    font-weight: bold;
    padding: 8px 0;
    border-bottom: 1px solid #a7afab;
}

.order_details_prodct_list .order-row{
    display:grid;
    grid-template-columns: 120px 2fr 2fr 0.7fr 0.7fr 0.8fr 1fr;
    padding:10px 0;
    align-items:center;
}

.order_details_prodct_list .product-image img{
    width:100px;
    height:80px;
    object-fit:cover;
    border:1px solid #ddd;
}

.order_details_prodct_list .order-section{
    margin-top:25px;
    border-bottom: 1px solid #e1e1e1;
    padding-bottom:15px;
}

.order_details_prodct_list .spec-grid{
    display:grid;
    grid-template-columns: 1fr 1fr;
    margin-top:10px;
    gap:0px;
}

.order_details_prodct_list .spec-item{
    display:grid;
    grid-template-columns: 160px 1fr;
    margin-bottom:5px;
	font-size: 14px;
}

.order_details_prodct_list .label{
    font-weight:bold;
}

.order_details_prodct_list .install-info{
    margin-top:15px;
}
.order-footer{
	margin-top:0 !important;
}
</style>

<section class="my_order_detai_sec">
         <div class="container">
            <div class="order-wrapper">
            <button class="back-btn" onclick="history.back()">← Back </button>
             <div class="row">
             <div class="col-xl-6 col-lg-6 col-md-6 col-sm-6">
             <div class="order_detai_head">
             <h3>Order <span>#{{ $order->order_number }}</span></h3>
             <small>Placed on {{ $order->created_at->format('d M Y') }}</small>
             </div>    
             </div>
             <div class="col-xl-6 col-lg-6 col-md-6 col-sm-6">
                 <div class="order_details_statu">
                    <div class="status processing">Processing</div>
                </div>
                 </div> 
             </div>
             <div class="tracking">
              <div class="step active">
                 <div class="circle"></div>
                 <span>Placed</span>
              </div>
              <div class="step active">
                 <div class="circle"></div>
                 <span>Processing</span>
              </div>
              <div class="step">
                 <div class="circle"></div>
                 <span>Shipped</span>
              </div>
              <div class="step">
                 <div class="circle"></div>
                 <span>Delivered</span>
              </div>
              </div>
             
        
            <div class="order_detail_items_box">
            <h3>Ordered Items</h3>
           
                
                <section class="order_details_prodct_list">
                <!-- HEADER -->
                <div class="order-header">
                    <div>Image</div>
                    <div>Type</div>
                    <div>Product</div>
                  
                    <div>Qty</div>
                    <div>Unit Price</div>
                    <div>Net Price</div>
                </div>
                <!-- ITEM 1 -->
				@foreach($order->items as $item)
				@php
					$custom = json_decode($item->custom_attribute,true);

                 @endphp
                <div class="order-section">
                    <div class="order-row">
                        <div class="product-image">
                             @if($item->product->primary_image && $item->product->primary_image !== 'products/')
													<img loading="lazy"
														 src="{{ asset('storage/' . $item->product->primary_image) }}"
														 alt="{{ $item->product->name }}" loading="lazy">
												@elseif($item->product->secondary_image && $item->product->secondary_image !== 'products/')
													<img loading="lazy"
														 src="{{ asset('storage/' . $item->product->secondary_image) }}"
														 alt="{{ $item->product->name }}" loading="lazy">
												@else
													<img loading="lazy"
														 src="{{ asset('storage/products/PlaceholderImage01.png') }}"
														 alt="{{ $item->product->name }}" loading="lazy">
												@endif
                        </div>

                        <div>{{$item->product->category->name}}</div>
                        <div>{{$item->product->name}}</div>
                       
                        <div>{{ $item->quantity }}</div>
                        <div>£ {{ $item->price }}</div>
                        <div>£ {{ $item->quantity*$item->price}}</div>

                    </div>
                    <div class="spec-grid">
                        
						@foreach($custom as $key => $value)

    {{-- ✅ Selected Options (nested array) --}}
    @if($key === 'Selected Options' && is_array($value))

        @foreach($value as $optionName => $optionData)
            <div class="spec-item">
                <div class="label">{{ $optionName }} :</div>
                <div class="value">{{ $optionData['value'] ?? '' }}</div>
            </div>
        @endforeach

    {{-- ✅ Normal array --}}
    @elseif(is_array($value))

        <div class="spec-item">
            <div class="label">{{ ucfirst($key) }} :</div>
            <div class="value">{{ implode(', ', $value) }}</div>
        </div>

    {{-- ✅ Normal string --}}
    @else

        <div class="spec-item">
            <div class="label">{{ ucfirst($key) }} :</div>
            <div class="value">{{ $value }}</div>
        </div>

    @endif

@endforeach

                        </div>
                        </div>

                       
                   
				@endforeach
            </section>
                
            </div>
            
            
            <div class="order_deta_add_inf">
            <div class="row">
            <div class="col-xl-6 col-lg-6 col-md-6 col-sm-6">
            <div class="card-modern">
                <?php //echo "<pre>";print_r($order->customerAddress ); exit;?>
                     <h6 class="card-title">Delivery Address</h6>
                     <p>
                      {{$order->customerAddress->first_name.' '.$order->customerAddress->last_name}}<br>
                      {{$order->customerAddress->address}} {{$order->customerAddress->apartment}} {{$order->customerAddress->city}}
                      {{$order->customerAddress->state}}, {{$order->customerAddress->country}} - {{$order->customerAddress->zipcode}}</p>
                    <p>Phone: {{$order->customerAddress->phone}}</p>
                </div>
            </div>
            <div class="col-xl-6 col-lg-6 col-md-6 col-sm-6">
            <div class="card-modern">
                    <h6 class="card-title">Payment Summary</h6>
                    <ul class="summary-list">

    {{-- Items Total --}}
    <li>
        <span>Items Total</span>
        <span>£ {{ number_format($order->subtotal, 2) }}</span>
    </li>


    {{-- Offer Discount --}}
    @if(!empty($order->offer_id))

        @php
            $offerIds = json_decode($order->offer_id, true);
            $appliedOffers = \App\Models\Offer::whereIn('id', $offerIds)->get();
        @endphp

        @foreach($appliedOffers as $offer)

        <li>
            <span>
                Offer Applied: <strong>{{ $offer->title }}</strong>
            </span>

            <span class="text-danger">
                - £{{ number_format($order->offer_discount, 2) }}
            </span>
        </li>

        @endforeach

    @endif


    {{-- Coupon Discount --}}
    @if($order->coupon_code)

        <li>
            <span>
                Coupon Applied
                <small>({{ $order->coupon_code }})</small>
            </span>

            <span class="text-danger">
                - £{{ number_format($order->discount_amount - $order->offer_discount, 2) }}
            </span>
        </li>

    @endif


    {{-- Subtotal After Discount --}}
    <li>
        <span>Sub Total</span>

        <span>
            £ {{ number_format(($order->subtotal - $order->discount_amount), 2) }}
        </span>
    </li>


    {{-- Shipping --}}
    <li>
        <span>Delivery</span>

        <span>
            £ {{ number_format($order->shipping ?? 0, 2) }}
        </span>
    </li>


    {{-- VAT --}}
    <li>
        <span>Includes VAT ({{ $order->vat_percent }}%)</span>

        <span>
            £ {{ number_format($order->vat_amount, 2) }}
        </span>
    </li>


    {{-- Final Total --}}
    <li class="total">
        <span>Total incl. VAT</span>

        <span>
            £ {{ number_format($order->grand_total, 2) }}
        </span>
    </li>

</ul>
                </div>
            </div>
            </div>
            </div>
            <div class="order-footer">
            <div class="notes"><h5>Need to Make Changes or Don’t See What You’re Looking For?</h5>

<p>If you’d like to modify your order, request a custom option, arrange a return or cancellation, or need clarification on anything — we’re here to help.<br>
Please contact us at <a href="mailto:info@blindsmarket.co.uk">info@blindsmarket.co.uk</a> or call <a href="tel:020 3007 3007">020 3007 3007</a>, and our team will assist you promptly.</p>

                </div>
        </div>
            </div>
         </div>
      </section>
@endsection
