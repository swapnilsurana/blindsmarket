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

        // Global variables (company + socials)
        $globals = [
            'company_name'    => Setting::get('company_name'),
            'company_address' => Setting::get('company_address'),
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
