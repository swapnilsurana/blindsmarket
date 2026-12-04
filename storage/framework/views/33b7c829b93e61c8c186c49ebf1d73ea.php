<?php
    $attributes = [];
    if (!empty($record->custom_attribute)) {
        $attributes = is_array($record->custom_attribute)
            ? $record->custom_attribute
            : json_decode($record->custom_attribute, true);
    }
?>

<!--[if BLOCK]><![endif]--><?php if(!empty($attributes)): ?>
    <table class="w-full text-sm border border-gray-200 rounded-lg">
        <thead class="bg-gray-100">
            <tr>
                <th class="px-3 py-2 text-left border">Attribute</th>
                <th class="px-3 py-2 text-left border">Value</th>
            </tr>
        </thead>
      <?php if(!empty($attributes) && is_array($attributes)): ?>    <tbody>        <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $attributes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>                        <!--[if BLOCK]><![endif]--><?php if($key === 'Selected Options' && is_array($value)): ?>                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $value; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $optionName => $optionData): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>                    <tr>                        <td class="px-3 py-2 border font-medium">                            <?php echo e(is_array($optionName) ? json_encode($optionName) : $optionName); ?>                        </td>                        <td class="px-3 py-2 border">                            <?php echo e(is_array($optionData) ? ($optionData['value'] ?? '-') : ($optionData ?? '-')); ?>                        </td>                    </tr>                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->                        <?php elseif(is_array($value)): ?>                <tr>                    <td class="px-3 py-2 border font-medium">                        <?php echo e(is_array($key) ? json_encode($key) : ucfirst($key)); ?>                    </td>                    <td class="px-3 py-2 border">                        <?php echo e(implode(', ', collect($value)->flatten()->toArray())); ?>                    </td>                </tr>                        <?php else: ?>                <tr>                    <td class="px-3 py-2 border font-medium">                        <?php echo e(is_array($key) ? json_encode($key) : ucfirst($key)); ?>                    </td>                    <td class="px-3 py-2 border">                        <?php echo e($value ?? '-'); ?>                    </td>                </tr>            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->    </tbody><?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </table>
<?php else: ?>
    <span class="text-gray-400 italic">No custom attributes</span>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->
<?php /**PATH /home/blindsmarketco/production/resources/views/admin/orders/custom-attributes-table.blade.php ENDPATH**/ ?>