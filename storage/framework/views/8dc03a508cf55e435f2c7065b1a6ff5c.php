<style>

    .section-image-top {
        height: 240px;
    }

    .section-image-bottom {
        height: 240px;
    }
    .home_slider_img_banner{
		background-size:cover;
		background-repeat:no-repeat;
		background-position:center;
		height: 520px;
	}
    .top_header_sliper a{display: block;}
    @media (max-width: 600px) {
        .section-image-left {
            height: auto !important;
        }

        .section-image-top {
            height: auto !important;
        }

        .section-image-bottom {
            height: auto !important;
        }
    }
</style>



<?php echo $__env->make('cookie-consent::index', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<section class="top_header_sliper">
<div class="container">
<div id="demo" class="carousel slide" data-bs-ride="carousel">

  <!-- Indicators/dots -->
  <!--<div class="carousel-indicators">
    <button type="button" data-bs-target="#demo" data-bs-slide-to="0" class="active"></button>
    <button type="button" data-bs-target="#demo" data-bs-slide-to="1"></button>
    <button type="button" data-bs-target="#demo" data-bs-slide-to="2"></button>
  </div>-->
  
  <!-- The slideshow/carousel -->
  <div class="carousel-inner">
  <?php $i = 0; ?>
<?php foreach($dynamic_banners as $b){ ?>
    <div class="carousel-item <?php echo e($i == 0 ? 'active' : ''); ?>">
        <a href="<?php echo e($b->url ? $b->url : ''); ?>">
            <div class="home_slider_img_banner" style="background-image:url('<?php echo e(asset('storage/' . $b->image )); ?>')" ></div>
        </a>
    </div>
<?php $i++; } ?>
   
  </div>
  
  <!-- Left and right controls/icons -->
  <button class="carousel-control-prev" type="button" data-bs-target="#demo" data-bs-slide="prev">
    <span class="sld_arow"><span class="carousel-control-prev-icon"></span></span>
  </button>
  <button class="carousel-control-next" type="button" data-bs-target="#demo" data-bs-slide="next">
    <span class="sld_arow"><span class="carousel-control-next-icon"></span></span>
  </button>
</div>
</div>
</section>






<section class="made_to_measure_sec custom-blinds-section text-center">
    <div class="container">
        <h2 class="custom-title main_heading_default">Made to Measure Blinds</h2>

        <div class="row custom-gutter">
            <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="col-md-4 col-sm-6 col-6">
                    <a href="<?php echo e(route('products', ['category_id' => $c->slug])); ?>"
                       class="custom-blind-link">

                        <div class="custom-blind-card">
                            <img
                                src="<?php echo e($c->image
                                    ? asset('storage/'.$c->image)
                                    : asset('storage/products/PlaceholderImage01.png')); ?>"
                                alt="<?php echo e($c->name); ?>"
                                class="img-fluid" loading="lazy">

                       
                        </div>

                    </a>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
</section>

<?php /**PATH /home/blindsmarketco/production/resources/views/components/slider.blade.php ENDPATH**/ ?>