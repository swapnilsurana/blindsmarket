<?php

namespace App\Filament\Resources\Pages\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\RichEditor;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;



class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, callable $set) =>
                    $set('slug', Str::slug($state))
                )
                    ->required(),
                TextInput::make('slug')
                    ->required()
					->unique(ignoreRecord: true),
				RichEditor::make('description')
					//->sanitizeHtml(false)
					 ->label('Page Content')
					->toolbarButtons(
					        ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link','h2', 'h3', 'alignStart', 'alignCenter', 'alignEnd', 'codeBlock', 'bulletList', 'orderedList', 'table', 'attachFiles','undo', 'redo','source-ai',
							])
					 ->disableToolbarButtons([
							'blockquote',
						])
					 
					->required()	
					->columnSpanFull(),
				
                Toggle::make('is_active')
                    ->required(),
            ]);
    }
}
