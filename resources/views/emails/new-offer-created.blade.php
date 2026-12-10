<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #111827; line-height: 1.6; max-width: 640px; margin: 0 auto; padding: 16px;">

<h2 style="margin-top: 0;">New Offer Available at Blinds Market</h2>

<p><strong>{{ $offer->title }}</strong></p>

@if(!empty($offer->description))
<p>{{ $offer->description }}</p>
@endif

<p style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px;">
    @if(!empty($offer->value))
        <strong>Discount:</strong> {{ $offer->value }}{{ ($offer->type ?? '') === 'percentage' ? '%' : '' }} ({{ $offer->type }})<br>
    @endif
    @if(!empty($offer->ends_at))
        <strong>Valid Till:</strong> {{ \Carbon\Carbon::parse($offer->ends_at)->format('d M Y') }}
    @endif
</p>

<p style="margin: 20px 0;">
    <a href="{{ url('/promotions/' . $offer->slug) }}"
       style="display: inline-block; padding: 12px 20px; background: #111827; color: #ffffff; text-decoration: none; border-radius: 6px; font-weight: bold;">
        View Offer
    </a>
</p>

<p>Regards,<br>
<strong>Blinds Market Team</strong></p>

<p style="font-size: 13px; color: #4b5563;">
    Need assistance?<br>
    Contact our Customer Care team at {{ site_settings()?->contact_email ?: config('mail.from.address') }}@if(site_settings()?->contact_phone) or {{ site_settings()->contact_phone }}@endif for any order changes, questions, or support.
</p>

</body>
</html>
