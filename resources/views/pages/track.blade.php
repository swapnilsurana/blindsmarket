@extends('layouts.app')

@section('content')


<nav class="dsdsd" aria-label="breadcrumb">
    <div class="container">
        <ol class="breadcrumb custom-breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            
            <li class="breadcrumb-item active" aria-current="page"><span>Track Your Order</span></li>
        </ol>
    </div>
</nav>


  <section class="delivery-section">
    <div class="container">
      <div class="row align-items-center g-5">
        
        <!-- Left Text -->
        <div class="col-lg-6">
          <h2 class="delivery-title">Delivery Tracking</h2>
          <p class="delivery-text">
            Enter your order number and email address below to check your order status, or
            <a href="{{ auth()->check() ? route('user.orders') : '#login' }}" @guest data-bs-toggle="offcanvas" data-bs-target="#login" @endguest>view your orders dashboard</a>.
          </p>
        </div>

        <!-- Right Image -->
        <div class="col-lg-6 delivery-img text-center">
          <img src="{{ asset('storage/') }}/homepage/01KF2J4SEJWB5R6APEGFJFN880.jpg" alt="Delivery Tracking" loading="lazy">
        </div>

      </div>
    </div>
  </section>



  <!-- Track Order Section -->
  <section class="track-order-section d-flex align-items-center py-5">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-md-8 col-lg-7">
          <div class="track-order-box bg-white p-5 shadow rounded">

            <h2 class="track-order-title mb-4 text-center">Track Your Order</h2>

            @if(!empty($trackError))
              <div class="alert alert-danger mb-4">{{ $trackError }}</div>
            @endif

            <form method="POST" action="{{ route('track') }}">
              @csrf
              <!-- Order Number -->
              <div class="mb-3">
                <label for="orderNumber" class="form-label track-order-label">Order Number</label>
                <p class="track-order-subtext">
                  You can find the order number (e.g. ORD-120) in your order confirmation email or
                  @auth
                    <a href="{{ route('user.orders') }}" class="track-order-link">view your orders</a>.
                  @else
                    <a href="#login" data-bs-toggle="offcanvas" data-bs-target="#login" class="track-order-link">sign in to your account</a>.
                  @endauth
                </p>
                <input type="text" class="form-control track-order-input" id="orderNumber" name="order_number" value="{{ old('order_number', $prefillOrderNumber ?? '') }}" placeholder="e.g. ORD-120" required />
              </div>

              <!-- Email -->
              <div class="mb-4">
                <label for="email" class="form-label track-order-label">Email Address</label>
                <input type="email" class="form-control track-order-input" id="email" name="email" value="{{ old('email', $prefillEmail ?? '') }}" placeholder="Enter your email address" required />
              </div>

              <!-- Button -->
              <button type="submit" class="btn track-order-btn">Track Your Order</button>
            </form>

            @if(!empty($trackedOrder))
              <hr class="my-4">
              <div class="tracked-order-summary">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                  <div>
                    <h4 class="mb-1">Order {{ $trackedOrder->order_number }}</h4>
                    <small class="text-muted">Placed on {{ $trackedOrder->created_at?->format('d M Y, H:i') }}</small>
                  </div>
                  <span class="badge bg-dark px-3 py-2">{{ $humanStatus ?? 'Processing' }}</span>
                </div>

                <div class="mb-3">
                  <strong>Payment Status:</strong> {{ ucfirst($trackedOrder->payment_status ?? 'paid') }} &bull;
                  <strong>Total:</strong> £{{ number_format((float) $trackedOrder->grand_total, 2) }}
                  @if($trackedOrder->priority_service && $trackedOrder->priority_dispatch_date)
                    <br><strong>Priority Dispatch Estimate:</strong> {{ $trackedOrder->priority_dispatch_date->format('d M Y') }}
                  @endif
                </div>

                <h6 class="mt-3">Ordered Items</h6>
                <ul class="list-group mb-3">
                  @foreach($trackedOrder->items as $item)
                    <li class="list-group-item d-flex justify-content-between align-items-start">
                      <div>
                        <strong>{{ $item->product?->name ?? 'Custom Blind' }}</strong>
                        <span class="text-muted">&times; {{ $item->quantity }}</span>
                        @php $attrs = json_decode((string) $item->custom_attribute, true); @endphp
                        @if(is_array($attrs))
                          <div class="small text-muted mt-1">
                            @if(isset($attrs['Width'], $attrs['Height']))
                              Size: {{ $attrs['Width'] }} &times; {{ $attrs['Height'] }} {{ $attrs['Unit'] ?? '' }}
                            @endif
                            @if(!empty($attrs['Installation Method']))
                              &bull; Fitting: {{ $attrs['Installation Method'] }}
                            @endif
                          </div>
                        @endif
                      </div>
                      <span>£{{ number_format((float) $item->price * (int) $item->quantity, 2) }}</span>
                    </li>
                  @endforeach
                </ul>

                @if($trackedOrder->customerAddress)
                  <div class="small text-muted">
                    <strong>Delivery To:</strong>
                    {{ $trackedOrder->customerAddress->first_name }} {{ $trackedOrder->customerAddress->last_name }},
                    {{ $trackedOrder->customerAddress->address }},
                    {{ $trackedOrder->customerAddress->city }} {{ $trackedOrder->customerAddress->zipcode }}
                  </div>
                @endif

                @auth
                  @if($trackedOrder->user_id === auth()->id())
                    <div class="mt-3">
                      <a href="{{ route('user.orders.show', $trackedOrder) }}" class="btn btn-outline-dark btn-sm">Open Full Order Details</a>
                    </div>
                  @endif
                @endauth
              </div>
            @endif

          </div>
        </div>
      </div>
    </div>
  </section>
  
@endsection
