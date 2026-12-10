<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #111827; line-height: 1.6; max-width: 640px; margin: 0 auto; padding: 16px;">

<h2 style="margin-top: 0;">Welcome to {{ config('app.name', 'Blinds Market') }}</h2>

<p>Hi {{ $user->name }},</p>

<p>Thank you for creating your account with <strong>Blinds Market</strong>.</p>

<h4 style="margin-bottom: 6px;">Your Login Details</h4>

<p style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px;">
    <strong>Email:</strong> {{ $user->email }}<br>
    <strong>Password:</strong> {{ $plainPassword }}
</p>

<p>
    For security reasons, we recommend changing your password after logging in.
</p>

<p style="margin: 20px 0;">
    <a href="{{ route('user.orders') }}"
       style="display: inline-block; padding: 12px 20px; background: #111827; color: #ffffff; text-decoration: none; border-radius: 6px; font-weight: bold; margin-right: 10px;">
        View Your Orders
    </a>
    <a href="{{ route('track') }}"
       style="display: inline-block; padding: 12px 20px; background: #ffffff; color: #111827; text-decoration: none; border: 1px solid #111827; border-radius: 6px; font-weight: bold;">
        Track an Order
    </a>
</p>

@if(!empty($offerName))
<p>As a special welcome gift, enjoy our exclusive offer:</p>

<p style="background: #f5f5f5; padding: 15px; border-radius: 6px;">
    <strong>Offer:</strong> {{ $offerName }}<br>
    <strong>How to Use:</strong>
    <span style="font-weight: bold; color: #111827;">
        {{ $offerCode }}
    </span>
</p>
@endif

<p>Regards,<br>
<strong>Blinds Market Team</strong></p>

<p style="font-size: 13px; color: #4b5563;">
    Need assistance?<br>
    Contact our Customer Care team at {{ site_settings()?->contact_email ?: config('mail.from.address') }}@if(site_settings()?->contact_phone) or {{ site_settings()->contact_phone }}@endif for any order changes, questions, or support.
</p>

</body>
</html>
