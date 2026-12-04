<div class="footer_bottom_box">
<div class="container">
 <div class="row">
<div class="col-xl-6">
    <div class="footer_copywrite">
    <p><?php echo e(site_settings()->copyright_text); ?></p>
    </div>
</div> 
<div class="col-xl-6">
    <div class="footer_copy_right">
     <p><?php echo e(site_settings()->powered_by_text); ?> <a href="https://elevateaitech.com/" target="_blank"><img src="<?php echo e(asset('storage/' . site_settings()->powered_by_logo)); ?>" loading="lazy"></a></p>
    </div>
</div>
</div>
</div>
</div>
				
				
<style>
.fi.dark .footer_bottom_box{background-color: #1b1718;}
.fi.dark .footer_bottom_box .container{border-top: 1px solid #2e2e2e;}
.footer_bottom_box{
position: relative;
bottom: 0;
background-color: #fff;
z-index: 99;
}
.footer_bottom_box .container{
    border-top: 1px solid #9f9f9f;
    padding: 20px 0;
}
.footer_copy_right p {
    display: flex;
    align-items: center;
    margin-bottom: 0;
    justify-content: end;
    font-weight: 400;
}.footer_copy_right p a {
    margin-bottom: 0px;
    padding-left: 7px;
}
.footer-container a {
    color: #fff;
    text-decoration: none;
    display: block;
    margin-bottom: 8px;
    transition: color 0.3s ease;
}
.container{
    max-width: 90%;
    margin-left: auto;
    margin-right: auto;
}
.row{
display: flex;
flex-wrap: wrap;
align-items: center;
}
.col-xl-6{
max-width: 50%;
flex: 50%;
position: relative;
}
.footer_copy_right p {
    display: flex;
    align-items: center;
    margin-bottom: 0;
    justify-content: end;
    font-weight: 400;
}
.footer_copy_right p a {
    margin-bottom: 0px;
    padding-left: 7px;
    text-decoration: none;
    display: block;
    transition: color 0.3s ease;
}
.footer_copy_right img {
    width: 50px;
}
.footer_copywrite p {
    margin-bottom: 0px;
    font-size: 14px;
    font-weight: 300;
}
</style><?php /**PATH /home/blindsmarketco/production/resources/views/filament/footer.blade.php ENDPATH**/ ?>