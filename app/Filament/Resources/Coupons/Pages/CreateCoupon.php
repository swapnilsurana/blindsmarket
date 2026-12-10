<?php

namespace App\Filament\Resources\Coupons\Pages;

use App\Filament\Resources\Coupons\CouponResource;
use Filament\Resources\Pages\CreateRecord;
use App\Models\User;
use App\Mail\CouponNotificationMail;
use Illuminate\Support\Facades\Mail;

class CreateCoupon extends CreateRecord
{
    protected static string $resource = CouponResource::class;

    protected function afterCreate(): void
    {
        $this->sendEmails($this->record);
    }

    protected function sendEmails($coupon)
    {
        
		if (!$coupon->is_active || !$coupon->email_notification) {
			return;
		}


        User::where('is_admin', 0)
            ->whereNotNull('email')
            ->chunk(100, function ($users) use ($coupon) {
                foreach ($users as $user) {
                    Mail::to($user->email)
                        ->queue(new CouponNotificationMail($coupon));
                }
            });
    }
}