<?php

namespace App\Filament\Resources\Offers\Pages;

use App\Filament\Resources\Offers\OfferResource;
use Filament\Resources\Pages\CreateRecord;

use App\Models\User;
use App\Mail\NewOfferCreatedMail;
use Illuminate\Support\Facades\Mail;

class CreateOffer extends CreateRecord
{
    protected static string $resource = OfferResource::class;
	protected function afterCreate(): void
    {
        $offer = $this->record;

        // Only send if active
        if (!$offer->is_active) {
            return;
        }

        // Send to customers in chunks
        User::where('is_admin', '0')
            ->whereNotNull('email')
            ->chunk(100, function ($users) use ($offer) {
                foreach ($users as $user) {
                    Mail::to($user->email)
                        ->queue(new NewOfferCreatedMail($offer));
                }
            });
    }
}
