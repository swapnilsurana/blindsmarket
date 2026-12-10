<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
</head>
<body style="font-family: Arial, sans-serif;">

<h2>Welcome to {{ config('app.name') }} 🎉</h2>

<p>Hi {{ $user->name }},</p>

<p>Thank you for signing up!</p>

<h4>Your Login Details:</h4>

<p>
<strong>Email:</strong> {{ $user->email }} <br>
<strong>Password:</strong> {{ $plainPassword }}
</p>

<p>
For security reasons, we recommend changing your password after logging in.
</p>

<p>
<a href="{{ url('/') }}" 
style="padding:10px 20px;background:#000;color:#fff;text-decoration:none;">
Login Now
</a>
</p>

<br>
<p>
As a special welcome gift, enjoy our exclusive offer:
</p>

<p style="background:#f5f5f5;padding:15px;border-radius:6px;">
    <strong>Offer:</strong> {{ $offerName }} <br>
    <strong>Use Code:</strong> 
    <span style="font-size:18px;font-weight:bold;color:#000;">
        {{ $offerCode }}
    </span>
</p>
<p>We’re excited to have you onboard!</p>

<p>Regards,<br>
{{ config('app.name') }} Team</p>

<p>Need assistance?<br/>
Contact our Customer Care team at {{ site_settings()?->contact_email ?: config('mail.from.address') }}@if(site_settings()?->contact_phone) or {{ site_settings()->contact_phone }}@endif for any order changes, questions, or support.</p>

</body>
</html>
