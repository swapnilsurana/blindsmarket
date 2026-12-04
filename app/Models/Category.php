<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Category extends Model {
    protected $fillable = ['name','slug','parent_id','image', 
    'heading',
    'sub_heading',
    'short_description',
    'description','icon',
    'status','markup_type','markup_value','priority_enabled','priority_max_qty','priority_group_name'];
	 protected $casts = [
        'active' => 'boolean',
        'priority_enabled' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('active', 1);
    }

    public function parent() {
        return $this->belongsTo(Category::class, 'parent_id');
    }


	public function optionTypes()
{
    return $this->hasMany(OptionType::class);
}
public function children()
{
    return $this->hasMany(Category::class, 'parent_id')->with('children');
}

public function products()
{
    return $this->hasMany(Product::class, 'category_id');
}

public function totalProducts()
{
    $count = $this->products->count();

    foreach ($this->children as $child) {
        $count += $child->totalProducts();
    }

    return $count;
}
public function childrenRecursive()
{
    return $this->children()->with('childrenRecursive', 'products');
}
public function getAllChildrenIds()
{
    $ids = collect([$this->id]);

    foreach ($this->children as $child) {
        $ids = $ids->merge($child->getAllChildrenIds());
    }

    return $ids;
}
public static function formattedList()
{
    $items = self::orderBy('name')->get(['id', 'name', 'parent_id']);
    $visited = [];

    $build = function ($parentId = null, $depth = 0) use (&$build, $items, &$visited) {
        $output = [];

        foreach ($items->where('parent_id', $parentId) as $cat) {
            if (isset($visited[$cat->id])) {
                continue;
            }
            $visited[$cat->id] = true;
            $indent = str_repeat('— ', $depth);
            $output[$cat->id] = $indent . $cat->name;
            $output += $build($cat->id, $depth + 1);
        }

        return $output;
    };

    return $build();
}

public function priceTables()
{
    return $this->hasMany(\App\Models\PriceTable::class);
}

/**
 * Lightweight SQL summary of active price tables (own or inherited up to $maxDepth).
 */
public function getPriceTableSummary(int $maxDepth = 3): \Illuminate\Support\Collection
{
    $ownCount = \App\Models\PriceTable::where('category_id', $this->id)
        ->where('is_active', 1)
        ->count();

    if ($ownCount > 0) {
        return collect([[
            'category_id' => $this->id,
            'label' => $this->name,
            'total_rows' => $ownCount,
            'groups' => $this->summarizeCategoryPriceGroups($this->id),
        ]]);
    }

    return $this->collectChildPriceSummary($this->id, 1, $maxDepth, [$this->id => true]);
}

protected function summarizeCategoryPriceGroups(int $categoryId): \Illuminate\Support\Collection
{
    $grammar = \Illuminate\Support\Facades\DB::connection()->getQueryGrammar();
    $dropCol = $grammar->wrap('drop');
    $widthCol = $grammar->wrap('width');

    return \Illuminate\Support\Facades\DB::table('price_tables')
        ->selectRaw("COALESCE(price_group, '') as price_group, COALESCE(system_type, '') as system_type, COUNT(*) as row_count, MIN(price) as min_price, MAX(price) as max_price, MIN({$widthCol}) as min_width, MAX({$widthCol}) as max_width, MIN({$dropCol}) as min_drop, MAX({$dropCol}) as max_drop, SUM(CASE WHEN {$widthCol} IS NULL AND {$dropCol} IS NULL THEN 1 ELSE 0 END) as kit_rows")
        ->where('category_id', $categoryId)
        ->where('is_active', 1)
        ->groupBy('price_group', 'system_type')
        ->orderBy('price_group')
        ->orderBy('system_type')
        ->get();
}

protected function collectChildPriceSummary(int $parentId, int $level, int $maxDepth, array $visited): \Illuminate\Support\Collection
{
    if ($level > $maxDepth) {
        return collect();
    }

    $children = self::where('parent_id', $parentId)->get(['id', 'name', 'parent_id']);
    $results = collect();

    foreach ($children as $child) {
        if (isset($visited[$child->id])) {
            continue;
        }
        $visited[$child->id] = true;

        $count = \App\Models\PriceTable::where('category_id', $child->id)
            ->where('is_active', 1)
            ->count();

        if ($count > 0) {
            $results->push([
                'category_id' => $child->id,
                'label' => $child->name . ' (Level ' . $level . ' Inherited)',
                'total_rows' => $count,
                'groups' => $this->summarizeCategoryPriceGroups($child->id),
            ]);
        } else {
            $results = $results->merge(
                $this->collectChildPriceSummary($child->id, $level + 1, $maxDepth, $visited)
            );
        }
    }

    return $results;
}

public function getInheritedPriceTables(int $maxDepth = 3)
{
    if ($maxDepth < 1) {
        return collect();
    }

    $ownTables = $this->priceTables()
        ->where('is_active', 1)
        ->get();

    if ($ownTables->isNotEmpty()) {
        return collect([
            [
                'label'  => $this->name,
                'tables' => $ownTables->groupBy('price_group'),
            ],
        ]);
    }

    $visited = [$this->id => true];
    $childTables = $this->collectChildPriceTables($this, 1, $maxDepth, $visited);

    return $childTables instanceof \Illuminate\Support\Collection
        ? $childTables
        : collect();
}


/**
 * Recursive child price collector
 */
protected function collectChildPriceTables($category, int $level, int $maxDepth, array &$visited = [])
{
    if ($level > $maxDepth) {
        return collect();
    }

    return self::where('parent_id', $category->id)
        ->with(['priceTables' => function ($q) {
            $q->where('is_active', 1);
        }])
        ->get()
        ->flatMap(function ($child) use ($level, $maxDepth, &$visited) {
            if (isset($visited[$child->id])) {
                return [];
            }
            $visited[$child->id] = true;

            if ($child->priceTables->isNotEmpty()) {
                return [[
                    'label'  => $child->name . ' (Level ' . $level . ' Inherited)',
                    'tables' => $child->priceTables->groupBy('price_group'),
                ]];
            }

            return $this->collectChildPriceTables($child, $level + 1, $maxDepth, $visited);
        });
}
public function tags()
{
    return $this->belongsToMany(Tag::class);
}

}
