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
    $items = self::orderBy('name')->get();

    $build = function ($parentId = null, $depth = 0) use (&$build, $items) {
        $output = [];

        foreach ($items->where('parent_id', $parentId) as $cat) {
            $indent = str_repeat('â€” ', $depth); // Indentation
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
public function getInheritedPriceTables(int $maxDepth = 3)
{
    // Safety: max depth must be >= 1
    if ($maxDepth < 1) {
        return collect();
    }

    // Case 1: Category has its own active price tables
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

    // Case 2: Traverse children (up to max depth)
    $childTables = $this->collectChildPriceTables($this, 1, $maxDepth);

    return $childTables instanceof \Illuminate\Support\Collection
        ? $childTables
        : collect(); // FINAL SAFETY NET
}


/**
 * Recursive child price collector
 */
protected function collectChildPriceTables($category, int $level, int $maxDepth)
{
    if ($level > $maxDepth) {
        return collect();
    }

    return $category->children()
        ->with(['priceTables' => function ($q) {
            $q->where('is_active', 1);
        }])
        ->get()
        ->flatMap(function ($child) use ($level, $maxDepth) {

            // If this child has prices â†’ return them
            if ($child->priceTables->isNotEmpty()) {
                return [[
                    'label'  => $child->name . ' (Level ' . $level . ' Inherited)',
                    'tables' => $child->priceTables->groupBy('price_group'),
                ]];
            }

            // Else â†’ go deeper
            return $this->collectChildPriceTables($child, $level + 1, $maxDepth);
        });
}
public function tags()
{
    return $this->belongsToMany(Tag::class);
}

}
