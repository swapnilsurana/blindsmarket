<?php
namespace App\Services;

use App\Models\EmailTemplate;
use App\Models\Setting;

class EmailTemplateService
{
    public static function render(string $key, array $data = [])
    {
        $template = EmailTemplate::where('key', $key)
            ->where('is_active', 1)
            ->first();

        if (!$template) {
            return null;
        }

        // Global variables (company + socials + support)
        $globals = [
            'company_name'    => Setting::get('company_name') ?: 'Blinds Market',
            'company_address' => Setting::get('company_address') ?: 'London, UK',
            'support_email'   => site_settings()?->contact_email ?: (string) config('mail.from.address', 'info@blindsmarket.co.uk'),
            'support_phone'   => site_settings()?->contact_phone ?: '',
            'facebook'        => Setting::get('facebook_url'),
            'instagram'       => Setting::get('instagram_url'),
        ];

        $data = array_merge($globals, $data);

        return [
            'subject' => self::parse($template->subject, $data),
            'body'    => self::parse($template->body, $data),
        ];
    }

    protected static function parse(string $content, array $data): string
    {
        foreach ($data as $key => $value) {
            $content = str_replace('{{'.$key.'}}', (string) ($value ?? ''), $content);
        }

        return $content;
    }
}
