<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Jobs\SendOrderXmlToDecora;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('resendXmlToDecora')
                ->label('Resend XML to Decora')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('warning')
                ->requiresConfirmation()
                ->action(function (): void {
                    $order = $this->record;
                    $fileName = $order->decora_xml_file ?: "EDI-EASY02-{$order->id}.xml";
                    $year = ($order->created_at ?? now())->format('Y');
                    $month = ($order->created_at ?? now())->format('m');
                    $localPath = "order_xml/{$year}/{$month}/{$fileName}";

                    if (! Storage::disk('public')->exists($localPath)) {
                        Notification::make()
                            ->title("XML file {$fileName} not found on disk")
                            ->danger()
                            ->send();

                        return;
                    }

                    $order->update([
                        'decora_status' => 'queued',
                        'decora_xml_file' => $fileName,
                        'decora_error' => null,
                    ]);

                    SendOrderXmlToDecora::dispatch($order->id, $localPath, $fileName);

                    Notification::make()
                        ->title("Queued {$fileName} for Decora SFTP upload")
                        ->success()
                        ->send();
                }),

            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
