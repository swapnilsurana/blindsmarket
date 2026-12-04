<ul class="list-unstyled category-list <?php echo e($level > 1 ? 'collapse' : ''); ?>" 
    <?php if($level > 1): ?> id="cat-<?php echo e($parentId); ?>" <?php endif; ?>>

<?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

    <?php
        // Unique collapse id
        $collapseId = 'cat-' . $category->id;

        // Total products including children
        $totalCount = $category->products->count();
        foreach ($category->children as $child) {
            $totalCount += $child->totalProducts();
        }
    ?>

    <li class="<?php echo e($level > 1 ? 'mt-2' : ''); ?>">

        <div class="d-flex justify-content-between align-items-center">

            <a href="<?php echo e(url('products?category_id=' . $category->slug)); ?>"
               class="type-btn <?php echo e(!empty($single_cat) && $single_cat->id === $category->id ? 'active' : ''); ?>">
                <?php echo e($category->name); ?>

                <span>(<?php echo e($totalCount); ?>)</span>
            </a>

            <?php if($category->children->count()): ?>
                <span class="catg_ic"
                      data-bs-toggle="collapse"
                      data-bs-target="#<?php echo e($collapseId); ?>">
                    <i class="icon icon-arrow-down"></i>
                </span>
            <?php endif; ?>

        </div>

        
        <?php if($category->children->count()): ?>
            <?php echo $__env->make('pages.product.category-tree', [
                'categories' => $category->children,
                'level' => $level + 1,
                'parentId' => $category->id
            ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endif; ?>

    </li>

<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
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
    </style><?php /**PATH /home/blindsmarketco/production/resources/views/pages/product/category-tree.blade.php ENDPATH**/ ?>