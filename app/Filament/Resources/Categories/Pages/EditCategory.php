<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use App\Models\Tag;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
	protected function afterSave(): void
{
    $record = $this->record;

    $tags = $this->data['tags'] ?? [];
    $applyTo = $this->data['apply_tags_to'] ?? null;
    $selectedProducts = $this->data['selected_products'] ?? [];

    if (empty($tags)) {
        return;
    }

    /* ================= APPLY TO ALL ================= */

    if ($applyTo === 'all') {

        // Current category products
        $productIds = \App\Models\Product::where('category_id', $record->id)
            ->pluck('id')
            ->toArray();

        // Child category products
        $childCategoryIds = \App\Models\Category::where('parent_id', $record->id)
            ->pluck('id');

        $childProductIds = \App\Models\Product::whereIn('category_id', $childCategoryIds)
            ->pluck('id')
            ->toArray();

        $allProductIds = array_merge($productIds, $childProductIds);

        \App\Models\Product::whereIn('id', $allProductIds)
            ->each(function ($product) use ($tags) {
                $product->tags()->syncWithoutDetaching($tags);
            });
    }

    /* ================= APPLY TO SELECTED ================= */

    if ($applyTo === 'selected' && !empty($selectedProducts)) {

        \App\Models\Product::whereIn('id', $selectedProducts)
            ->each(function ($product) use ($tags) {
                $product->tags()->syncWithoutDetaching($tags);
            });
    }
}

}
