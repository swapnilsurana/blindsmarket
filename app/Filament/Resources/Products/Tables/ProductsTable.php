<?php

namespace App\Filament\Resources\Products\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Table;
use App\Models\Product;
use App\Imports\ProductImport;
use Maatwebsite\Excel\Facades\Excel;
use Filament\Forms\Components\FileUpload;
use Filament\Actions\Action;
use Illuminate\Support\Facades\Storage;

use App\Filament\Resources\ProductResource\Pages;
use Filament\Forms;
use Filament\Tables;
use Filament\Resources\Resource;
use Filament\Notifications\Notification;
use Filament\Tables\Actions; // ✅ this is the correct one
use Filament\Tables\Columns\ToggleColumn;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
               /* ImageColumn::make('primaryImage.image_path')
                    ->label('Image')
                    ->circular()
                    ->size(50)
                    ->defaultImageUrl(url('/images/no-product-image.svg')),*/
                TextColumn::make('brand.name')
                    ->label('Brand')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category.name')
                    ->label('Category')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('slug')
                    ->searchable(),
                TextColumn::make('blind_type_code')
                    ->label('Type Code')
                    ->searchable(),
                TextColumn::make('fabric_code')
                    ->label('Fabric Code')
                    ->searchable(),
                TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable(),
					ToggleColumn::make('is_active')
                ->label('Active'),
               
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])   
			  ->headerActions([
           Action::make('importProducts')
    ->label('Import Products')
    ->icon('heroicon-o-arrow-up-tray')
    ->form([
        FileUpload::make('file')
            ->label('Select Excel File')
            ->directory('imports')
            ->disk('public')           // ✅ must be explicitly set
            ->visibility('public')
            ->preserveFilenames()
            ->acceptedFileTypes([
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'application/vnd.ms-excel',
            ])
            ->required(),
    ])
    ->action(function (array $data): void {
        if (empty($data['file'])) {
            Notification::make()->title('No file uploaded.')->danger()->send();
            return;
        }

        $absolutePath = Storage::disk('public')->path($data['file']);

        if (!file_exists($absolutePath)) {
            Notification::make()->title("File not found: {$absolutePath}")->danger()->send();
            return;
        }
		//dd($absolutePath, file_exists($absolutePath), filesize($absolutePath));
	

        Excel::import(new ProductImport, $absolutePath);

        Notification::make()->title('Products imported successfully!')->success()->send();
    }),
        ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
