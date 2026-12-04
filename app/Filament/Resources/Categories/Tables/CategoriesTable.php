<?php

namespace App\Filament\Resources\Categories\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Tables\Columns\BooleanColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use App\Models\Category;
use App\Http\Controllers\PriceTableUploadController;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\OptionImport;
use Filament\Tables\Columns\ToggleColumn;
use Illuminate\Database\Eloquent\Builder;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
		  ->recordUrl(null) // 🚫 disables full row click (v4)
            ->columns([
                ImageColumn::make('image'),
                TextColumn::make('name')->searchable(),
                TextColumn::make('slug')->searchable(),
				 ToggleColumn::make('status')
                ->label('Active')
                ->sortable(),
                TextColumn::make('parent.name')
					->label('Parent Category')
					->sortable( query: function (Builder $query, string $direction): Builder {
            return $query
                // parents first (NULL parent_id)
                ->orderByRaw('categories.parent_id IS NOT NULL')

                // group children under parent
                ->orderByRaw('COALESCE(categories.parent_id, categories.id)')

                // optional: consistent ordering
                ->orderBy('categories.name', $direction);
        })
					->searchable(false),
            ])
            ->headerActions([
                // ✅ 1. Import Options Action
                Action::make('import_options')
                    ->label('Import Options')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->form([
                        FileUpload::make('file')
                            ->label('Upload Excel (.xlsx or .csv)')
                            ->required()
                            ->directory('imports')
                            ->disk('public'),
                         Select::make('category_id')
							->label('Parent Category')
							->options(Category::formattedList())
							->searchable()
							->placeholder('Select Parent Category')
                            ->required(),
                    ])
                    ->action(function (array $data) {
                        $file = storage_path('app/public/' . $data['file']);
                        $category = Category::find($data['category_id']);

                        if (!$category || !file_exists($file)) {
                            Notification::make()
                                ->title('Category or file not found')
                                ->danger()
                                ->send();
                            return;
                        }

                        Excel::import(new OptionImport($category), $file);

                        Notification::make()
                            ->title('Options imported successfully!')
                            ->success()
                            ->send();
                    }),

                // ✅ 2. Upload Price Table Action
                Action::make('uploadPriceTable')
                    ->label('Upload Price Table')
                    ->icon('heroicon-o-cloud-arrow-up')
                    ->form([
                        TextInput::make('price_group')
                            ->label('Price Group (A, B, C, D)')
                            ->required(),
                        TextInput::make('system_type')
                            ->label('System Type')
                            ,

                         Select::make('category_id')
							->label('Parent Category')
							->options(Category::formattedList())
							->searchable()
							->placeholder('Select Parent Category')
                            ->required(),

                        FileUpload::make('file')
                            ->label('Upload Excel File')
                            ->required()
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'text/csv',
                            ]),
                    ])
                    ->action(function (array $data) {
                        (new PriceTableUploadController())->processUpload(
                            $data['category_id'],
                            $data['price_group'],
                            $data['file'], 
							$data['system_type'],
                        );

                       /*  Notification::make()
                            ->title('Price Table Uploaded Successfully')
                            ->success()
                            ->send(); */
                    }),
            ])
            ->filters([])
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
