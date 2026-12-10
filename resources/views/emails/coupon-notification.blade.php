<h2>Special Offer for You 🎉</h2>

<p><strong>{{ $coupon->title }}</strong></p>

<p>{{ $coupon->description }}</p>

@if($coupon->code ?? false)
<p><strong>Use Code:</strong> {{ $coupon->code }}</p>
@endif

<p>Valid till: {{ $coupon->ends_at }}</p>

<a href="{{ url('/') }}" 
   style="padding:10px 15px;background:#000;color:#fff;text-decoration:none;">
   Shop Now
</a>

<p>Regards,<br>
{{ config('app.name') }} Team</p>

<p>Need assistance?<br/>
Contact our Customer Care team at {{ site_settings()?->contact_email ?: config('mail.from.address') }}@if(site_settings()?->contact_phone) or {{ site_settings()->contact_phone }}@endif for any order changes, questions, or support.</p>