<?php $__env->startSection('content'); ?>

<section class="my_account_sec">
         <div class="container">
            <div class="my_account_list_tab_h">
             <ul class="nav nav-pills mb-3" role="tablist">

    <li class="nav-item">
        <a 
            class="nav-link <?php echo e(request()->routeIs('user.profile.edit') ? 'active' : ''); ?>"
            href="<?php echo e(route('user.profile.edit')); ?>"
        >
            <i class="bi bi-person-fill"></i>&nbsp;My Profile
        </a>
    </li>

    <li class="nav-item">
        <a 
            class="nav-link <?php echo e(request()->routeIs('user.orders*') ? 'active' : ''); ?>"
            href="<?php echo e(route('user.orders')); ?>"
        >
            <i class="bi bi-list-ul"></i>&nbsp;All Orders
        </a>
    </li>

    <li class="nav-item">
        <a 
            class="nav-link <?php echo e(request()->routeIs('user.password.form') ? 'active' : ''); ?>"
            href="<?php echo e(route('user.password.form')); ?>"
        >
            <i class="bi bi-lock-fill"></i>&nbsp;Change Password
        </a>
    </li>

</ul>

            </div>
            <div class="myaccount_my_orders">
                     <h3 class="my_accout_default_head">Your Orders</h3>
                     <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                           <thead>
                              <tr>
                                 <th>&nbsp;</th>
                                 <th>Order id</th>
                                 <th>Ordered on</th>
                                 <th>Items</th>
                                 <th>Status</th>
                                 <th>Amount</th>
                                 <th>&nbsp;</th>
                              </tr>
                           </thead>
                           <tbody>
						   <?php $i = 1; ?>
						    <?php $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
							<?php //echo "<pre>";print_r($order);exit;?>
                              <tr>
                                 <td><?php echo e($i); ?></td>
                                 <td class="prod_id">#<?php echo e($order->order_number); ?></td>
                                 <td class="prod_date"><?php echo e($order->created_at->format('d M Y')); ?></td>
                                 <td class="prod_quan"><?php echo e($order->items_count); ?></td>
                                 <td class="prod_stat"><span>Processing</span></td>
                                 <td class="prod_pric">£ <?php echo e($order->grand_total); ?></td>
                                 <td class="product_view_des"><a href="<?php echo e(route('user.orders.show', $order)); ?>"><i class="bi bi-eye"></i></a></td>
                              </tr>
							  <?php $i++;?>
							   <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                           
                           </tbody>
                        </table>
						<?php echo e($orders->links()); ?>


                     </div>
                  </div>
         </div>
      </section>
<style>.flex.justify-between.flex-1.sm\:hidden {    display: none;}</style>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/blindsmarketco/production/resources/views/user/orders/index.blade.php ENDPATH**/ ?>