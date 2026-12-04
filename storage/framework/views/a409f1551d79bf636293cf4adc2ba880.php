<?php
    /** @var \App\Models\Category $record */

    $priceSets = $record->getInheritedPriceTables(3);
?>

<!--[if BLOCK]><![endif]--><?php if($priceSets->isEmpty()): ?>
    <div class="text-gray-500">
        No pricing tables found for this category or its child categories (up to 3 levels).
    </div>
<?php else: ?>
    <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $priceSets; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $set): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

        <div class="mb-12">
            <h2 class="text-xl font-bold mb-4">
                <?php echo e($set['label']); ?>

            </h2>

            <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $set['tables']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group => $rows): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                <div class="mb-6">
                    <h3 class="text-lg font-semibold mb-2">
                        Price Band <?php echo e($group); ?>

                    </h3>

                    <?php
                        $widths = $rows->pluck('width')->unique()->sort()->values();
                        $drops  = $rows->pluck('drop')->unique()->sort()->values();

                        $matrix = [];
                        foreach ($rows as $row) {
                            $matrix[$row->drop][$row->width] = $row->price;
                        }
                    ?>

                    <div class="overflow-x-auto border rounded">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr>
                                    <th class="bg-gray-600 text-white px-3 py-2">mm</th>
                                    <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $widths; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $width): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <th class="bg-gray-600 text-white px-3 py-2">
                                            <?php echo e($width); ?>

                                        </th>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                                </tr>
                            </thead>

                            <tbody>
                                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $drops; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $drop): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <tr>
                                        <th class="bg-gray-600 text-white px-3 py-2">
                                            <?php echo e($drop); ?>

                                        </th>

                                        <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $widths; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $width): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <td class="border px-3 py-2 text-center">
                                                <?php echo e($matrix[$drop][$width] ?? '-'); ?>

                                            </td>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
        </div>

    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->
<?php /**PATH /home/blindsmarketco/production/resources/views/filament/categories/price-matrix.blade.php ENDPATH**/ ?>