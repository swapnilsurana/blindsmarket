<h2>🎉 New Offer Available!</h2>

<p><strong>{{ $offer->title }}</strong></p>

<p>{{ $offer->description }}</p>

@if($offer->value)
<p><strong>Discount:</strong> {{ $offer->value }} {{ $offer->type }}</p>
@endif

@if($offer->ends_at)
<p><strong>Valid Till:</strong> {{ \Carbon\Carbon::parse($offer->ends_at)->format('d M Y') }}</p>
@endif

<a href="{{ url('/promotions/'.$offer->slug) }}"
   style="padding:10px 15px;background:#000;color:#fff;text-decoration:none;">
   View Offer
</a>

<p>Regards,<br>
{{ config('app.name') }} Team</p>

<p>Need assistance?<br/>
Contact our Customer Care team at {{ site_settings()?->contact_email ?: config('mail.from.address') }}@if(site_settings()?->contact_phone) or {{ site_settings()->contact_phone }}@endif for any order changes, questions, or support.</p>