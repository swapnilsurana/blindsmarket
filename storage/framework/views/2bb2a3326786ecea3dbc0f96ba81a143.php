<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('components.slider', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

   
<section class="ss home_tailored_box_sec">
    <div class="container">
        <div class="feature-strip">
             <?php if(isset($homeSections['features']) && $homeSections['features']->isNotEmpty()): ?>
    <?php
        // ✅ Take ONLY the first feature section (lowest sort_order)
        $featureSection = $homeSections['features']->first();

        // ✅ Take only first 3 icons from that section
        $featureItems = collect($featureSection->content['items'] ?? [])
                            ->take(3);
    ?>

    <div class="row">
        <?php $__currentLoopData = $featureItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="col-lg-4 col-sm-4 col-12">
                <div class="feature-item active">
                    <div class="icon_feat">
                    <i class="fa-solid fa-<?php echo e($item['icon']); ?> feature-icon"></i>
                    </div>
                    
                    <div class="featur_text">
                    <div class="feature-title">
                        <?php echo e($item['title']); ?>

                    </div>

                    <div class="feature-text">
                        <?php echo nl2br(e($item['subtitle'] ?? '')); ?>

                    </div>
                    </div>

                </div>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
<?php endif; ?>

        </div>
    </div>

</section>

<?php if(isset($homeSections['content'])): ?>
	    <?php
        $section = $homeSections['content']->first();
    ?>


    <section class="ptt-67 pbb-67 the_perfect_shade_sec">
    <div class="container custom-section">
        <div class="row align-items-center g-4">
            <!-- Left Content -->
            <div class="col-lg-6">
             <div class="the_perfect_shad_left_text">
                <h2 class="custom-title"><?php echo e($section->content['heading']); ?></h2>
                
                <div class="custom-paragraph text-justify">
                   <?php echo $section->content['text']; ?>


                </div>
			<a href="<?php echo e($section->content['url']); ?>" class="btn_default">
                <?php echo e($section->content['cta_button_text']); ?>

            </a>

            </div>
            </div>

            <!-- Right Image -->
            <div class="col-lg-6 text-center">
			       <img src="<?php echo e(asset('storage/'.$section->content['image'])); ?>" alt="BlindsMarket Image" class="custom-img" loading="lazy">

            </div>
        </div>
    </div>

</section>
<?php endif; ?>




<section class="pt-67 pb-67 pbc sho_by_room_sec">
    <div class="container">
        <div class="wow fadeInUp">
            <h4 class="custom-title main_heading_default text-center">Shop By Room</h4>
        </div>
        <div class="hover-sw-nav  wow fadeInUp">
            <div dir="ltr" class="swiper tf-swiper wrap-sw-over" data-swiper='{
                        "slidesPerView": 1, 
                        "spaceBetween": 12,
                        "speed": 800,
                        "observer": true,
                        "observeParents": true,
                        "slidesPerGroup": 1,
                        "navigation": {
                            "clickable": true,
                            "nextEl": ".nav-next-seller",
                            "prevEl": ".nav-prev-seller"
                        },
                        "pagination": { "el": ".sw-pagination-seller", "clickable": true },
                        "breakpoints": {
                            "482": { "slidesPerView": 2, "spaceBetween": 12, "slidesPerGroup": 2 },
                            "1200": { "slidesPerView": 4, "spaceBetween": 24, "slidesPerGroup": 4 }
                        }
                    }'>

                <div class="swiper-wrapper">
				<?php 
					foreach($room_types as $b){ ?>
                    <div class="swiper-slide">
                        <div class="card-product card-product-size">
                            <div class="card promo-card">
                                <!-- Image Section -->
                                <div class="promo-img">
                                    <img src="<?php echo e(asset('storage/' . $b->image )); ?>"  alt="<?php echo $b->name ; ?> Blinds" loading="lazy">
                                </div>
                                <!-- Content Section -->
                                <div class="card-body text-center promo-body">
                                    <h5 class="card-title"><?php echo $b->name ; ?> Blinds</h5>
                                    <p class="card-text"><?php
															echo strlen($b->description) > 160
																? substr($b->description, 0, 160) . '...'
																: $b->description;
															?></p>
									<a href="<?php echo e(url('/products?type=' . $b->name)); ?>" class="btn_default">Shop Now</a>                                
									</div>
                            </div>
                        </div>
                    </div>
					<?php } ?>

                    
                </div>

                <!--<div class="d-flex d-xl-none sw-dot-default sw-pagination-seller justify-content-center"></div>-->
            </div>
            <div class="d-xl-flex swiper-button-next nav-swiper nav-next-seller"></div>
            <div class="d-xl-flex swiper-button-prev nav-swiper nav-prev-seller"></div>
        </div>
    </div>
</section>









<?php if(isset($homeSections['cta'])): ?>

	    <?php
        $section = $homeSections['cta']->first();
    ?>
<section class="pt-67 pb-67">
    <div class="container">
        <div class="promo-banner">
        <div class="promo-text">
            <div class="promo-text"><?php echo $section->content['description'] ?? ''; ?></div>
        </div>
            
         <div class="promo-logo"><a href="<?php echo e($section->content['button_link']); ?>" class="promo-link"><?php echo e($section->content['button_text']); ?> →</a></div>
            
        </div>
        
        
        
    </div>

</section>
<?php endif; ?>

<section class="pt-67 bb pb-67 happy_customers_sec">
    <div class="container">
        <div class="wow fadeInUp">
            <h4 class="custom-title main_heading_default text-center">
                Happy Customers
            </h4>
        </div>
      <div class="hover-sw-nav  wow fadeInUp">
        <div dir="ltr"
             class="swiper tf-swiper"
             data-swiper='{
            "slidesPerView": 1,
            "spaceBetween": 12,
            "speed": 800,
            "observer": true,
            "observeParents": true,
            "slidesPerGroup": 1,
            "navigation": {
                "nextEl": ".nav-next-testimonial",
                "prevEl": ".nav-prev-testimonial"
            },
            "pagination": {
                "el": ".sw-pagination-tes",
                "clickable": true
            },
            "breakpoints": {
                "768": {
                    "slidesPerView": 2,
                    "spaceBetween": 24,
                    "slidesPerGroup": 2
                },
                "1200": {
                    "slidesPerView": 3,
                    "spaceBetween": 24,
                    "slidesPerGroup": 3
                }
            }
        }'>

            <div class="swiper-wrapper">

                <?php foreach($testimonial as $t){ ?>
                <div class="swiper-slide">
                    <div class="review-card">

                        <div class="review-top">
                            <div class="review-stars">
                                <?php $rating = $t->rating ?? 0; ?>
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                    <?php if($i <= $rating): ?>
                                        <i class="fa-solid fa-star text-warning"></i>
                                    <?php else: ?>
                                        <i class="fa-regular fa-star text-muted"></i>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                            <div class="review-verified"><i class="bi bi-check-lg"></i>&nbsp;Verified</div>
                        </div>

                        <div class="review-title">
                            <?php echo e($t->designation); ?>

                        </div>

                        <div class="review-text">
                            <?php echo e($t->message); ?>

                        </div>

                        <div class="review-footer">
                            <span class="review-customer">
                                <?php echo e($t->name); ?>,
                            </span>

                            <?php if($t->updated_at->diffInDays(now()) < 7): ?>
                                <?php echo e($t->updated_at->diffForHumans()); ?>

                            <?php else: ?>
                                <?php echo e($t->updated_at->format('d M Y')); ?>

                            <?php endif; ?>
                        </div>

                    </div>
                </div>
                <?php } ?>

            </div>

            <!-- Pagination -->
           <!-- <div class="sw-dot-default sw-pagination-tes justify-content-center"></div>-->

        </div>
        <div class="d-xl-flex swiper-button-next nav-swiper nav-next-testimonial"></div>
<div class="d-xl-flex swiper-button-prev nav-swiper nav-prev-testimonial"></div>
    </div>
        </div>
</section>



<section class="unique-feature-section">
    <div class="container">
            <?php if(isset($homeSections['features']) && $homeSections['features']->isNotEmpty()): ?>
    <?php
        // ✅ Take ONLY the first feature section (lowest sort_order)
        $featureSection = $homeSections['features']->last();

        // ✅ Take only 4 feature items from that section
        $featureItems = collect($featureSection->content['items'] ?? [])
                            ->take(4);
    ?>

    <div class="row">
        <?php $__currentLoopData = $featureItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="unique-feature-card">

                    <div class="unique-feature-icon">
                        <i class="bi bi-<?php echo e($item['icon']); ?>"></i>
                    </div>

                    <h5 class="unique-feature-title">
                        <?php echo e($item['title']); ?>

                    </h5>

                    <p class="unique-feature-text">
                        <?php echo e($item['subtitle'] ?? ''); ?>

                    </p>

                </div>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
<?php endif; ?>
<div class="notes">
<p>For order modifications, returns, cancellations, or any assistance, contact us at <a href="mailto:<?php echo e(site_settings()->contact_email); ?>"><?php echo e(site_settings()->contact_email); ?></a> or <a href="tel:<?php echo e(site_settings()->contact_phone); ?>"><?php echo e(site_settings()->contact_phone); ?></a>.</p>
</div>
    </div>
</section>



<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/blindsmarketco/production/resources/views/pages/home.blade.php ENDPATH**/ ?>