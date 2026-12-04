<div class="row g-4">

    <?php if($products->count()): ?>
        <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="col-6 col-md-4 col-lg-3 product-card1">
                <a href="<?php echo e(route('product.detail', $product->slug)); ?>">
                    <div class="cushion-card p-3">

                        <div class="cushion-img-wrapper">
                            <?php if($product->primary_image && $product->primary_image !== 'products/'): ?>
                                <img loading="lazy"
                                     src="<?php echo e(asset('storage/' . $product->primary_image)); ?>"
                                     alt="<?php echo e($product->name); ?>" loading="lazy">
                            <?php elseif($product->secondary_image && $product->secondary_image !== 'products/'): ?>
                                <img loading="lazy"
                                     src="<?php echo e(asset('storage/' . $product->secondary_image)); ?>"
                                     alt="<?php echo e($product->name); ?>" loading="lazy">
                            <?php else: ?>
                                <img loading="lazy"
                                     src="<?php echo e(asset('storage/products/PlaceholderImage01.png')); ?>"
                                     alt="<?php echo e($product->name); ?>" loading="lazy">
                            <?php endif; ?>
                        </div>

                        <div>
                            <h5 class="fw_head">
                                <?php echo e(strlen($product->name) > 18 ? substr($product->name, 0, 18).'...' : $product->name); ?>

                            </h5>

                            <p class="mb-1">
                                from <span class="price-tag">£<?php echo e(number_format($product->start_from, 2)); ?></span> <small class="text-muted">incl. VAT</small>
                            </p>
                        </div>

                        <?php $tag = $product->tags->first(); ?>

                        <?php if($tag): ?>
                            <div class="product_badge">
                                <span><?php echo e($tag->name); ?></span>
                            </div>
                        <?php endif; ?>

                    </div>
                </a>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <?php endif; ?>
</div>



<?php if($products->isEmpty() && request()->page <= 1): ?>
    <div class="col-12 text-center py-5">
        <h5 class="mb-2">No products found</h5>
        <p class="text-muted">Please try a different category or check back later.</p>
    </div>
<?php endif; ?>
<?php /**PATH /Users/swapnilsurana/work/sam/blindsmarket/resources/views/pages/product/product-list.blade.php ENDPATH**/ ?>