@extends('layouts.app')

@section('content')
<nav class="dsdsd" aria-label="breadcrumb">
    <div class="container">
        <ol class="breadcrumb custom-breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            
            <li class="breadcrumb-item active" aria-current="page"><span>Thank you</span></li>
        </ol>
    </div>
</nav>

 <!-- Page Title -->
        <div class="flat-spacing ">
            <div class="container">
                <div class="title-success-order text-center">
                    <img class="icon" src="https://themesflat.co/html/vineta/images/section/success.svg" alt="" loading="lazy">
                    <div class="box-title">
                        <h3 class="title">Your Order Has Been Placed Successfully!</h3>                        <div class="notes">You can view full order details anytime in your <a href="{{ url('/account/orders') }}">Orders Dashboard</a>.</p>If you need to request a modification, cancellation, or have any questions, please contact our customer care team at <a href="mailto:{{ site_settings()->contact_email }}">{{ site_settings()->contact_email }}</a> or <a href="tel:{{ site_settings()->contact_phone }}">{{ site_settings()->contact_phone }}</a> quoting your order number.</p>                </div>
                    </div>
                </div>
            </div>
        </div>


@endsection