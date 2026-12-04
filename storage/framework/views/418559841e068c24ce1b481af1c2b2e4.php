<?php $__env->startSection('title', $offer->title); ?>

<?php $__env->startSection('content'); ?>

<div class="offer-container">
    <div class="offer-card container">

        <!-- Offer Image -->		<?php if($offer->image): ?>
				<div class="offer-image">
					<img src="<?php echo e(asset('storage/' . $offer->image)); ?>" alt="<?php echo $offer->title; ?>" loading="lazy">
					<div class="offer-badge">LIMITED OFFER</div>
				</div>		<?php endif; ?>

        <h2 class="offer-title"><?php echo $offer->title; ?></h2>

        <div class="offer-desc">
            <?php echo $offer->description; ?>

        </div>

        <!-- Countdown -->
        <!--<div class="countdown">
            <div><span id="days">00</span><small>Days</small></div>
            <div><span id="hours">00</span><small>Hours</small></div>
            <div><span id="minutes">00</span><small>Min</small></div>
            <div><span id="seconds">00</span><small>Sec</small></div>
        </div>-->

        <div class="offer-price">
            <span>Flat Off</span>
            <strong>£ <?php echo $offer->value; ?></strong>
        </div>

        <div class="offer-info">
            <div>
                <span>Starts</span>
                <strong><?php echo $offer->starts_at; ?></strong>
            </div>
            <div>
                <span>Ends</span>
                <strong><?php echo $offer->ends_at; ?></strong>
            </div>
            <div>
                <span>Min Order</span>
                <strong>£ <?php echo $offer->min_order_value; ?></strong>
            </div>
        </div>

        <!--<button class="offer-btn">Claim Offer</button>-->
    </div>
</div>


<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/blindsmarketco/production/resources/views/offers/show.blade.php ENDPATH**/ ?>