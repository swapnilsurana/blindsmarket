<ul class="list-unstyled category-list {{ $level > 1 ? 'collapse' : '' }}" 
    @if($level > 1) id="cat-{{ $parentId }}" @endif>

@foreach ($categories as $category)

    @php
        // Unique collapse id
        $collapseId = 'cat-' . $category->id;

        // Total products including children
        $totalCount = $category->products->count();
        foreach ($category->children as $child) {
            $totalCount += $child->totalProducts();
        }
    @endphp

    <li class="{{ $level > 1 ? 'mt-2' : '' }}">

        <div class="d-flex justify-content-between align-items-center">

            <a href="{{ url('products?category_id=' . $category->slug) }}"
               class="type-btn {{ !empty($single_cat) && $single_cat->id === $category->id ? 'active' : '' }}">
                {{ $category->name }}
                <span>({{ $totalCount }})</span>
            </a>

            @if ($category->children->count())
                <span class="catg_ic"
                      data-bs-toggle="collapse"
                      data-bs-target="#{{ $collapseId }}">
                    <i class="icon icon-arrow-down"></i>
                </span>
            @endif

        </div>

        {{-- Children --}}
        @if ($category->children->count())
            @include('pages.product.category-tree', [
                'categories' => $category->children,
                'level' => $level + 1,
                'parentId' => $category->id
            ])
        @endif

    </li>

@endforeach
</ul>

 <style>
    .catg_ic {
    cursor: pointer;
    font-size: 22px;
    line-height: 1;
    transition: transform 0.3s ease;
}

.catg_ic i {
    transition: transform 0.3s ease;
}

/* Rotate arrow when open */
.collapse.show + .catg_ic i {
    transform: rotate(180deg);
}
 color: #000;
}
.rotate {
    transform: rotate(180deg);
}
/* jab collapse open ho */
.catg_ic.rotate {
    transform: rotate(180deg);
}
    </style>