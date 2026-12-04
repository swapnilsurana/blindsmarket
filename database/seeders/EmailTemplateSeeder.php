<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\EmailTemplate;

class EmailTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [

            /* =========================================
             * ORDER CONFIRMATION
             * ========================================= */
            [
                'key'   => 'order_confirmation',
                'name'  => 'Order Confirmation',
                'subject' => 'Your order #{{order_id}} has been confirmed',
                'body' => '
                    <p>Hello {{customer_name}},</p>

                    <p>Thank you for shopping with <strong>{{company_name}}</strong>.</p>

                    <p>Your order <strong>#{{order_id}}</strong> has been successfully placed.</p>

                    <p>If you have any questions, feel free to contact us.</p>

                    <br>

                    <p>
                        Regards,<br>
                        <strong>{{company_name}}</strong><br>
                        {{company_address}}
                    </p>

                    <p>
                        <a href="{{facebook}}">Facebook</a> |
                        <a href="{{instagram}}">Instagram</a>
                    </p>
                ',
                'is_active' => true,
            ],

            /* =========================================
             * PAYMENT CONFIRMATION
             * ========================================= */
            [
                'key'   => 'payment_confirmation',
                'name'  => 'Payment Confirmation',
                'subject' => 'Payment received for order #{{order_id}}',
                'body' => '
                    <p>Hello {{customer_name}},</p>

                    <p>We have successfully received your payment for order
                    <strong>#{{order_id}}</strong>.</p>

                    <p>Your order is now being processed.</p>

                    <br>

                    <p>
                        Thank you,<br>
                        <strong>{{company_name}}</strong><br>
                        {{company_address}}
                    </p>
                ',
                'is_active' => true,
            ],

            /* =========================================
             * CART ABANDONMENT
             * ========================================= */
            [
                'key'   => 'cart_abandonment',
                'name'  => 'Cart Abandonment',
                'subject' => 'You left something in your cart 🛒',
                'body' => '
                    <p>Hello {{customer_name}},</p>

                    <p>We noticed that you left some items in your cart.</p>

                    <p>Complete your purchase before they’re gone!</p>

                    <p>
                        <a href="{{cart_link}}" style="padding:10px 15px;background:#000;color:#fff;text-decoration:none;">
                            Return to Cart
                        </a>
                    </p>

                    <br>

                    <p>
                        <strong>{{company_name}}</strong><br>
                        {{company_address}}
                    </p>
                ',
                'is_active' => true,
            ],

            /* =========================================
             * CHECKOUT REMINDER
             * ========================================= */
            [
                'key'   => 'checkout_reminder',
                'name'  => 'Checkout Reminder',
                'subject' => 'Complete your checkout for order #{{order_id}}',
                'body' => '
                    <p>Hello {{customer_name}},</p>

                    <p>Your checkout is still pending for order
                    <strong>#{{order_id}}</strong>.</p>

                    <p>Please complete your payment to proceed.</p>

                    <br>

                    <p>
                        Thanks,<br>
                        <strong>{{company_name}}</strong>
                    </p>
                ',
                'is_active' => true,
            ],

            /* =========================================
             * FRAUD / VERIFICATION
             * ========================================= */
            [
                'key'   => 'fraud_verification',
                'name'  => 'Fraud / Verification',
                'subject' => 'Action required: Verify your order #{{order_id}}',
                'body' => '
                    <p>Hello {{customer_name}},</p>

                    <p>We need additional verification to process your order
                    <strong>#{{order_id}}</strong>.</p>

                    <p>Please contact our support team as soon as possible.</p>

                    <br>

                    <p>
                        Support Email: {{support_email}}<br>
                        <strong>{{company_name}}</strong>
                    </p>
                ',
                'is_active' => true,
            ],

            /* =========================================
             * ORDER CANCELLATION
             * ========================================= */
            [
                'key'   => 'order_cancellation',
                'name'  => 'Order Cancellation',
                'subject' => 'Your order #{{order_id}} has been cancelled',
                'body' => '
                    <p>Hello {{customer_name}},</p>

                    <p>We regret to inform you that your order
                    <strong>#{{order_id}}</strong> has been cancelled.</p>

                    <p>If you believe this is a mistake, please contact us.</p>

                    <br>

                    <p>
                        Regards,<br>
                        <strong>{{company_name}}</strong><br>
                        {{company_address}}
                    </p>
                ',
                'is_active' => true,
            ],
        ];

        foreach ($templates as $template) {
            EmailTemplate::updateOrCreate(
                ['key' => $template['key']],
                $template
            );
        }
    }
}
