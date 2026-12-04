<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?php echo e(config('app.name', 'BlindsMarket')); ?></title>

    <meta name="author" content="themesflat.com">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <meta name="description" content="Blinds Market">

    <meta name="keywords" content="BlindsMarket">
    <!-- CSRF token for AJAX -->
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">

    <link rel="stylesheet" href="<?php echo e(asset('assets/fonts/fonts.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('assets/fonts/font-icons.css')); ?>">

    <link rel="stylesheet" href="<?php echo e(asset('assets/css/bootstrap.min.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('assets/css/swiper-bundle.min.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('assets/css/animate.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/styles.css')); ?>">
     <link rel="stylesheet" href="<?php echo e(asset('assets/css/sib-styles.css')); ?>" >
    <link rel="stylesheet" href="<?php echo e(asset('assets/css/drift-basic.min.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('assets/css/photoswipe.css')); ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="shortcut icon" href="<?php echo e(asset('storage/' . site_settings()->favicon)); ?>">
    <link rel="apple-touch-icon-precomposed" href="<?php echo e(asset('assets/img/fav.jpeg')); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <?php echo $__env->yieldContent('styles'); ?>
</head>

<style>
    .notes a{text-decoration: underline;}
    .title-success-order .notes{margin-top: 0px; width: 70%;}
    .title-success-order .icon{width: 100px;height: 100px; margin-bottom: 20px;}
    .notes a{color: #33328f;}
    .tf-btn{position: relative;}
    .tf-page-cart-sidebar .order-box .order-item .img-product {width: 60px; height: 60px;    position: relative;}
    .checkout_form_flil .form-control{height: 45px; border-radius: 6px;}
    .tf-page-cart-sidebar .cart-box{padding: 20px;}
    .tf-page-cart-sidebar .cart-box{border-radius: 0;}
    .table-page-cart .tf-cart-item .wg-quantity{align-items: center;}
    .cart_heading_and_quantity h3{margin-bottom: 30px;}
    .wg-quantity .quantity-product{pointer-events: initial;}
    .details_Model_box{margin-top: 15px;}
    .Measuring_Guides_box_list {margin-bottom: 15px;}
    .cms-content h1{font-size: 32px;}
    .cms-content h2{font-size: 26px;}
    .cms-content h3{font-size: 20px;}
    .Measuring_Guides_box h6{line-height: initial;}
    .Measuring_Guides_radio.active{padding-right: 36px;}
    .Measuring_Guides_box h6{font-size: 16px!important;}
    .fame_color_box {margin-top: 16px; margin-bottom: 16px;}
    .discount-ip .form-control{height: 45px; border-radius: 6px 0 0 6px;}
	small {font-size: 11px;}
	.invalid-field {border-color: #dc3545 !important;}
    .discount-ip .tf-btn{height: 45px;}
    .tf-page-cart-sidebar .content p{margin-bottom: 0px;}
    .tf-page-cart-sidebar .order-box .order-item{border-bottom: 1px solid #e5e5e5;}
    .tf-page-cart-sidebar .order-box li.order-item:last-child{border: none;}
    .checkout_form_flil {border: 1px solid #ebebeb; padding: 20px;}
    .contact_inform_check .form-control{ height: 45px;}
    .contact_inform_check .link{margin-bottom: 10px;}
    .form-search .btn-search{right: 0px;}
    .table-page-cart .tf-cart-item .wg-quantity .quantity-product:focus{outline: none;}
    .cart_price_and_total_p{padding-top: 8px;}
    .tf-cart-item_price{padding-top: 8px;}
	.cat-icon{
		height:24px;
		width:24px;
		padding:4px;
	}
    .filter-bar{
    display:flex;
    align-items:center;
    justify-content:space-between;
}

/* tag area */
.filter-tags{
    display:flex;
    gap:10px;
}

/* tag style */
.tag{
    background:#e9edf3;
    padding:6px 12px;
    border-radius:20px;
    font-size:14px;
}

/* clear button */
.clear-filter{
    font-size:14px;
    color:#2a5bd7;
    text-decoration:none;
}

/* 👇 jab heading na ho */
.filter-bar.no-title{
    justify-content:flex-start;
}
	.cart-count-badge {
		position: absolute;
		top: -6px;
		right: -10px;
		background: #33328F;
		color: #fff;
		font-size: 11px;
		font-weight: 600;
		min-width: 18px;
		height: 18px;
		padding: 0 5px;
		border-radius: 50%;
		display: flex;
		align-items: center;
		justify-content: center;
		line-height: 1;
	}
.search-dropdown {
    position: absolute;
    top: 100%;
    width: 100%;
    background: #fff;
    border: 1px solid #ddd;
    max-height: 400px;
    overflow-y: auto;
    display: none;
    z-index: 9999;
	text-align: left;
    padding: 10px;
}

.search-group {
    font-weight: bold;
    padding: 8px 10px;
    background: #f5f5f5;
    font-size: 13px;
	text-align: left;
	
}

.search-item {
    display: block;
    padding: 8px 10px;
    text-decoration: none;
    color: #333;
    border-bottom: 1px solid #eee;
}

.search-item:hover {
    background: #f0f0f0;
}
.search-group-title {
    font-weight: 600;
}
.reset_password_box {
margin: 50px auto;
width: 50%;
padding: 30px;
border: 1px solid #ccc;
}
.reset_password_form .form-control{
height: 45px;
margin-bottom: 12px;
}
.reset_password_header{
font-size: 20px;
line-height: 30px;
color: #181818;
text-align: center;
margin-bottom: 22px;
}
.promo-body p{font-size: 15px;}
.tf-page-cart-sidebar .notes {
    text-align: left;
}    
.flat-single-product  .notes{
    text-align: left;
}

.notes{
border: 2px solid #33328f;
padding: 8px 16px;
text-align: center;
color: #33328f;
font-size: 15px;
margin-top: 60px;
width: fit-content;
margin-left: auto;
margin-right: auto;
transition: all 0.5s ease;
}
.spinner {
    width: 14px;
    height: 14px;
    border: 2px solid #fff;
    border-top: 2px solid transparent;
    border-radius: 50%;
    display: inline-block;
    margin-right: 8px;
    animation: spin 0.6s linear infinite;
    vertical-align: middle;
    position: relative;
}
.tf-btn.processing-btn{
    gap: 0px;
    opacity: 0.5;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

    
.notes p{margin-bottom: 0px;}
.tf-page-cart-sidebar .notes{margin-top: 20px;}
    
@media only screen and (max-width: 600px) {
    .reset_password_box{width: 100%;}
    .popup-search .form-search input{border-radius: 0px; line-height: 26px; height: 45px; font-size: 15px;}
    .title-success-order .notes {width: 100%;}
}

@media only screen and (min-width:480px) and (max-width:1024px){
.reset_password_box{width: 100%;}
.popup-search .form-search input{border-radius: 0px; line-height: 26px; height: 45px; font-size: 15px;}
}
</style>
<body>
    <!-- Success/Error Messages -->
    <?php if(session('success')): ?>
        <div class="alert alert-success alert-dismissible fade show position-fixed" style="top: 20px; right: 20px; z-index: 9999; max-width: 400px;" role="alert">
            <?php echo e(session('success')); ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <?php if(session('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show position-fixed" style="top: 20px; right: 20px; z-index: 9999; max-width: 400px;" role="alert">
            <?php echo e(session('error')); ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Scroll Top -->
    <button id="goTop">
        <span class="border-progress"></span>
        <span class="icon icon-arrow-right"></span>
    </button>

    <div id="wrapper">
        <!-- Header -->
        <header id="header" class="header-default header-search header-uppercase header-style-2">
            <div class="header-top">
                <div class="container">
                    <div class="row wrapper-header align-items-center">
                        <div class="col-md-4 col-3 d-xl-none">
                            <a href="#mobileMenu" class="mobile-menu" data-bs-toggle="offcanvas"
                                aria-controls="mobileMenu">
                                <i class="icon icon-categories1"></i>
                            </a>
                        </div>
                        <div class="col-xl-3 col-md-4 col-6">
                            <a href="<?php echo e(route('home')); ?>" class="logo-header">

								    <img src="<?php echo e(asset('storage/' . site_settings()->company_logo)); ?>" alt="logo" class="logo" loading="lazy">

                            </a>
                        </div>
                        <div class="col-xl-5 d-none d-xl-block text-center">
						
						
                           <div class="tf-form-search">
								<div class="form-search position-relative">
									<input type="text" id="liveSearch" placeholder="Search products..." autocomplete="off">
									<div id="searchResults" class="search-dropdown"></div>
									<button type="" class="btn-search">
										<i class="icon icon-search"></i>
									</button>
								</div>

							</div>
                        </div>

                        <div class="col-xl-4 col-md-4 col-3 right_my_login_acc">
                            <ul class="nav-icon d-flex justify-content-end align-items-center">
                                <li class="nav-search d-xl-none">
                                    <a href="#search" data-bs-toggle="modal" class="nav-icon-item">
                                        <i class="icon icon-search"></i>
                                    </a>
                                </li>
                                <li class="nav-account">
                                    <?php if(auth()->guard()->check()): ?>
                                        <div class="dropdown" id="authArea">
                                            <a href="#" class="nav-icon-item dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                                <i class="icon icon-user"></i>
                                                <span class="text d-none d-xl-block"><?php echo e(Auth::user()->name); ?></span>
                                            </a>
                                            <ul class="dropdown-menu">
                                                <li><a href="<?php echo e(route('user.profile.edit')); ?>"><i class="bi bi-person"></i>&nbsp;Dashboard</a></li>
                                                <li>
                                                    <form method="POST" action="<?php echo e(route('logout')); ?>" class="d-inline">
                                                        <?php echo csrf_field(); ?>
                                                        <button type="submit" ><i class="bi bi-box-arrow-right"></i>&nbsp;Logout</button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                    <?php else: ?>
                                        <div id="authArea">
                                            <a href="#login" data-bs-toggle="offcanvas" class="nav-icon-item">
                                                <i class="icon icon-user"></i>
                                                <span class="text d-none d-xl-block">Login</span>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </li>
                                <!--<li class="nav-wishlist">
                                    <a  href="<?php echo e(route('wishlist')); ?>" class="nav-icon-item">
                                        <i class="icon icon-heart"></i>
                                        <span class="text d-none d-xl-block">Wishlist</span>
                                    </a>
                                </li>-->
                                <li class="nav-cart">
                                    <a href="<?php echo e(route('cart')); ?>"  class="nav-icon-item">
                                        <i class="icon icon-cart"></i>
											<?php if(cart_count() > 0): ?>
												<span class="cart-count-badge"><?php echo e(cart_count()); ?></span>
											<?php endif; ?>


                                        <span class="text d-none d-xl-block">Cart</span>
                                    </a>
                                    <!--<a href="#shoppingCart" data-bs-toggle="offcanvas" class="nav-icon-item">
                                        <i class="icon icon-cart"></i>
                                        <span class="text d-none d-xl-block">Cart</span>
                                    </a> -->
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <div class="header-bottom d-none l d-xl-block">
                <div class="container">
                    <div class="wrapper-header-bottom">
                        <div class="inner-left">

                            <nav class="box-navigation text-center">
                                <ul class="box-nav-menu">
                                    <li class="menu-item"> <a  href="<?php echo e(route('home')); ?>"  class="item-link">Home</a></li>

                                    <li class="menu-item"> <a  href="<?php echo e(route('about')); ?>"  class="item-link">About Us</a></li>

                                    <li class="menu-item">
                                        <a href="<?php echo e(route('products')); ?>" class="item-link">Blinds<i class="icon icon-arr-down"></i></a>
                                        <div class="sub-menu mega-menu mega-product mega-productwww">
                                            <div class="wrapper-sub-menu ">
                                                <?php if(isset($navigationCategories) && $navigationCategories->count() > 0): ?>
                                                    <?php $__currentLoopData = $navigationCategories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                        <div class="mega-menu-item">
                                                            <div class="menu-heading "><a href="<?php echo e(route('products')); ?>?category_id=<?php echo e($category->slug); ?>" class="menu-link-text link"><?php if($category->icon): ?>
															<img class="cat-icon" alt="<?php echo e($category->name); ?>" src="<?php echo e(asset('storage/'.$category->icon)); ?>" loading="lazy"><?php endif; ?> <?php echo e($category->name); ?></a></div>
                                                            <ul class="menu-list">											
                                                                <!--li>
                                                            <a href="<?php echo e(route('products')); ?>?category_id=<?php echo e($category->slug); ?>" class="menu-link-text link"><?php if($category->icon): ?>
															<img class="cat-icon" alt="<?php echo e($category->name); ?>" src="https://famepixelsoft.site/decora/storage/app/public/<?php echo e($category->icon); ?>"><?php endif; ?>
															<?php echo e($category->name); ?></a></li -->
                                                                <?php if($category->children && $category->children->count() > 0): ?>
                                                                    <?php $__currentLoopData = $category->children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $subcategory): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                                        <li style="padding-left:10px;"><a href="<?php echo e(route('products')); ?>?category_id=<?php echo e($subcategory->slug); ?>" class="menu-link-text link"><?php if($subcategory->icon): ?>
															<img class="cat-icon" alt="<?php echo e($subcategory->name); ?>" src="<?php echo e(asset('storage/'.$category->icon)); ?>" loading="lazy"><?php endif; ?><?php echo e($subcategory->name); ?></a></li>
                                                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                                <?php endif; ?>
                                                            </ul>
                                                        </div>
                                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                <?php else: ?>
                                                    <div class="mega-menu-item">
                                                        <div class="menu-heading">Products</div>
                                                        <ul class="menu-list">
                                                            <li><a href="<?php echo e(route('products')); ?>" class="menu-link-text link">All Products</a></li>
                                                        </ul>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="wrapper-sub-product">
                                                <div dir="ltr" class="swiper tf-swiper wrap-sw-over" data-swiper='{
                                                        "slidesPerView": 2,
                                                        "spaceBetween": 24,
                                                        "speed": 800,
                                                        "observer": true,
                                                        "observeParents": true,
                                                        "slidesPerGroup": 2,
                                                        "navigation": {
                                                            "clickable": true,
                                                            "nextEl": ".nav-next-product-header",
                                                            "prevEl": ".nav-prev-product-header"
                                                        },
                                                        "pagination": { "el": ".sw-pagination-product-header", "clickable": true }
                                                    }'>
                                                    <div class="swiper-wrapper">
                                                        <!-- item 1 -->

                                                        <div class="swiper-slide">
                                                            <div class="card-product style-2 style-border-2">
                                                                <div class="card-product-wrapper asp-ratio-0">
                                                                    <a href="<?php echo e(route('products')); ?>?category_id=roller-blinds" class="product-img">
                                                                        <img class="img-product lazyload"
                                                                            data-src="<?php echo e(asset('assets/img/memento.jpg')); ?>"
                                                                            src="<?php echo e(asset('assets/img/memento.jpg')); ?>"
                                                                            alt="image-product" loading="lazy">
                                                                        <img class="img-hover lazyload"
                                                                            data-src="<?php echo e(asset('assets/img/memento.jpg')); ?>"
                                                                            src="<?php echo e(asset('assets/img/memento.jpg')); ?>"
                                                                            alt="image-product" loading="lazy">
                                                                    </a>


                                                                </div>
                                                                <div class="card-product-info text-center">
                                                                    <a href="<?php echo e(route('products')); ?>?category_id=roller-blinds"
                                                                        class="name-product link fw-medium text-md">Roller
                                                                        blinds for home</a>

                                                                </div>
                                                            </div>
                                                        </div>


                                                        <div class="swiper-slide">
                                                            <div class="card-product style-2 style-border-2">
                                                                <div class="card-product-wrapper asp-ratio-0">
                                                                    <a href="<?php echo e(route('products')); ?>?category_id=skyroof-blinds" class="product-img">
                                                                        <img class="img-product lazyload"
                                                                            data-src="<?php echo e(asset('assets/img/1000_F_250036555_n0A78Ay2uxKKwvOGapp6lThP1n5ZWrE9-2-4.png')); ?>"
                                                                            src="<?php echo e(asset('assets/img/1000_F_250036555_n0A78Ay2uxKKwvOGapp6lThP1n5ZWrE9-2-4.png')); ?>"
                                                                            alt="image-product" loading="lazy">
                                                                        <img class="img-hover lazyload"
                                                                            data-src="<?php echo e(asset('assets/img/1000_F_250036555_n0A78Ay2uxKKwvOGapp6lThP1n5ZWrE9-2-4.png')); ?>"
                                                                            src="<?php echo e(asset('assets/img/1000_F_250036555_n0A78Ay2uxKKwvOGapp6lThP1n5ZWrE9-2-4.png')); ?>"
                                                                            alt="image-product" loading="lazy">
                                                                    </a>


                                                                </div>
                                                                <div class="card-product-info text-center">
                                                                    <a href="<?php echo e(route('products')); ?>?category_id=skyroof-blinds"
                                                                        class="name-product link fw-medium text-md">SkyRoof blinds</a>

                                                                </div>
                                                            </div>
                                                        </div>


                                                       


                                                    </div>
                                                    <div
                                                        class="sw-dot-default sw-pagination-product-header justify-content-center">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </li>

                                    <li class="menu-item ">
                                        <a class="item-link">Brands<i class="icon icon-arr-down"></i></a>
                                        <div class="sub-menu mega-menu mega-product dsfsff">
                                            <div class="wrapper-sub-menu">
                                                <?php if(isset($navigationBrands) && $navigationBrands->count() > 0): ?>
                                                    <?php $__currentLoopData = $navigationBrands; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $brand): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                        <div class="mega-menu-item">
                                                            <a href="<?php echo e(route('products')); ?>?brand=<?php echo e($brand->slug); ?>">
                                                                <div class="menu-heading">
                                                                    <?php if($brand->logo): ?>
                                                                        <i class="<?php echo e($brand->logo); ?>"></i>
                                                                    <?php else: ?>
                                                                        <i class="fa-solid fa-window-maximize"></i>
                                                                    <?php endif; ?>
                                                                    <?php echo e($brand->name); ?>

                                                                 
                                                                </div>
                                                            </a>
                                                        </div>
                                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                <?php else: ?>
                                                    <div class="mega-menu-item">
                                                        <a href="<?php echo e(route('products')); ?>">
                                                            <div class="menu-heading">
                                                                <i class="fa-solid fa-window-maximize"></i> No Brands Available
                                                                <br><small>Check back later</small>
                                                            </div>
                                                        </a>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </li>

                                    <li class="menu-item ">
                                        <a class="item-link">Offers<i class="icon icon-arr-down"></i></a>
                                        <div class="sub-menu mega-menu mega-product dsfsff">
                                            <div class="wrapper-sub-menu">
                                                <?php if(isset($navigationOffers) && $navigationOffers->count() > 0): ?>
                                                    <?php $__currentLoopData = $navigationOffers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $brand): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                        <div class="mega-menu-item">
															<a href="<?php echo e(url('promotions/'.$brand->slug)); ?>">

                                                                <div class="menu-heading">

                                                                    <?php echo e($brand->title); ?>

                                                                   
                                                                </div>
                                                            </a>
                                                        </div>
                                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                <?php else: ?>
                                                    <div class="mega-menu-item">
                                                        <a href="<?php echo e(route('products')); ?>">
                                                            <div class="menu-heading">
                                                                <i class="fa-solid fa-window-maximize"></i> No Brands Available
                                                                <br><small>Check back later</small>
                                                            </div>
                                                        </a>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </li>

                                  <!--  <li class="menu-item" style="display:none;">    <a href="<?php echo e(url('/privacy-policy')); ?>" class="item-link">Policies</a></li>
                                    <li class="menu-item" style="display:none;"><a href="<?php echo e(route('careers')); ?>" class="item-link">Careers</a></li>-->
                                    <li class="menu-item"><a href="<?php echo e(url('/contact-us')); ?>" class="item-link">Contact</a></li>

                                </ul>
                            </nav>
                        </div>
                        <div class="inner-right">
                            
                            <a data-bs-toggle="offcanvas"    data-url="/account/orders"

   href="<?php echo e(auth()->check() ? url('/account/orders') : url('/#login')); ?>" id="track_ord" class="link fw-medium text-md">
                               <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" width="23" height="23" x="0" y="0" viewBox="0 0 512 512" style="enable-background:new 0 0 512 512" xml:space="preserve" class=""><g><path fill-rule="evenodd" d="M280.43 223.82c-6.98 7.3-13.56 14.19-19.27 20.68-1.14 1.29-2.78 2.03-4.49 2.03s-3.35-.74-4.49-2.03c-5.72-6.48-12.29-13.38-19.27-20.68-6.29-6.59-12.9-13.53-19.44-20.75l-117.8 37.46 161 51.19 160.96-51.19-117.76-37.46c-6.54 7.22-13.15 14.16-19.44 20.75zm-102.28-110.4c0-43.29 35.24-78.52 78.52-78.52s78.52 35.22 78.52 78.52c0 35.65-35.2 72.5-63.45 102.12-5.31 5.56-10.37 10.89-15.07 16.02-4.7-5.14-9.8-10.46-15.11-16.02-28.22-29.62-63.41-66.47-63.41-102.12zm78.52 42.15c23.23 0 42.14-18.91 42.14-42.15s-18.91-42.15-42.14-42.15-42.14 18.91-42.14 42.15 18.9 42.15 42.14 42.15zM33.19 289.17l44.26-41.85 167.7 53.33-44.26 41.85zm217.47 201.54V311.95l-44.1 41.7a6.007 6.007 0 0 1-4.12 1.64c-.61 0-1.22-.09-1.84-.28L81.87 317.25v119.78zm153.33-104.77-46.83 14.89v31.01l46.83-14.89zm-91.3-30.93 118.74-37.76v119.78l-168.76 53.68V311.95l44.1 41.7a6.007 6.007 0 0 0 4.12 1.64c.61.01 1.22-.09 1.8-.28zm32.46 85.04v-43.6c0-2.61 1.71-4.92 4.21-5.72l58.8-18.7c1.84-.58 3.84-.26 5.39.87s2.45 2.93 2.45 4.84v43.6c0 2.61-1.71 4.92-4.21 5.72l-58.8 18.71c-.61.19-1.22.28-1.84.28-1.22 0-2.49-.39-3.51-1.16-1.55-1.13-2.49-2.93-2.49-4.84zm90.72-192.73 44.26 41.85-167.7 53.33-44.26-41.85z" clip-rule="evenodd" fill="#fff" opacity="1" data-original="#000000" class=""></path></g></svg>&nbsp;Track your order</a>

                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main>
            <?php echo $__env->yieldContent('content'); ?>
            
          <?php if(isset($homeSections['promotion']) && $showPromotionBanner): ?>

    <?php
        $section = $homeSections['promotion']->first();
    ?>

<section class="discount-banner ptt-67 pbb-67">
    <div class="container">
        <h2 class="discount-title">
            <?php echo $section->content['heading'] ?? ''; ?>

        </h2>

        <p class="discount-subtext">
            <?php echo $section->content['description'] ?? ''; ?>

        </p>

        <div class="discount-form">
            <?php if(auth()->guard()->guest()): ?>
                <button type="button" class="discount-btn"
                    data-bs-target="#login"
                    data-bs-toggle="offcanvas">
                    Join Now
                </button>
           
            <?php endif; ?>
        </div>
    </div>
</section>

<?php endif; ?>


        </main>

        <!-- Footer -->
        <footer class="footer-container">
            <div class="container">
                <div class="row">

                    <!-- Company Logo -->
                    <div class="col-lg-3 col-xl-3 col-md-12 col-sm-12 col-12">
                        <img src="<?php echo e(asset('storage/' . site_settings()->footer_logo)); ?>" class="footer-logo" alt="Blinds Market" loading="lazy">

                        <div class="codl mt-2">
                            <p>
                                At <strong>Blinds Market</strong>, we provide high-quality blinds, shutters, curtains,
                                and window systems designed to make every space stylish, practical, and comfortable.
                                From homes to commercial projects, our products are built with innovation, safety,
                                and durability in mind.
                            </p>
                        </div>
                    </div>

                    <!-- Help & Info -->
                    <div class="col-lg-2 col-xl-2 col-md-6 col-sm-6 col-12">
                        <h6>Help & Info</h6>
                        <a class="footer-faqs" href="<?php echo e(url('/faqs')); ?>">FAQs</a>
                        <a class="footer-sizesure" href="<?php echo e(route('page.measuring')); ?>">Measuring Guide</a>
                        <a class="footer-delivery" href="<?php echo e(url('/delivery')); ?>">Delivery Information</a>
                        <a class="footer-terms" href="<?php echo e(url('/terms-conditions')); ?>">Terms & Conditions</a>
                        <a class="footer-guarantee" href="<?php echo e(url('/privacy-policy')); ?>">Privacy Policies</a>
                        <a class="footer-samples" href="<?php echo e(url('/cookies')); ?>">Cookies</a>
                    </div>

                    <!-- How to Guides -->
                    <div class="col-lg-2 col-xl-2 col-md-6 col-sm-6 col-12">
                        <h6>How to Guides</h6>
                        <a class="footer-how-measure" href="<?php echo e(route('page.measuring')); ?>">How to Measure</a>
                        <a class="footer-how-install" href="<?php echo e(route('page.howtoinstall')); ?>">How to Install</a>

                        <h6 class="mt-3">Customer Service</h6>
                        <a class="footer-track-order"  data-bs-toggle="offcanvas"
   href="<?php echo e(auth()->check() ? url('/account/orders') :  url('/#login')); ?>">
   Track My Order
</a>
                        <a class="footer-contact-us" href="<?php echo e(url('/contact-us')); ?>">Contact Us</a>
                    </div>

                    <!-- About Us -->
                    <div class="col-lg-2 col-xl-2 col-md-6 col-sm-6 col-12">
                        <h6>About Us</h6>
                        <a class="footer-about-us" href="<?php echo e(route('about')); ?>">About Blinds Market</a>
                       <!--  <a class="footer-history" href="<?php echo e(route('about')); ?>">Our Story</a>
                        <a class="footer-inspiration" href="<?php echo e(route('about')); ?>">Inspiration & Ideas</a>
                        <a class="footer-affiliate" href="<?php echo e(route('about')); ?>">Partner with Us</a> -->
                        <a class="footer-sitemap" href="<?php echo e(url('/sitemap')); ?>">Sitemap</a> 
                    </div>

                    <!-- Get in Touch -->
                    <div class="col-lg-3 col-xl-3 col-md-6 col-sm-6 col-12">
                        <h6>Get in Touch</h6>
                        <div class="footer-contact-phone"><i class="fa fa-phone"></i> <?php echo e(site_settings()->contact_phone); ?></div>
                         <p class="footer-phone-times"><strong>Address</strong><br>
                            <?php echo e(site_settings()->company_address); ?><br>
                        </p>  
						<p class="footer-phone-times"><strong>Phone Support Timings(UK)</strong><br>
                            9:00am – 5:30pm Monday–Friday<br>
                        </p>
						<p class="footer-livechat"><strong>Email Support Timings(UK)</strong><br>
                            9:00am – 5:30pm Monday–Friday<br>
                        </p>
                       
                        <div class="footer-social mt-2">
                            <a href="<?php echo e(site_settings()->facebook_url); ?>"><i class="fab fa-facebook"></i></a>
                            <a href="<?php echo e(site_settings()->instagram_url); ?>"><i class="fab fa-instagram"></i></a>
                            <a href="<?php echo e(site_settings()->twitter_url); ?>"><i class="fab fa-twitter"></i></a>
                            <a href="<?php echo e(site_settings()->linkedin_url); ?>"><i class="fab fa-linkedin"></i></a>
                        </div>
                    </div>

                </div>

                <!-- Payment Icons -->
                <div class="footer-payment text-center mt-4" style="display:block;">
				    <img src="https://img.icons8.com/color/48/000000/mastercard.png" alt="mastercard" loading="lazy"/>
                    <img src="https://img.icons8.com/color/48/000000/visa.png" alt="visa" loading="lazy"/>
                    <img src="https://img.icons8.com/color/48/jcb.png" alt="JCB" loading="lazy"/>
					<img src="https://img.icons8.com/external-tal-revivo-color-tal-revivo/48/external-google-pay-is-the-fast-simple-way-to-pay-online-in-stores-and-more-logo-color-tal-revivo.png" alt="Google Pay" loading="lazy"/>
                </div>
                <div class="footer_bottom_box">
                <div class="row">
                <div class="col-xl-6 col-lg-6 col-md-12 col-sm-12">
                    <div class="footer_copywrite">
                    <p><?php echo e(site_settings()->copyright_text); ?></p>
                    </div>
                </div> 
                <div class="col-xl-6 col-lg-6 col-md-12 col-sm-12">
                    <div class="footer_copy_right">
                     <p><?php echo e(site_settings()->powered_by_text); ?> <a href="https://elevateaitech.com/" target="_blank"><img src="<?php echo e(asset('storage/' . site_settings()->powered_by_logo)); ?>" loading="lazy"></a></p>
                    </div>
                </div>
                </div>
                </div>
            </div>
           
        </footer>
    </div>
 

    <!-- mobile menu -->
    <div class="offcanvas offcanvas-start canvas-mb" id="mobileMenu">
        <button class="icon-close icon-close-popup" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        <div class="mb-canvas-content">
            <div class="mb-body">
                <div class="mb-content-top">
                    <ul class="nav-ul-mb" id="wrapper-menu-navigation">
                    </ul>
                </div>
                <div class="mb-other-content right_my_login_acc">
                    <div class="group-icon">
                        <!--<a href="#" class="site-nav-icon">
                            <i class="icon icon-heart"></i>
                            Wishlist
                        </a>-->
                        <?php if(auth()->guard()->check()): ?>
                            <div class="dropdown">
                                <a href="#" class="site-nav-icon dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="icon icon-user"></i>
                                    <?php echo e(Auth::user()->name); ?>

                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="<?php echo e(route('user.profile.edit')); ?>"><i class="bi bi-person"></i>&nbsp;Dashboard</a></li>
                                    <li>
                                        <form method="POST" action="<?php echo e(route('logout')); ?>" class="d-inline">
                                            <?php echo csrf_field(); ?>
                                            <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right"></i>&nbsp;Logout</button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        <?php else: ?>
                            <a href="#login" data-bs-toggle="offcanvas" class="site-nav-icon">
                                <i class="icon icon-user"></i>
                                Login
                            </a>
                        <?php endif; ?>
                    </div>
                   <!-- <div class="mb-notice">
                        <a href="#" class="text-need">Need Help?</a>
                    </div>
                    <div class="mb-contact">
                        <p>Address: </p>
                    </div>
                    <ul class="mb-info">
                        <li>
                            Email:
                            <b class="fw-medium"></b>
                        </li>
                        <li>
                            Phone:
                            <b class="fw-medium"></b>
                        </li>
                    </ul>-->
                </div>
            </div>
           <!-- <div class="mb-bottom d-none">
                <div class="bottom-bar-language">
                    <div class="tf-currencies">
                        <select class="image-select center style-default type-currencies">
                            <option selected data-thumbnail="<?php echo e(asset('assets/img/country/us.png')); ?>">USD</option>
                            <option data-thumbnail="<?php echo e(asset('assets/img/country/fr.png')); ?>">EUR</option>
                            <option data-thumbnail="<?php echo e(asset('assets/img/country/ger.png')); ?>">EUR</option>
                            <option data-thumbnail="<?php echo e(asset('assets/img/country/vn.png')); ?>">VND</option>
                        </select>
                    </div>
                    <div class="tf-languages">
                        <select class="image-select center style-default type-languages">
                            <option>English</option>
                            <option>العربية</option>
                            <option>简体中文</option>
                            <option>اردو</option>
                        </select>
                    </div>
                </div>
            </div>-->
        </div>
    </div>
    <!-- /mobile menu -->

    <!-- login -->
    <div class="offcanvas offcanvas-end popup-style-1 popup-login" id="login">
        <div class="canvas-wrapper">
            <div class="canvas-header popup-header">
                <span class="title">Log in</span>
                <button class="icon-close icon-close-popup" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="canvas-body popup-inner">
                <div id="login-errors" class="alert alert-danger d-none"></div>
                <div id="login-success" class="alert alert-success d-none"></div>
                <form id="login-form" method="POST" action="<?php echo e(route('login')); ?>" class="form-login">
                    <?php echo csrf_field(); ?>
                    <div>
                        <fieldset class="email mb_12">
                            <input type="email" name="email" class="form-control" placeholder="Email*" required>
                        </fieldset>
                        <fieldset class="password">
                            <div class="logn_password_in">
                            <input type="password" name="password" class="form-control" placeholder="Password*" required>
                            <i class="login_toggle_password bi bi-eye"></i>
                            </div>
                        </fieldset>
                        <fieldset class="mb_12">
                            <label class="d-flex align-items-center">
                                <input type="checkbox" name="remember" class="me-2">
                                <span class="text-sm">Remember Me</span>
                            </label>
                        </fieldset>
						<input type="hidden" name="redirect" id="redirect_url" value="">
						<input type="hidden" name="redirect_url" id="login_redirect">
                    </div>
                    <div class="bot">
                        <a href="#resetPass" data-bs-toggle="offcanvas" class="text text-sm text-main-2">Forgot your
                            password?</a>
                        <div class="button-wrap">
                            <button class="tf-btn btn-out-line-dark2 w-100" type="submit">Sign in</button>
                            <button type="button" data-bs-target="#register" data-bs-toggle="offcanvas"  class="subscribe-button tf-btn animate-btn d-inline-flex bg-dark-2 w-100">Create an account</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- /login -->

    <!-- register -->
    <div class="offcanvas offcanvas-end popup-style-1 popup-register" id="register">
        <div class="canvas-wrapper">
            <div class="canvas-header popup-header">
                <span class="title">Create account</span>
                <button class="icon-close icon-close-popup" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="canvas-body popup-inner">
                <div id="register-errors" class="alert alert-danger d-none"></div>
                <div id="register-success" class="alert alert-success d-none"></div>
                <form id="register-form" method="POST" action="<?php echo e(route('register')); ?>" class="form-login">
                    <?php echo csrf_field(); ?>
                    <div class="">
                        <fieldset class="mb_12">
                            <input type="text" name="name" class="form-control" placeholder="Full Name*" required>
                        </fieldset>
                        <fieldset class="email mb_12">
                            <input type="email" name="email" class="form-control" placeholder="Email*" required>
                        </fieldset>
                        <fieldset class="password mb_12">
                            <div class="logn_password_in">
                            <input type="password" name="password" class="form-control" placeholder="Password*" required minlength="8">
                          <i class="login_toggle_password bi bi-eye"></i>
                         </div>
                        </fieldset>
                        <fieldset class="password">
                            <div class="logn_password_in">
                            <input type="password" class="form-control" name="password_confirmation" placeholder="Confirm Password*" required minlength="8">
                             <i class="login_toggle_password bi bi-eye"></i>
                         </div>
                        </fieldset>
                    </div>
                    <div class="bot">
                        <p class="text text-sm text-main-2">Sign up for early Sale access plus tailored new
                            arrivals, trends and promotions. To opt out, click unsubscribe in our emails.</p>
                        <div class="button-wrap">
                            <button class="subscribe-button tf-btn animate-btn bg-dark-2 w-100" type="submit">Sign
                                up</button>
                            <button type="button" data-bs-target="#login" data-bs-toggle="offcanvas"
                                class="tf-btn btn-out-line-dark2 w-100">Sign in</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- /register -->

    <!-- Reset pass -->
    <div class="offcanvas offcanvas-end popup-style-1 popup-reset-pass" id="resetPass">
        <div class="canvas-wrapper">
            <div class="canvas-header popup-header">
                <span class="title">Reset Your Password</span>
                <button class="icon-close icon-close-popup" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="canvas-body popup-inner">
                <form id="forgotPasswordForm" class="form-login">
    <?php echo csrf_field(); ?>

                    <div class="">
                        <p class="text text-sm text-main-2">Forgot your password? No worries! Enter your registered
                            email to receive a link and securely reset it in just a few steps.</p>
                        <fieldset class="email mb_12">
                                   <input type="email" name="email" class="form-control"
               placeholder="Enter Your Email*" required>

                        </fieldset>
                    </div>
                    <div class="bot">
                        <div class="button-wrap">
                                    <button type="submit"
            class="subscribe-button tf-btn animate-btn bg-dark-2 w-100">
            Reset Password
        </button>

                            <button type="button" data-bs-dismiss="offcanvas"
                                class="tf-btn btn-out-line-dark2 w-100">Cancel</button>
                        </div>
						    <div id="responseMessage" class="mt-2"></div>

                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- /Reset pass -->
 <!-- search -->
    <div class="modal fade popup-search" id="search">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content">
                <div class="header">
                    <button class="icon-close icon-close-popup" data-bs-dismiss="modal"></button>
                </div>
                <div class="container">
                    <div class="row justify-content-center">
                        <div class="col-lg-8">
                            <div class="looking-for-wrap">
                                <div class="heading">What are you looking for?</div>
								
								<div class="form-search position-relative">
									<input type="text" id="liveSearch1" class="form-control" placeholder="Search products..." autocomplete="off">
									<div id="searchResults1" class="search-dropdown"></div>
									<button class="" type="">
                                        <i class="icon icon-search"></i>
                                    </button>
								</div>

                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- /search -->



    
    <!-- /shoppingCart -->

    <!-- Scripts (consolidated) -->


<script src="<?php echo e(asset('assets/js/jquery.min.js')); ?>"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.5/jquery.validate.min.js"></script>
<script src="<?php echo e(asset('assets/js/bootstrap.min.js')); ?>"></script>
<script src="<?php echo e(asset('assets/js/swiper-bundle.min.js')); ?>"></script>
<script src="<?php echo e(asset('assets/js/carousel.js')); ?>"></script>
<script src="<?php echo e(asset('assets/js/bootstrap-select.min.js')); ?>"></script>
<script src="<?php echo e(asset('assets/js/lazysize.min.js')); ?>"></script>
<script src="<?php echo e(asset('assets/js/count-down.js')); ?>"></script>
<script src="<?php echo e(asset('assets/js/wow.min.js')); ?>"></script>
<script src="<?php echo e(asset('assets/js/multiple-modal.js')); ?>"></script>
<script src="<?php echo e(asset('assets/js/drift.min.js')); ?>"></script>
<script src="<?php echo e(asset('assets/js/nouislider.min.js')); ?>"></script>
<!--script src="<?php echo e(asset('assets/js/shop.js')); ?>"></script -->
<script src="<?php echo e(asset('assets/js/photoswipe-lightbox.umd.min.js')); ?>"></script>
<script src="<?php echo e(asset('assets/js/photoswipe.umd.min.js')); ?>"></script>
<script src="<?php echo e(asset('assets/js/zoom.js')); ?>"></script>
<!--<script src="<?php echo e(asset('assets/js/main.js')); ?>"></script>-->
<script src="<?php echo e(asset('assets/js/sibforms.js')); ?>" defer></script>

<?php echo $__env->yieldContent('scripts'); ?>
    
<script>
    $(document).ready(function () {
    handleMobileMenu();
});    
</script>
<script>
document.getElementById('track_ord').addEventListener('click', function () {

    // Only store if NOT logged in
    if (!<?php echo e(auth()->check() ? 'true' : 'false'); ?>) {

        const redirectUrl = this.getAttribute('data-url');

        localStorage.setItem('redirect_after_login', redirectUrl);
    }
});
</script>
<script>
document.addEventListener("DOMContentLoaded", function () {

    let redirect = localStorage.getItem('redirect_after_login');

    if (redirect) {
        localStorage.removeItem('redirect_after_login');
        window.location.href = redirect;
    }
	  const redirectInput = document.getElementById('login_redirect');
    redirectInput.value = window.location.href;
});
</script>
<script>

    
   var handleMobileMenu = function () {

    const $desktopMenu = $(".box-nav-menu").clone();

    $desktopMenu
        .find(".demo-item, .banner, .wrapper-sub-collection, .wrapper-sub-product, .wrapper-sub-blog")
        .remove();

    /* target mobile container */

    const $mobileMenu = $("#wrapper-menu-navigation");

    $mobileMenu.empty();

    $desktopMenu.find("> li.menu-item").each(function (i, menuItem) {

        const $item = $(menuItem);
        const $mainLink = $item.find("> a.item-link");

        const text = $mainLink.clone().children().remove().end().text().trim();
        const linkHref = $mainLink.attr("href") || "#";

        const submenu = $item.find("> .sub-menu");

        const id = "dropdown-menu-" + i;

        /* NO SUBMENU */

        if (submenu.length === 0) {

            $mobileMenu.append(`
                <li class="nav-mb-item">
                    <a href="${linkHref}" class="mb-menu-link">
                        <span>${text}</span>
                    </a>
                </li>
            `);

            return;
        }

        /* MAIN MENU */

        const $li = $(`
            <li class="nav-mb-item">
                <div class="mb-menu-row">
                    <a href="${linkHref}" class="mb-menu-link">
                        <span>${text}</span>
                    </a>
                    <span class="btn-open-sub"
                          data-bs-toggle="collapse"
                          data-bs-target="#${id}">
                    </span>
                </div>

                <div id="${id}" class="collapse">
                    <ul class="sub-nav-menu"></ul>
                </div>
            </li>
        `);

        const $subNav = $li.find(".sub-nav-menu");
        
        /* SIMPLE MENU (Brands / Offers) */

        if (text.toLowerCase() === "brands" || text.toLowerCase() === "offers") {

            submenu.find("a").each(function () {

                const link = $(this).attr("href") || "#";
                const title = $(this).text().trim();

                if (title) {

                    $subNav.append(`
                        <li class="nav-mb-item">
                            <a href="${link}" class="mb-menu-link">
                                <span>${title}</span>
                            </a>
                        </li>
                    `);

                }

            });

            $mobileMenu.append($li);
            return;
        }

        /* CATEGORY LEVEL */

        submenu.find(".wrapper-sub-menu .mega-menu-item").each(function (j, cat) {

            const $cat = $(cat);

            const catTitle = $cat.find(".menu-heading").text().trim();
            const catLink = $cat.find(".menu-heading a").attr("href") || "#";

            const subId = id + "-sub-" + j;

            const $catItem = $(`
                <li class="nav-mb-item">
                    <div class="mb-menu-row">
                        <a href="${catLink}" class="mb-menu-link">
                            <span>${catTitle}</span>
                        </a>

                        <span class="btn-open-sub"
                              data-bs-toggle="collapse"
                              data-bs-target="#${subId}">
                        </span>
                    </div>

                    <div id="${subId}" class="collapse">
                        <ul class="sub-nav-menu"></ul>
                    </div>
                </li>
            `);

            const $subList = $catItem.find(".sub-nav-menu");

            $cat.find(".menu-list a").each(function () {

                const link = $(this).attr("href") || "#";
                const title = $(this).text().trim();

                if (title) {

                    $subList.append(`
                        <li>
                            <a href="${link}" class="sub-nav-link">
                                ${title}
                            </a>
                        </li>
                    `);

                }

            });

            $subNav.append($catItem);

        });

        $mobileMenu.append($li);

    });

};
</script>
<script>
$(document).click(function(e){
    if(!$(e.target).closest('.form-search').length){
        $('#searchResults').hide();
    }
});
</script>
<!-- Authentication Scripts (improved) -->
<script>
    (function () {
		
        // Helpers
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        // password regex: min 8, 1 uppercase, 1 lowercase, 1 digit, 1 special char
        const password = document.getElementById('password').value.trim();

		const passwordRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/;

		if (!passwordRegex.test(password)) {
			alert('Password must contain uppercase, lowercase, number and special character');
		}

        function clearNode(node) {
            if (!node) return;
            node.classList.add('d-none');
            node.innerHTML = '';
        }

        function showNode(node, html) {
            if (!node) return;
            node.innerHTML = html;
            node.classList.remove('d-none');
        }

        function mapServerErrors(errors) {
            // Accept both object {field: ['msg']} and array ['msg']
            if (!errors) return { summary: [], fields: {} };
            const result = { summary: [], fields: {} };
            if (Array.isArray(errors)) {
                result.summary = errors;
            } else {
                for (const key in errors) {
                    const val = errors[key];
                    if (Array.isArray(val)) {
                        result.fields[key] = val[0];
                    } else if (typeof val === 'string') {
                        result.fields[key] = val;
                    } else {
                        // fallback push to summary
                        result.summary.push(String(val));
                    }
                }
            }
            return result;
        }

        function setFieldErrorByName(form, fieldName, message) {
            if (!form) return;
            const el = form.querySelector(`[name="${fieldName}"]`);
            if (el) {
                el.classList.add('invalid-field');
                // show inline small message after field if not present
                let feedback = el.nextElementSibling;
                if (!feedback || !feedback.classList || !feedback.classList.contains('form-field-feedback')) {
                    feedback = document.createElement('div');
                    feedback.className = 'form-field-feedback text-danger small mt-1';
                    el.parentNode.insertBefore(feedback, el.nextSibling);
                }
                feedback.textContent = message;
            }
        }

        function clearFieldErrors(form) {
            if (!form) return;
            form.querySelectorAll('.invalid-field').forEach(el => el.classList.remove('invalid-field'));
            form.querySelectorAll('.form-field-feedback').forEach(el => el.remove());
        }

        async function postForm(form) {
            const url = form.action;
            // Use FormData for file/normal support
            const fd = new FormData(form);
            // Send as JSON only if you prefer, but FormData is okay for Laravel (it will work).
            const headers = {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            };
            const resp = await fetch(url, {
                method: 'POST',
                headers,
                body: fd
            });
            let json = {};
            try { json = await resp.json(); } catch (e) { json = {}; }
            return { ok: resp.ok, status: resp.status, json };
        }

        // Update auth area (after successful login/register)
        function updateAuthArea(username) {
            const authArea = document.getElementById('authArea');
            if (!authArea) return;
            authArea.innerHTML = `
                <div class="dropdown">
                    <a href="#" class="nav-icon-item dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="icon icon-user"></i>
                        <span class="text d-none d-xl-block">${username}</span>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="#">Profile</a></li>
                        <li><a class="dropdown-item" href="<?php echo e(route('wishlist')); ?>">Wishlist</a></li>
                        <li><a class="dropdown-item" href="<?php echo e(route('track')); ?>">Track Orders</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="<?php echo e(route('logout')); ?>" class="d-inline">
                                <input type="hidden" name="_token" value="${csrfToken}">
                                <button type="submit" class="dropdown-item">Logout</button>
                            </form>
                        </li>
                    </ul>
                </div>
            `;
        }

        // LOGIN
		
  

        const loginForm = document.getElementById('login-form');
        if (loginForm) {
            loginForm.addEventListener('submit', async function (e) {
                e.preventDefault();
                clearFieldErrors(loginForm);
                clearNode(document.getElementById('login-errors'));
                clearNode(document.getElementById('login-success'));

                const submitBtn = loginForm.querySelector('button[type="submit"]');
                const originalText = submitBtn ? submitBtn.textContent : 'Signing in...';

                // Basic client validation
                const email = loginForm.querySelector('input[name="email"]');
                const password = loginForm.querySelector('input[name="password"]');
                const errs = [];
                if (!email || !email.value || !/^\S+@\S+\.\S+$/.test(email.value)) errs.push('Valid email is required.');
                if (!password || !password.value) errs.push('Password is required.');
                if (errs.length) {
                    showNode(document.getElementById('login-errors'), '<ul class="mb-0"><li>' + errs.join('</li><li>') + '</li></ul>');
                    return;
                }

                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Signing in...';
                }

				const { ok, json } = await postForm(loginForm);

				if (ok && json && json.success) {
					showNode(document.getElementById('login-success'), json.message || 'Logged in successfully');

					const offEl = document.getElementById('login');
					const off = bootstrap.Offcanvas.getInstance(offEl) || new bootstrap.Offcanvas(offEl);
					off.hide();

					const username = json.username || (json.user && json.user.name) || '';
					if (username) updateAuthArea(username);
					setTimeout(() => {
							window.location.reload();
						}, 500);
					setTimeout(() => {
						if (json.redirect) {
							window.location.href = json.redirect;
						} else {
							window.location.reload();
						}
					}, 500);

    

                } else {
                    // parse errors
                    const errors = mapServerErrors(json && json.errors ? json.errors : (json && json.error ? json.error : null));
                    if (Object.keys(errors.fields || {}).length) {
                        for (const k in errors.fields) {
                            setFieldErrorByName(loginForm, k, errors.fields[k]);
                        }
                    }
                    if (errors.summary && errors.summary.length) {
                        showNode(document.getElementById('login-errors'), '<ul class="mb-0"><li>' + errors.summary.join('</li><li>') + '</li></ul>');
                    } else if (json && json.message) {
                        showNode(document.getElementById('login-errors'), '<div>' + json.message + '</div>');
                    } else {
                        showNode(document.getElementById('login-errors'), '<div>An error occurred. Please try again.</div>');
                    }
                }

    if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
    }

				
            });
        }

        // REGISTER
        const registerForm = document.getElementById('register-form');
        if (registerForm) {
            registerForm.addEventListener('submit', async function (e) {
                e.preventDefault();
                clearFieldErrors(registerForm);
                clearNode(document.getElementById('register-errors'));
                clearNode(document.getElementById('register-success'));

                // Fetch values
                const nameEl = registerForm.querySelector('input[name="name"]');
                const emailEl = registerForm.querySelector('input[name="email"]');
                const passEl = registerForm.querySelector('input[name="password"]');
                const passConfirmEl = registerForm.querySelector('input[name="password_confirmation"]');

                const clientErrors = [];
                if (!nameEl || !nameEl.value.trim()) clientErrors.push('Full name is required.');
                if (!emailEl || !emailEl.value || !/^\S+@\S+\.\S+$/.test(emailEl.value)) clientErrors.push('Valid email is required.');
                if (!passEl || !passwordRegex.test(passEl.value)) clientErrors.push('Password must be at least 8 characters, include uppercase, lowercase, number and special character.');
                if (passEl && passConfirmEl && passEl.value !== passConfirmEl.value) clientErrors.push('Passwords do not match.');

                if (clientErrors.length) {
                    showNode(document.getElementById('register-errors'), '<ul class="mb-0"><li>' + clientErrors.join('</li><li>') + '</li></ul>');
                    return;
                }

                const submitBtn = registerForm.querySelector('button[type="submit"]');
                const originalText = submitBtn ? submitBtn.textContent : 'Creating account...';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Creating account...';
                }

                const { ok, json } = await postForm(registerForm);

                if (ok && json && json.success) {
                    showNode(document.getElementById('register-success'), json.message || 'Account created successfully!');
                    registerForm.reset();

                    // Hide offcanvas
                    const offEl = document.getElementById('register');
                    const off = bootstrap.Offcanvas.getInstance(offEl) || new bootstrap.Offcanvas(offEl);
                    setTimeout(() => off.hide(), 800);

                    // Update auth area if server returned username
                    const username = json.username || (json.user && json.user.name);
                    if (username) updateAuthArea(username);
					     location.reload();

                } else {
                    const errors = mapServerErrors(json && json.errors ? json.errors : (json && json.error ? json.error : null));
                    if (Object.keys(errors.fields || {}).length) {
                        for (const k in errors.fields) {
                            setFieldErrorByName(registerForm, k, errors.fields[k]);
                        }
                    }
                    if (errors.summary && errors.summary.length) {
                        showNode(document.getElementById('register-errors'), '<ul class="mb-0"><li>' + errors.summary.join('</li><li>') + '</li></ul>');
                    } else if (json && json.message) {
                        showNode(document.getElementById('register-errors'), '<div>' + json.message + '</div>');
                    } else {
                        showNode(document.getElementById('register-errors'), '<div>An error occurred. Please try again.</div>');
                    }
                }

                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalText;
                }
            });
        }

        // Clear form errors when popup is closed
        const loginOffEl = document.getElementById('login');
        if (loginOffEl) {
            loginOffEl.addEventListener('hidden.bs.offcanvas', function () {
                clearFieldErrors(loginForm);
                clearNode(document.getElementById('login-errors'));
                clearNode(document.getElementById('login-success'));
                if (loginForm) loginForm.reset();
				    
            });
        }
        const registerOffEl = document.getElementById('register');
        if (registerOffEl) {
            registerOffEl.addEventListener('hidden.bs.offcanvas', function () {
                clearFieldErrors(registerForm);
                clearNode(document.getElementById('register-errors'));
                clearNode(document.getElementById('register-success'));
                if (registerForm) registerForm.reset();
				     
            });
        }
    })();
    </script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    
<!--=========password icon visible js open=============-->
<script>
document.addEventListener("click", function (e) {
    if (e.target.classList.contains("login_toggle_password")) {

        // toggle eye icon
        e.target.classList.toggle("bi-eye");
        e.target.classList.toggle("bi-eye-slash");

        // find input inside same parent
        let input = e.target.parentElement.querySelector("input");

        // toggle password visibility
        if (input.type === "password") {
            input.type = "text";
        } else {
            input.type = "password";
        }
    }
});
</script>

<script>
$('#liveSearch').on('keyup', function(){

    let query = $(this).val();

    if(query.length < 2){
        $('#searchResults').hide();
        return;
    }

    $.get("<?php echo e(route('global.search')); ?>", { q: query }, function(data){

        let html = '';

        // PRODUCTS
        if(data.products.length){
            html += `<div class="search-group-title">Products</div>`;
            data.products.forEach(item=>{
                html += `
                <a href="/product/${item.slug}" class="search-item">
                    ${item.name}
                </a>`;
            });
        }

        // CATEGORIES
        if(data.categories.length){
            html += `<div class="search-group-title">Categories</div>`;
            data.categories.forEach(item=>{
                html += `
                <a href="/products?category_id=${item.slug}" class="search-item">
                    ${item.name}
                </a>`;
            });
        }

        // PAGES
        if(data.pages.length){
            html += `<div class="search-group-title">Pages</div>`;
            data.pages.forEach(item=>{
                html += `
                <a href="/${item.slug}" class="search-item">
                    ${item.title}
                </a>`;
            });
        }

        // OFFERS
        if(data.offers.length){
            html += `<div class="search-group-title">Offers</div>`;
            data.offers.forEach(item=>{
                html += `
                <a href="/promotions/${item.slug}" class="search-item">
                    ${item.title}
                </a>`;
            });
        }
        // OFFERS
        if(data.colors.length){
            html += `<div class="search-group-title">Colors</div>`;
            data.colors.forEach(item=>{
                html += `
                <a href="/products?color=${item.name}" class="search-item">
                    ${item.name}
                </a>`;
            });
        }
        // OFFERS
        if(data.materials.length){
            html += `<div class="search-group-title">Materials</div>`;
            data.materials.forEach(item=>{
                html += `
                <a href="/products?material=${item}" class="search-item">
                    ${item}
                </a>`;
            });
        }

       

        $('#searchResults').html(html).show();

    });

});
</script>
<script>
$('#liveSearch1').on('keyup', function(){

    let query = $(this).val();

    if(query.length < 2){
        $('#searchResults1').hide();
        return;
    }

    $.get("<?php echo e(route('global.search')); ?>", { q: query }, function(data){

        let html = '';

        // PRODUCTS
        if(data.products.length){
            html += `<div class="search-group-title">Products</div>`;
            data.products.forEach(item=>{
                html += `
                <a href="/product/${item.slug}" class="search-item">
                    ${item.name}
                </a>`;
            });
        }

        // CATEGORIES
        if(data.categories.length){
            html += `<div class="search-group-title">Categories</div>`;
            data.categories.forEach(item=>{
                html += `
                <a href="/products?category_id=${item.slug}" class="search-item">
                    ${item.name}
                </a>`;
            });
        }

        // PAGES
        if(data.pages.length){
            html += `<div class="search-group-title">Pages</div>`;
            data.pages.forEach(item=>{
                html += `
                <a href="/${item.slug}" class="search-item">
                    ${item.title}
                </a>`;
            });
        }

        // OFFERS
        if(data.offers.length){
            html += `<div class="search-group-title">Offers</div>`;
            data.offers.forEach(item=>{
                html += `
                <a href="/promotions/${item.slug}" class="search-item">
                    ${item.title}
                </a>`;
            });
        }
        // OFFERS
        if(data.colors.length){
            html += `<div class="search-group-title">Colors</div>`;
            data.colors.forEach(item=>{
                html += `
                <a href="/products?color=${item.name}" class="search-item">
                    ${item.name}
                </a>`;
            });
        }
        // OFFERS
        if(data.materials.length){
            html += `<div class="search-group-title">Materials</div>`;
            data.materials.forEach(item=>{
                html += `
                <a href="/products?material=${item}" class="search-item">
                    ${item}
                </a>`;
            });
        }

       

        $('#searchResults1').html(html).show();

    });

});
</script>
<script>
$('#forgotPasswordForm').on('submit', function(e) {
    e.preventDefault();

    let form = $(this);
    let button = form.find('button[type="submit"]');

    button.prop('disabled', true).text('Sending...');

    $.ajax({
        url: "<?php echo e(route('password.email')); ?>",
        method: "POST",
        data: form.serialize(),
        success: function(response) {
            $('#responseMessage')
                .html('<div class="text-success">'+response.message+'</div>');

            form.trigger('reset');
        },
        error: function(xhr) {
            let message = xhr.responseJSON?.message ?? 'Something went wrong';

            $('#responseMessage')
                .html('<div class="text-danger">'+message+'</div>');
        },
        complete: function() {
            button.prop('disabled', false).text('Reset Password');
        }
    });
});
</script>
 <!--=========password icon visible js close=============-->
    
 <!--=========Loader js open=============-->
<script>
 document.getElementById("submit").addEventListener("click", function () {
    this.querySelector(".spinner").style.display = "inline-block";
});    
</script>
 <!--=========Loader js close=============-->
    
<?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH /home/blindsmarketco/production/resources/views/layouts/app.blade.php ENDPATH**/ ?>