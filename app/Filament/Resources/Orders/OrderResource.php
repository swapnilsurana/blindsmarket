<?php

namespace App\Filament\Resources\Orders;

use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Orders\Schemas\OrderForm;
use App\Filament\Resources\Orders\Schemas\OrderInfolist;
use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Jobs\SendOrderXmlToDecora;
use App\Models\Order;
use App\Services\DecoraEdiXmlBuilder;
use App\Services\DecoraOrderAcknowledgementService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Throwable;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    //protected static ?string $recordTitleAttribute = 'Orders';
protected static ?int $navigationSort = 50;

    public static function form(Schema $schema): Schema
    {
        return OrderForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return OrderInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrdersTable::configure($table);
    }

    public static function getRelations(): array
    {
           return [
        RelationManagers\OrderItemsRelationManager::class,
		];
    }
	protected static bool $isGloballySearchable = true;
	public static function getGloballySearchableAttributes(): array
	{
		return [
			'order_number',
			
		];
	}
	public static function getGlobalSearchResultTitle(Model $record): string
	{
		return $record->order_number;
	}
    public static function makeResendXmlAction(): Action
    {
        return Action::make('resendXmlToDecora')
            ->label('Resend XML to Decora')
            ->icon('heroicon-o-arrow-up-tray')
            ->color('warning')
            ->requiresConfirmation()
            ->action(function (Model $record): void {
                if (! $record instanceof Order) {
                    return;
                }

                try {
                    $result = app(DecoraEdiXmlBuilder::class)->regenerateAndWriteForOrder($record);
                } catch (Throwable $e) {
                    $record->update([
                        'decora_status' => 'failed',
                        'decora_error' => $e->getMessage(),
                    ]);

                    Notification::make()
                        ->title('Cannot regenerate Decora XML')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();

                    return;
                }

                $record->update([
                    'decora_status' => 'queued',
                    'decora_xml_file' => $result['fileName'],
                    'decora_error' => null,
                ]);

                SendOrderXmlToDecora::dispatch($record->id, $result['localPath'], $result['fileName']);

                Notification::make()
                    ->title("Regenerated & queued {$result['fileName']} for Decora SFTP upload")
                    ->success()
                    ->send();
            });
    }

    public static function makeFetchAcknowledgementsAction(): Action
    {
        return Action::make('fetchDecoraAcknowledgements')
            ->label('Fetch Acknowledgements')
            ->icon('heroicon-o-arrow-down-tray')
            ->color('info')
            ->action(function (): void {
                try {
                    $summary = app(DecoraOrderAcknowledgementService::class)->sync();
                } catch (Throwable $e) {
                    Notification::make()
                        ->title('Failed to fetch Decora acknowledgements')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();

                    return;
                }

                $body = "Checked {$summary['checked']} file(s): {$summary['downloaded']} downloaded, {$summary['matched']} matched, {$summary['skipped']} skipped.";
                if ($summary['errors'] !== []) {
                    $body .= ' Errors: ' . implode(' | ', $summary['errors']);
                }

                $notification = Notification::make()
                    ->title('Decora acknowledgements synced')
                    ->body($body);

                if ($summary['errors'] !== []) {
                    $notification->warning();
                } else {
                    $notification->success();
                }

                $notification->send();
            });
    }

    public static function formatDecoraAcknowledgementsHtml(?Order $record): HtmlString|string
    {
        if (! $record) {
            return 'N/A';
        }

        $acknowledgements = $record->decoraAcknowledgements()
            ->orderByDesc('downloaded_at')
            ->get();

        if ($acknowledgements->isEmpty()) {
            return 'Not received yet';
        }

        $items = [];
        foreach ($acknowledgements as $ack) {
            $orderNo = e($ack->decora_order_no ?: 'N/A');
            $required = $ack->required_date ? ' | Required: ' . e($ack->required_date->format('Y-m-d')) : '';
            $fileName = e($ack->remote_file_name);

            if ($ack->local_path && Storage::disk('public')->exists($ack->local_path)) {
                $url = e(asset("storage/{$ack->local_path}"));
                $link = "<a href='{$url}' target='_blank' class='text-primary-600 underline' style='color:blue; text-decoration:underline;'>{$fileName}</a>";
            } else {
                $link = $fileName;
            }

            $items[] = "<div><strong>Decora Order #{$orderNo}</strong>{$required} — {$link}</div>";
        }

        return new HtmlString(implode('', $items));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'create' => CreateOrder::route('/create'),
            'view' => ViewOrder::route('/{record}'),
            'edit' => EditOrder::route('/{record}/edit'),
        ];
    }
}
