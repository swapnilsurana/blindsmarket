<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
</head>
<body style="font-family: Arial, sans-serif;">

<h2>Welcome to <?php echo e(config('app.name')); ?> 🎉</h2>

<p>Hi <?php echo e($user->name); ?>,</p>

<p>Thank you for signing up!</p>

<h4>Your Login Details:</h4>

<p>
<strong>Email:</strong> <?php echo e($user->email); ?> <br>
<strong>Password:</strong> <?php echo e($plainPassword); ?>

</p>

<p>
For security reasons, we recommend changing your password after logging in.
</p>

<p>
<a href="<?php echo e(url('/')); ?>" 
style="padding:10px 20px;background:#000;color:#fff;text-decoration:none;">
Login Now
</a>
</p>

<br>
<p>
As a special welcome gift, enjoy our exclusive offer:
</p>

<p style="background:#f5f5f5;padding:15px;border-radius:6px;">
    <strong>Offer:</strong> <?php echo e($offerName); ?> <br>
    <strong>Use Code:</strong> 
    <span style="font-size:18px;font-weight:bold;color:#000;">
        <?php echo e($offerCode); ?>

    </span>
</p>
<p>We’re excited to have you onboard!</p>

<p>Regards,<br>
<?php echo e(config('app.name')); ?> Team</p>

<p>Need assistance?<br/>
Contact our Customer Care team at <?php echo e(site_settings()->contact_email); ?> or <?php echo e(site_settings()->contact_phone); ?> for any order changes, questions, or support.</p>

</body>
</html>
<?php /**PATH /home/blindsmarketco/production/resources/views/emails/welcome_new_user.blade.php ENDPATH**/ ?>