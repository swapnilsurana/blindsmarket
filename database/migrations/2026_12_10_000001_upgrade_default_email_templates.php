<?php

use App\Models\EmailTemplate;
use Database\Seeders\EmailTemplateSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('email_templates')) {
            return;
        }

        foreach (EmailTemplateSeeder::definitions() as $definition) {
            $existing = EmailTemplate::where('key', $definition['key'])->first();

            if (!$existing) {
                EmailTemplate::create($definition);
                continue;
            }

            // Upgrade legacy minimal templates that lack order summary / tracking / cart item details.
            $body = (string) $existing->body;
            $isLegacyOrderTemplate = $definition['key'] !== 'cart_abandonment'
                && (!str_contains($body, '{{order_summary}}') || !str_contains($body, '{{track_url}}'));
            $isLegacyCartTemplate = $definition['key'] === 'cart_abandonment'
                && !str_contains($body, '{{cart_items_html}}');

            if ($isLegacyOrderTemplate || $isLegacyCartTemplate) {
                $existing->update([
                    'name' => $definition['name'],
                    'subject' => $definition['subject'],
                    'body' => $definition['body'],
                ]);
            }
        }
    }

    public function down(): void
    {
        // Non-destructive template upgrade.
    }
};
