<?php

namespace Database\Seeders;

use App\Models\EmailTemplate;
use Illuminate\Database\Seeder;

class EmailTemplateSeeder extends Seeder
{
    /**
     * Canonical email template definitions used by both seeder and upgrade migration.
     *
     * @return array<int, array{key: string, name: string, subject: string, body: string, is_active: bool}>
     */
    public static function definitions(): array
    {
        return [
            /* =========================================
             * ORDER CONFIRMATION
             * ========================================= */
            [
                'key' => 'order_confirmation',
                'name' => 'Order Confirmation',
                'subject' => 'Order Confirmed: {{order_number}} | {{company_name}}',
                'body' => '
                    <div style="font-family:Arial,Helvetica,sans-serif;max-width:640px;margin:0 auto;color:#111827;line-height:1.6;">
                        <h2 style="margin:0 0 12px;font-size:20px;">Thank you for your order, {{customer_name}}!</h2>
                        <p>Your order <strong>{{order_number}}</strong> (Order ID #{{order_id}}) placed on <strong>{{order_date}}</strong> has been confirmed and sent for processing.</p>

                        {{order_summary}}

                        <p style="margin:20px 0;">
                            <a href="{{track_url}}" style="display:inline-block;padding:12px 20px;background:#111827;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:bold;margin-right:10px;">
                                Track Your Order
                            </a>
                            <a href="{{order_url}}" style="display:inline-block;padding:12px 20px;background:#ffffff;color:#111827;text-decoration:none;border:1px solid #111827;border-radius:6px;font-weight:bold;">
                                View in Your Account
                            </a>
                        </p>

                        <p style="font-size:13px;color:#4b5563;">
                            Need to request a measurement change or have a question? Contact us at
                            <a href="mailto:{{support_email}}">{{support_email}}</a>
                            (quoting <strong>{{order_number}}</strong>).
                        </p>

                        <p style="margin-top:20px;">
                            Regards,<br>
                            <strong>{{company_name}}</strong><br>
                            {{company_address}}
                        </p>
                    </div>
                ',
                'is_active' => true,
            ],

            /* =========================================
             * PAYMENT CONFIRMATION
             * ========================================= */
            [
                'key' => 'payment_confirmation',
                'name' => 'Payment Confirmation',
                'subject' => 'Payment Receipt for {{order_number}} ({{order_total_formatted}}) | {{company_name}}',
                'body' => '
                    <div style="font-family:Arial,Helvetica,sans-serif;max-width:640px;margin:0 auto;color:#111827;line-height:1.6;">
                        <h2 style="margin:0 0 12px;font-size:20px;">Payment Received</h2>
                        <p>Hello {{customer_name}},</p>
                        <p>
                            We have successfully received your payment of <strong>{{order_total_formatted}}</strong>
                            for order <strong>{{order_number}}</strong> (Order ID #{{order_id}}) via <strong>{{payment_method}}</strong>.
                        </p>
                        <p style="font-size:13px;color:#4b5563;margin:8px 0 16px;">
                            Payment Reference: <strong>{{payment_reference}}</strong>
                        </p>

                        {{order_summary}}

                        <p style="margin:20px 0;">
                            <a href="{{track_url}}" style="display:inline-block;padding:12px 20px;background:#111827;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:bold;margin-right:10px;">
                                Track Your Order
                            </a>
                            <a href="{{order_url}}" style="display:inline-block;padding:12px 20px;background:#ffffff;color:#111827;text-decoration:none;border:1px solid #111827;border-radius:6px;font-weight:bold;">
                                View Order Receipt
                            </a>
                        </p>

                        <p style="font-size:13px;color:#4b5563;">
                            If you have any billing or order questions, contact us at
                            <a href="mailto:{{support_email}}">{{support_email}}</a>
                            quoting <strong>{{order_number}}</strong>.
                        </p>

                        <p style="margin-top:20px;">
                            Thank you,<br>
                            <strong>{{company_name}}</strong><br>
                            {{company_address}}
                        </p>
                    </div>
                ',
                'is_active' => true,
            ],

            /* =========================================
             * CART ABANDONMENT
             * ========================================= */
            [
                'key' => 'cart_abandonment',
                'name' => 'Cart Abandonment',
                'subject' => 'You left custom blinds in your {{company_name}} cart',
                'body' => '
                    <div style="font-family:Arial,Helvetica,sans-serif;max-width:640px;margin:0 auto;color:#111827;line-height:1.6;">
                        <h2 style="margin:0 0 12px;font-size:20px;">Your cart is waiting</h2>
                        <p>Hello {{customer_name}},</p>
                        <p>We saved the made-to-measure items you configured in your <strong>{{company_name}}</strong> cart so you don&rsquo;t have to re-enter your measurements:</p>

                        {{cart_items_html}}

                        <p style="margin:20px 0;">
                            <a href="{{cart_link}}" style="display:inline-block;padding:12px 20px;background:#111827;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:bold;">
                                Return to Your Cart
                            </a>
                        </p>

                        <p style="font-size:13px;color:#4b5563;">
                            Need advice on measurements or fabrics? Email us at <a href="mailto:{{support_email}}">{{support_email}}</a>.
                        </p>

                        <p style="margin-top:20px;">
                            <strong>{{company_name}}</strong><br>
                            {{company_address}}
                        </p>
                    </div>
                ',
                'is_active' => true,
            ],

            /* =========================================
             * CHECKOUT REMINDER
             * ========================================= */
            [
                'key' => 'checkout_reminder',
                'name' => 'Checkout Reminder',
                'subject' => 'Complete your checkout for Order {{order_number}} | {{company_name}}',
                'body' => '
                    <div style="font-family:Arial,Helvetica,sans-serif;max-width:640px;margin:0 auto;color:#111827;line-height:1.6;">
                        <h2 style="margin:0 0 12px;font-size:20px;">Complete Your Order {{order_number}}</h2>
                        <p>Hello {{customer_name}},</p>
                        <p>Your checkout for order <strong>{{order_number}}</strong> ({{order_total_formatted}}) is still pending payment.</p>

                        {{order_summary}}

                        <p style="margin:20px 0;">
                            <a href="{{track_url}}" style="display:inline-block;padding:12px 20px;background:#111827;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:bold;">
                                View Order Status
                            </a>
                        </p>

                        <p style="font-size:13px;color:#4b5563;">
                            Questions? Contact <a href="mailto:{{support_email}}">{{support_email}}</a> quoting <strong>{{order_number}}</strong>.
                        </p>

                        <p style="margin-top:20px;">
                            Thanks,<br>
                            <strong>{{company_name}}</strong><br>
                            {{company_address}}
                        </p>
                    </div>
                ',
                'is_active' => true,
            ],

            /* =========================================
             * FRAUD / VERIFICATION
             * ========================================= */
            [
                'key' => 'fraud_verification',
                'name' => 'Fraud / Verification',
                'subject' => 'Action Required: Verify Your Order {{order_number}} | {{company_name}}',
                'body' => '
                    <div style="font-family:Arial,Helvetica,sans-serif;max-width:640px;margin:0 auto;color:#111827;line-height:1.6;">
                        <h2 style="margin:0 0 12px;font-size:20px;">Verification Needed for Order {{order_number}}</h2>
                        <p>Hello {{customer_name}},</p>
                        <p>We need quick additional verification before we can release order <strong>{{order_number}}</strong> (placed {{order_date}}) into production.</p>

                        {{order_summary}}

                        <p>Please reply to this email or contact our support team at <a href="mailto:{{support_email}}">{{support_email}}</a> quoting <strong>{{order_number}}</strong>.</p>

                        <p style="margin:20px 0;">
                            <a href="{{track_url}}" style="display:inline-block;padding:12px 20px;background:#111827;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:bold;">
                                View Order Status
                            </a>
                        </p>

                        <p style="margin-top:20px;">
                            <strong>{{company_name}}</strong><br>
                            {{company_address}}
                        </p>
                    </div>
                ',
                'is_active' => true,
            ],

            /* =========================================
             * ORDER CANCELLATION
             * ========================================= */
            [
                'key' => 'order_cancellation',
                'name' => 'Order Cancellation',
                'subject' => 'Order Cancelled: {{order_number}} | {{company_name}}',
                'body' => '
                    <div style="font-family:Arial,Helvetica,sans-serif;max-width:640px;margin:0 auto;color:#111827;line-height:1.6;">
                        <h2 style="margin:0 0 12px;font-size:20px;">Order {{order_number}} Has Been Cancelled</h2>
                        <p>Hello {{customer_name}},</p>
                        <p>This confirms that your order <strong>{{order_number}}</strong> (placed {{order_date}}) has been cancelled.</p>

                        {{order_summary}}

                        <p style="margin:20px 0;">
                            <a href="{{track_url}}" style="display:inline-block;padding:12px 20px;background:#111827;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:bold;">
                                View Order Details
                            </a>
                        </p>

                        <p style="font-size:13px;color:#4b5563;">
                            If you believe this was in error or need help placing a new order, contact us at
                            <a href="mailto:{{support_email}}">{{support_email}}</a> quoting <strong>{{order_number}}</strong>.
                        </p>

                        <p style="margin-top:20px;">
                            Regards,<br>
                            <strong>{{company_name}}</strong><br>
                            {{company_address}}
                        </p>
                    </div>
                ',
                'is_active' => true,
            ],
        ];
    }

    public function run(): void
    {
        foreach (self::definitions() as $template) {
            EmailTemplate::updateOrCreate(
                ['key' => $template['key']],
                $template
            );
        }
    }
}
