<?php

namespace App\Filament\Resources\Coupons;

use App\Filament\Resources\Coupons\Pages\CreateCoupon;
use App\Filament\Resources\Coupons\Pages\EditCoupon;
use App\Filament\Resources\Coupons\Pages\ListCoupons;
use App\Filament\Resources\Coupons\Schemas\CouponForm;
use App\Filament\Resources\Coupons\Tables\CouponsTable;
use App\Models\Coupon;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;
use Illuminate\Database\Eloquent\Model;

class CouponResource extends Resource
{
    protected static ?string $model = Coupon::class;

   protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-ticket';
protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?int $navigationSort = 8;

    public static function form(Schema $schema): Schema
    {
        return CouponForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CouponsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCoupons::route('/'),
            'create' => CreateCoupon::route('/create'),
            'edit' => EditCoupon::route('/{record}/edit'),
        ];
    }
	protected static bool $isGloballySearchable = true;
	public static function getGloballySearchableAttributes(): array
	{
		return [
			'code'
		 
		];
	}
	public static function getGlobalSearchResultTitle(Model $record): string
	{
		return $record->code;
	}
}
