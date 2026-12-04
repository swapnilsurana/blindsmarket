<?php $__env->startSection('content'); ?>

<nav class="dsdsd" aria-label="breadcrumb">
    <div class="container">
        <ol class="breadcrumb custom-breadcrumb">
            <li class="breadcrumb-item"><a href="<?php echo e(url('/')); ?>">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page"><span>Cart</span></li>
        </ol>
    </div>
</nav>

<!-- Cart Section -->
<div class="cart_details_page_sec flat-spacing-2 mt_15">
    <div class="container">
        <div class="cart_heading_and_quantity">
        <a href="<?php echo e(route('home')); ?>"><i class="bi bi-arrow-left"></i>&nbsp;Continue Shopping</a>
        <h3>Your Basket <span>(<?php echo e(cart_count()); ?> items)</span></h3>
        </div>
        <div class="row">
            <div class="col-xl-8">
                <div class="tf-page-cart-main">
                        <table class="table-page-cart">
                           <!--<thead>
                                <tr>
                                    <th class="text-start">Items</th>
                                    <th>Item Price</th>
                                    <th>Quantity</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>-->
                            <tbody>
                                <?php $__empty_1 = true; $__currentLoopData = $cartItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <?php
                                        $product = $item->product;
                                        $price = $item->custom_price ?? $product->price;
                                        $total = $price * $item->quantity;
                                        $custom = $item->custom_attributes;
                                    ?>

                                    <tr class="tf-cart-item" data-id="<?php echo e($item->id); ?>">
                                        <td class="tf-cart-item_product">
                                            <a href="<?php echo e(route('product.detail', $product->slug)); ?>" class="img-box">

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
                                            </a>
                                            <div class="cart-info">
                                                <a href="<?php echo e(route('product.detail', $product->slug)); ?>" class="name text-md link fw-medium">
                                                    <?php echo e($product->name); ?>

                                                </a>
                                                
                                              <?php if(!empty($custom) && is_array($custom)): ?>
    <div class="text-sm text-muted">
        <?php $__currentLoopData = $custom; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

            
            <?php if($key === 'Selected Options' && is_array($value)): ?>
                <?php $__currentLoopData = $value; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $optionName => $optionData): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div>
                        <span><?php echo e($optionName); ?> :</span>
                        <?php echo e($optionData['value'] ?? ''); ?>

                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

            
            <?php elseif(is_array($value)): ?>
                <div>
                    <span><?php echo e(ucfirst($key)); ?> :</span>
                    <?php echo e(implode(', ', $value)); ?>

                </div>

            
            <?php else: ?>
                <div>
                    <span><?php echo e(ucfirst($key)); ?> :</span>
                    <?php echo e($value); ?>

                </div>
            <?php endif; ?>

        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
<?php endif; ?>


                                               
                                            </div>
                                        </td>
                                        
                                        <td class="tf-cart-item_total">
                                            <div class="tf-cart-item_price">
                                             <span class="cart-price price-on-sale text-md fw-medium">
                                                £<?php echo e(number_format($price, 2)); ?>

                                            </span>
                                            </div>
                                        </td>
                                        <td class="cart_item_inc_remv text-center">
                                        <div class="wg-quantity">
                                        <span class="btn-quantity1 btn-decrease1" data-id="<?php echo e($item->id); ?>">-</span>
                                        <input class="quantity-product" type="text" name="qty" value="<?php echo e($item->quantity); ?>" >
                                        <span class="btn-quantity1 btn-increase1" data-id="<?php echo e($item->id); ?>">+</span>
                                        </div>
                                         <span class="remove-cart link text-danger remove-item" title="Delete" data-id="<?php echo e($item->id); ?>"><i class="bi bi-trash3"></i>&nbsp;Remove</span>
                                        </td>
                                        <td class="tf-cart-item_total">
                                            <div class="cart_price_and_total_p">
                                           <span class="cart-total text-md fw-medium">£<?php echo e(number_format($total, 2)); ?></span>
                                            </div>
                                        </td>
                                         
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-5">
                                            Your cart is empty.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>

                        <div class="box-ip-discounts mt-4">
                            <div class="discount-ip ">    
							<form action="<?php echo e(route('apply.coupon')); ?>" method="POST">
                              <?php echo csrf_field(); ?>
                                <div class="row">
                                <div class="col-xl-8 col-lg-8 col-md-8 col-sm-8 col-9 padding_right">
                                    <input class="value-discount form-control" type="text" name="code" placeholder="Discount code">
                                </div>
                                <div class="col-xl-4 col-lg-4 col-md-4 col-sm-4 col-3 padding_left">
                                    <button type="submit" class="tf-btn">Apply</button>
                                </div>
                                </div>
                              </form>

                            </div>
                        </div>
                </div>
            </div>
<div class="col-xl-4">
    <div class="tf-page-cart-sidebar">
	<?php if(count($cartItems) >= 1): ?>
        <form action="<?php echo e(route('checkout')); ?>" class="cart-box checkout-cart-box">
            
            <div class="Summary_hea">
                <h4>Order Summary</h4>
            </div>

            <div class="table-responsive">
                <table class="table table-striped order-summary-table">

                    
                    <tr class="item_total">
                        <td>Items Total  (<?php echo e(cart_count()); ?> items)</td>
                        <td><span id="cartTotal">£ <?php echo e(number_format($cartTotal, 2)); ?></span></td>
                    </tr>

                  
					<?php if(!empty($offers) && $offers->count() > 0): ?>

						<?php $__currentLoopData = $offers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $offer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

							<tr class="offerRow"> 
								<td>
									Offer Applied:
									<strong><?php echo e($offer->title); ?></strong>

									<?php if(session('active_offer_id') == $offer->id): ?>
										<form action="<?php echo e(url('/cart/remove-offer')); ?>" method="POST" style="display:inline;">
											<?php echo csrf_field(); ?>
											<button type="submit" class="btn btn-sm btn-link text-danger p-0 ms-2">
												Remove
											</button>
										</form>
									<?php endif; ?>
								</td>

								<td class="text-danger">
									<span class="offers_list">
										- £<?php echo e(number_format($offerDiscount, 2)); ?>

									</span>
								</td>
							</tr>

						<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
					<?php else: ?>
						<tr id="offerRow" class="offerRow" style="display:none;">
						<td>
							Offer Applied:
							<strong id="offerTitle"></strong>
						</td>

						<td class="text-danger">
							<span class="offers_list"></span>
						</td>
					</tr>
					<?php endif; ?>

                    
                    <?php if($couponDiscount > 0): ?>
                        <tr id="couponRow">
                            <td>
                                Coupon Applied: 
                                <strong id="couponCode"><?php echo e(session('coupon.code')); ?></strong>
                            </td>
                            <td class="text-danger">
                                <span class="coupon_list">- £<?php echo e(number_format($couponDiscount, 2)); ?></span>
                            </td>
                        </tr>
				
                    <?php endif; ?>
					
                 

                    
					<tr class="fw-bold">
                        <td>Sub Total </td>
                        <td>
                           <span id="finalTotal"> £ <?php echo e(number_format($finalTotal, 2)); ?></span>
                        </td>
                    </tr>
					   <tr>
                        <td>Shipping (Standard Delivery - Fixed)</td>
                        <td><span id="shipping_charge">£ <?php echo e(number_format($shippingCharge, 2)); ?></span></td>
                    </tr>
                    <tr id="priorityRow" <?php if(! $prioritySelected): ?> style="display:none;" <?php endif; ?>>
                        <td>Priority Service</td>
                        <td><span id="priority_fee">£ <?php echo e(number_format($priorityFee, 2)); ?></span></td>
                    </tr>
                    <tr>
                        <td>VAT (<?php echo e($vatPercent); ?>%)</td>
                        <td><span id="vat_amount">£ <?php echo e(number_format($vatAmount, 2)); ?></span></td>
                    </tr>

                    
                    <tr class="fw-bold">
                        <td>Total incl. VAT</td>
                        <td>
                           <span id="grandTotal"> £ <?php echo e(number_format($grandTotal, 2)); ?></span>
                        </td>
                    </tr>

                </table>
            </div>
            <div class="priority-service-box mb-3">
                <?php if($priorityValidation['eligible']): ?>
                    <label class="d-flex gap-2 align-items-start">
                        <input type="checkbox" id="priority_service" <?php if($prioritySelected): echo 'checked'; endif; ?>>
                        <span>
                            <strong>Priority Service</strong><br>
                            <small><?php echo e($priorityValidation['message']); ?> Order before <?php echo e($priorityValidation['cutoffTime']); ?> for accelerated dispatch. Additional charge: £<?php echo e(number_format($priorityValidation['priorityFee'], 2)); ?>.</small>
                        </span>
                    </label>
                    <small id="priority_message" class="text-success d-block mt-1">Estimated dispatch: <?php echo e($priorityValidation['dispatchLabel']); ?></small>
                <?php else: ?>
                    <div class="text-muted">
                        <strong>Priority Service unavailable</strong><br>
                        <small id="priority_message"><?php echo e($priorityValidation['reason']); ?></small>
                    </div>
                <?php endif; ?>
            </div>

			<div class="notes text-left"><h5>Almost there — please double-check your order details.</h5>

			<p>Confirm your measurements and selections to ensure everything is correct before checkout. Need help? Contact us at <a href="mailto:<?php echo e(site_settings()->contact_email); ?>"><?php echo e(site_settings()->contact_email); ?></a> or <a href="tel:<?php echo e(site_settings()->contact_phone); ?>"><?php echo e(site_settings()->contact_phone); ?></a>.</p>

                </div>
            <div class="checkout-btn mt-3">
                <a href="<?php echo e(route('checkout')); ?>" class="tf-btn btn-dark2 animate-btn">
                    Checkout
                </a>
            </div>

        </form>
		<?php endif; ?>
    </div>
</div>
        </div>
    </div>
</div>
<div id="qtyModal" class="qty-modal">
    <div class="qty-modal-content">
        <p id="qtyModalMessage"></p>
        <button type="button" class="tf-btn btn-dark2 animate-btn" id="qtyModalClose">OK</button>
    </div>
</div>
<style>
.order-summary-table {
    width: 100%;
    table-layout: auto;
    margin-bottom: 0;
}

.order-summary-table td {
    vertical-align: middle;
}

.order-summary-table td:first-child {
    min-width: 0;
}

.order-summary-table td:last-child {
    width: 1%;
    min-width: 88px;
    padding-left: 16px;
    text-align: right;
    white-space: nowrap;
}

.order-summary-table td:last-child span {
    display: inline-block;
    white-space: nowrap;
}

.qty-modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.5);
    justify-content: center;
    align-items: center;
    z-index: 9999;
}

.qty-modal-content {
    background: #fff;
    padding: 20px 30px;
    border-radius: 8px;
    text-align: center;
    min-width: 300px;
}

</style>

<script>
function showQtyModal(message) {
    document.getElementById('qtyModalMessage').textContent = message;
    document.getElementById('qtyModal').style.display = 'flex';
}

document.getElementById('qtyModalClose').addEventListener('click', function () {
    document.getElementById('qtyModal').style.display = 'none';
});
document.addEventListener('DOMContentLoaded', function () {

    // === Remove from cart ===
    document.querySelectorAll('.remove-item').forEach(btn => {
        btn.addEventListener('click', function () {
            const id = this.dataset.id;
            const row = this.closest('tr');

            fetch(`cart/remove/${id}`, {
                method: 'POST', // ✅ use POST instead of DELETE
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ _method: 'DELETE' }) // ✅ Laravel method spoofing
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    row.remove();
                    updateCartTotal();
					    location.reload();

                } else {
                    console.error('Remove failed:', data);
                }
            })
            .catch(err => console.error('Error removing item:', err));
        });
    });

    // === Quantity change (increase / decrease) ===
   if (!window.quantityListenerAttached) {
	   //console.count("BTN CLICKED");

    window.quantityListenerAttached = true;

    document.addEventListener('click', function (e) {

        const btn = e.target.closest('.btn-quantity1');
        if (!btn) return;

        const id = btn.dataset.id;
        const row = btn.closest('tr');
        const input = row.querySelector('.quantity-product');
        let qty = parseInt(input.value) || 1;
		//alert(qty);

        if (btn.classList.contains('btn-increase1')) {
			if (qty >= 200) {
				showQtyModal('Maximum quantity allowed is 200');
				qty = 200;
			} else {
				qty++;
			}
		} else if (btn.classList.contains('btn-decrease1')) {
					qty = Math.max(1, qty - 1);
				} 

        input.value = qty;

        fetch(`/cart/update/${id}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({ quantity: qty })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                input.value = data.updated_quantity ?? qty;
                row.querySelector('.cart-total').textContent = '£' + data.item_total.toFixed(2);
                document.querySelector('#cartTotal').textContent = '£' + data.cart_total.toFixed(2);
                document.querySelector('#grandTotal').textContent = '£' + data.grandTotal.toFixed(2);
                document.querySelector('#finalTotal').textContent = '£' + data.finalTotal.toFixed(2);
                document.querySelector('#vat_amount').textContent = '£' + data.vatAmount.toFixed(2);
                document.querySelector('#shipping_charge').textContent = '£' + data.shipping_charge.toFixed(2);
                updatePrioritySummary(data.priority_selected, data.priority_fee, data.priority_validation);
				
                let offerRow = document.getElementById('offerRow');
				let offerCell = document.querySelector('.offers_list');
			
				let offerTitle = document.getElementById('offerTitle');

				if (data.offer_discount > 0 && data.offer_title) {

					// ✅ Show row
					offerRow.style.display = 'block';

					// ✅ Update discount
					offerCell.textContent = '- £' + parseFloat(data.offer_discount).toFixed(2);

					// ✅ Update title
					offerTitle.textContent = data.offer_title;

				} else {

					// ❌ Hide row if no offer
					offerRow.style.display = 'none';
				}
				let existingCouponRow = document.getElementById('couponRow');

				if (data.coupon_discount > 0) {

					if (existingCouponRow) {
						// ✅ UPDATE existing row
						existingCouponRow.querySelector('.coupon_list').textContent =
							'- £' + parseFloat(data.coupon_discount).toFixed(2);

						existingCouponRow.querySelector('#couponCode').textContent =
							data.coupon_code;

					} else {
						// ✅ CREATE new row
						const summaryTable = document.querySelector('.order-summary table');

						const tr = document.createElement('tr');
						tr.id = 'couponRow';

						tr.innerHTML = `
							<td>
								Coupon Applied:
								<strong id="couponCode">${data.coupon_code}</strong>
							</td>
							<td class="text-danger">
								<span class="coupon_list">
									- £${parseFloat(data.coupon_discount).toFixed(2)}
								</span>
							</td>
						`;

						summaryTable.appendChild(tr);
					}

				} else {
					// ❌ REMOVE if no coupon
					if (existingCouponRow) {
						existingCouponRow.remove();
					}
				}
            }
        })
        .catch(err => console.error('Error updating quantity:', err));
    });
}

});

    // === Helper to recalc cart total ===
    function updateCartTotal() {
        let total = 0;
        document.querySelectorAll('.cart-total').forEach(el => {
            total += parseFloat(el.textContent.replace('£', '')) || 0;
        });
        document.querySelector('#cartTotal').textContent = '£' + total.toFixed(2);
    }

    const priorityCheckbox = document.getElementById('priority_service');
    if (priorityCheckbox) {
        priorityCheckbox.addEventListener('change', function () {
            fetch("<?php echo e(route('priority.toggle')); ?>", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ priority_service: this.checked })
            })
            .then(res => res.json())
            .then(data => {
                updatePrioritySummary(data.selected, data.validation.priorityFee, data.validation);
                location.reload();
            })
            .catch(err => console.error('Error updating priority service:', err));
        });
    }

    function updatePrioritySummary(selected, fee, validation) {
        const row = document.getElementById('priorityRow');
        const feeEl = document.getElementById('priority_fee');
        const messageEl = document.getElementById('priority_message');

        if (row) {
            row.style.display = selected ? '' : 'none';
        }

        if (feeEl) {
            feeEl.textContent = '£ ' + parseFloat(fee || 0).toFixed(2);
        }

        if (messageEl && validation) {
            messageEl.textContent = validation.eligible
                ? 'Estimated dispatch: ' + validation.dispatchLabel
                : validation.reason;
        }
    }
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/blindsmarketco/production/resources/views/pages/cart.blade.php ENDPATH**/ ?>