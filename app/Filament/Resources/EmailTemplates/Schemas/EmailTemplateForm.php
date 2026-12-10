<?php

namespace App\Filament\Resources\EmailTemplates\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class EmailTemplateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('key')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                TextInput::make('subject')
                    ->required(),
                Textarea::make('body')
                    ->required()
                    ->helperText('Available placeholders: {{customer_name}}, {{order_number}}, {{order_id}}, {{order_date}}, {{order_total_formatted}}, {{payment_method}}, {{payment_reference}}, {{order_summary}}, {{order_items_html}}, {{delivery_address}}, {{track_url}}, {{order_url}}, {{support_email}}, {{company_name}}, {{company_address}} (and {{cart_link}}, {{cart_items_html}} for cart abandonment).')
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->required(),
            ]);
    }
}
