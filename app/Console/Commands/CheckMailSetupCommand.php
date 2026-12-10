<?php

namespace App\Console\Commands;

use App\Mail\CouponNotificationMail;
use App\Mail\DynamicEmail;
use App\Mail\NewOfferCreatedMail;
use App\Mail\WelcomeNewUserMail;
use App\Models\EmailTemplate;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Throwable;

class CheckMailSetupCommand extends Command
{
    protected $signature = 'mail:check
        {--to= : Send a live test email to this address}
        {--skip-network : Skip live TCP socket check to the SMTP server}';

    protected $description = 'Diagnose mail configuration, database templates, queue status, mailable rendering, and SMTP connectivity.';

    private const REQUIRED_TEMPLATES = [
        'order_confirmation',
        'payment_confirmation',
        'cart_abandonment',
        'checkout_reminder',
        'fraud_verification',
        'order_cancellation',
    ];

    public function handle(): int
    {
        $hasErrors = false;

        $this->info('=== Mail Configuration Check ===');
        $mailer = (string) config('mail.default');
        $fromAddress = config('mail.from.address');
        $fromName = config('mail.from.name');
        $queueConnection = (string) config('queue.default');

        $this->line("Environment:      " . app()->environment());
        $this->line("Config cached:    " . (app()->configurationIsCached() ? 'yes (run php artisan config:clear && php artisan config:cache after .env edits)' : 'no'));
        $this->line("Default mailer:   {$mailer}");
        $this->line("From address:     " . ($fromAddress ?: '(missing)') . " (" . ($fromName ?: 'no name') . ")");
        $this->line("Queue connection: {$queueConnection}");

        if (app()->isProduction() && in_array($mailer, ['log', 'array'], true)) {
            $this->error("MAIL_MAILER is '{$mailer}' in production — no real emails will be delivered.");
            $hasErrors = true;
        }

        if (empty($fromAddress) || $fromAddress === 'hello@example.com') {
            $this->warn('MAIL_FROM_ADDRESS is missing or still set to hello@example.com.');
        }

        if ($mailer === 'resend') {
            $resendKey = (string) config('services.resend.key');
            $sdkInstalled = class_exists(\Resend::class);

            $this->line('Resend SDK:       ' . ($sdkInstalled ? 'installed' : 'MISSING (run: composer require resend/resend-php)'));
            $this->line('Resend API key:   ' . ($resendKey !== '' ? '[set]' : '[MISSING — set RESEND_KEY=re_... in .env]'));

            if (!$sdkInstalled) {
                $this->error('The resend/resend-php package is not installed.');
                $hasErrors = true;
            }

            if ($resendKey === '') {
                $this->error('RESEND_KEY (or RESEND_API_KEY) is not configured.');
                $hasErrors = true;
            } else {
                try {
                    Mail::mailer('resend')->getSymfonyTransport();
                    $this->line('Resend transport: OK');
                } catch (Throwable $e) {
                    $this->error('Resend transport initialization failed: ' . $e->getMessage());
                    $hasErrors = true;
                }
            }

            if (!empty($fromAddress) && !str_ends_with(strtolower($fromAddress), '@resend.dev')) {
                $domain = substr(strrchr($fromAddress, '@') ?: '', 1);
                $this->line("Domain reminder:  Ensure '{$domain}' is verified in Resend (SPF + DKIM DNS records) so sending from {$fromAddress} succeeds.");
            }

            if (!$this->option('skip-network')) {
                $this->newLine();
                $this->info('=== Resend API Connectivity (api.resend.com:443) ===');
                $errno = 0;
                $errstr = '';
                $socket = @fsockopen('api.resend.com', 443, $errno, $errstr, 5);
                if ($socket) {
                    fclose($socket);
                    $this->info('Connected to api.resend.com:443');
                } else {
                    $this->error("Could not connect to api.resend.com:443 — [{$errno}] {$errstr}");
                    $hasErrors = true;
                }
            }
        } elseif ($mailer === 'smtp') {
            $host = (string) config('mail.mailers.smtp.host');
            $port = (int) config('mail.mailers.smtp.port');
            $scheme = config('mail.mailers.smtp.scheme');
            $username = (string) config('mail.mailers.smtp.username');
            $password = (string) config('mail.mailers.smtp.password');
            $timeout = config('mail.mailers.smtp.timeout');

            $this->line("SMTP host:port:   {$host}:{$port} (scheme: " . ($scheme ?: 'auto') . ", timeout: " . ($timeout ?? 'none') . "s)");
            $this->line("SMTP username:    " . ($username !== '' ? $username : '(empty)'));
            $this->line("SMTP password:    " . ($password !== '' ? '[set]' : '[MISSING]'));

            if ($host === '' || $port <= 0) {
                $this->error('SMTP host or port is missing.');
                $hasErrors = true;
            }

            if ($username === '' || $password === '') {
                $this->warn('SMTP username or password is empty.');
            }

            if (str_contains(strtolower($host), 'office365.com')) {
                $this->warn('Microsoft 365 SMTP (smtp.office365.com) often blocks Basic Auth (SMTP AUTH) or fails from VPS IPs. Consider an API transactional provider (Resend, Postmark, Amazon SES, or Mailgun) in production.');
            }

            if (!$this->option('skip-network') && $host !== '' && $port > 0) {
                $this->newLine();
                $this->info("=== SMTP TCP Connectivity ({$host}:{$port}) ===");
                $errno = 0;
                $errstr = '';
                $socket = @fsockopen($host, $port, $errno, $errstr, 5);
                if ($socket) {
                    $banner = fgets($socket, 512);
                    fclose($socket);
                    $this->info("Connected to {$host}:{$port}" . ($banner ? ' — ' . trim($banner) : ''));
                } else {
                    $this->error("Could not connect to {$host}:{$port} — [{$errno}] {$errstr}");
                    $hasErrors = true;
                }
            }
        }

        $this->newLine();
        $this->info('=== Database Email Templates & Site Settings ===');
        $dbConnected = false;
        try {
            DB::connection()->getPdo();
            $dbConnected = true;

            if (!Schema::hasTable('email_templates')) {
                $this->error('Table email_templates does not exist. Run php artisan migrate.');
                $hasErrors = true;
            } else {
                $templates = EmailTemplate::whereIn('key', self::REQUIRED_TEMPLATES)->get()->keyBy('key');
                foreach (self::REQUIRED_TEMPLATES as $key) {
                    $tpl = $templates->get($key);
                    if (!$tpl) {
                        $this->error("Missing template: {$key} (run: php artisan db:seed --class=EmailTemplateSeeder)");
                        $hasErrors = true;
                    } elseif (!$tpl->is_active) {
                        $this->warn("Inactive template: {$key}");
                    } else {
                        $this->line("OK template:      {$key}");
                    }
                }
            }

            if (Schema::hasTable('site_settings')) {
                $siteSettings = SiteSetting::first();
                if (!$siteSettings) {
                    $this->warn('site_settings table has no row; transactional views will fall back to MAIL_FROM_ADDRESS.');
                } else {
                    $this->line('Site contact:     ' . ($siteSettings->contact_email ?: '(empty)') . ' / ' . ($siteSettings->contact_phone ?: '(empty)'));
                }
            }

            if (Schema::hasTable('jobs')) {
                $this->line('Pending jobs:     ' . DB::table('jobs')->count());
            }
            if (Schema::hasTable('failed_jobs')) {
                $failedCount = DB::table('failed_jobs')->count();
                $this->line('Failed jobs:      ' . $failedCount);
                if ($failedCount > 0) {
                    $this->warn('There are failed jobs in failed_jobs. Inspect with: php artisan queue:failed');
                }
            }
        } catch (Throwable $e) {
            $this->error('Database check failed: ' . $e->getMessage());
            $hasErrors = true;
        }

        $this->newLine();
        $this->info('=== Mailable Render Smoke Test ===');
        try {
            $dynamic = new DynamicEmail('Smoke Test Subject', '<p>Smoke Test Body</p>');
            $renderedHtml = $dynamic->render();
            if ($dynamic->envelope()->subject !== 'Smoke Test Subject') {
                throw new \RuntimeException('DynamicEmail subject did not match expected subject.');
            }
            if (trim($renderedHtml) !== '<p>Smoke Test Body</p>') {
                throw new \RuntimeException('DynamicEmail rendered unexpected HTML.');
            }
            $this->line('OK DynamicEmail');

            if ($dbConnected) {
                $dummyUser = new User(['name' => 'Test User', 'email' => 'test@example.com']);
                (new WelcomeNewUserMail($dummyUser, 'secret123', 'Welcome Offer', 'NONE'))->render();
                $this->line('OK WelcomeNewUserMail');

                $dummyOffer = (object) [
                    'title' => 'Test Offer',
                    'description' => 'Desc',
                    'value' => 10,
                    'type' => 'percentage',
                    'ends_at' => now()->addDay(),
                    'slug' => 'test-offer',
                ];
                (new NewOfferCreatedMail($dummyOffer))->render();
                $this->line('OK NewOfferCreatedMail');

                $dummyCoupon = (object) [
                    'title' => 'Test Coupon',
                    'description' => 'Desc',
                    'code' => 'TEST10',
                    'ends_at' => now()->addDay()->toDateString(),
                ];
                (new CouponNotificationMail($dummyCoupon))->render();
                $this->line('OK CouponNotificationMail');
            } else {
                $this->warn('Skipped WelcomeNewUserMail / NewOfferCreatedMail / CouponNotificationMail render checks because database is unreachable.');
            }
        } catch (Throwable $e) {
            $this->error('Mailable render check failed: ' . $e->getMessage());
            $hasErrors = true;
        }

        $to = $this->option('to');
        if (!empty($to)) {
            $this->newLine();
            $this->info("=== Sending Live Test Email to {$to} ===");
            try {
                Mail::to($to)->send(new DynamicEmail(
                    'Blinds Market Mail Test (' . now()->toDateTimeString() . ')',
                    '<p>This is a live test email from <strong>Blinds Market</strong> via <code>' . e($mailer) . '</code>.</p>'
                ));
                $this->info("Test email handed off successfully to mailer '{$mailer}'. Check {$to} (and spam/junk).");
            } catch (Throwable $e) {
                $this->error('Live test email FAILED: ' . $e->getMessage());
                $hasErrors = true;
            }
        }

        return $hasErrors ? self::FAILURE : self::SUCCESS;
    }
}
