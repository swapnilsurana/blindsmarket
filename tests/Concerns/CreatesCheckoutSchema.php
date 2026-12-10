<?php

namespace Tests\Concerns;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

trait CreatesCheckoutSchema
{
    protected function setUpCheckoutSchema(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach ([
            'failed_jobs',
            'jobs',
            'settings',
            'site_settings',
            'email_templates',
            'priority_settings',
            'offer_usages',
            'coupon_usages',
            'coupons',
            'offers',
            'order_items',
            'orders',
            'customer_addresses',
            'cart_sessions',
            'carts',
            'option_values',
            'option_types',
            'price_tables',
            'category_tag',
            'product_tag',
            'tags',
            'products',
            'categories',
            'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('phone')->nullable();
            $table->string('profile_image')->nullable();
            $table->string('role')->nullable();
            $table->boolean('is_admin')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('image')->nullable();
            $table->string('icon')->nullable();
            $table->string('heading')->nullable();
            $table->string('sub_heading')->nullable();
            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();
            $table->boolean('active')->default(true);
            $table->boolean('status')->default(true);
            $table->string('markup_type')->nullable();
            $table->decimal('markup_value', 10, 2)->nullable();
            $table->boolean('priority_enabled')->default(true);
            $table->integer('priority_max_qty')->default(10);
            $table->string('priority_group_name')->nullable();
            $table->timestamps();
        });

        Schema::create('category_tag', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('tag_id');
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('brand_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->decimal('sale_price', 10, 2)->nullable();
            $table->string('price_group', 20)->nullable();
            $table->integer('stock')->default(0);
            $table->string('sku')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('primary_image')->nullable();
            $table->string('secondary_image')->nullable();
            $table->string('blind_type_code')->nullable();
            $table->string('fabric_code')->nullable();
            $table->boolean('use_custom_markup')->default(false);
            $table->string('markup_type')->nullable();
            $table->decimal('markup_value', 10, 2)->nullable();
            $table->boolean('priority_override')->default(false);
            $table->boolean('priority_enabled')->default(true);
            $table->integer('priority_max_qty')->nullable();
            $table->timestamps();
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('product_tag', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('tag_id');
        });

        Schema::create('price_tables', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->string('price_group', 20);
            $table->integer('width')->nullable();
            $table->integer('drop')->nullable();
            $table->decimal('price', 10, 2);
            $table->string('unit', 10)->default('mm');
            $table->string('fabric_type', 100)->nullable();
            $table->string('control_type', 100)->nullable();
            $table->string('system_type', 100)->nullable();
            $table->string('code', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('option_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->string('name');
            $table->string('type')->nullable();
            $table->boolean('show_on_product_detail')->default(true);
            $table->boolean('show_image')->default(false);
            $table->boolean('can_be_updated')->default(false);
            $table->timestamps();
        });

        Schema::create('option_values', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('option_type_id');
            $table->string('value');
            $table->boolean('is_default')->default(false);
            $table->boolean('show_in_options')->default(true);
            $table->string('fabric_code')->nullable();
            $table->timestamps();
        });

        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('session_id')->nullable();
            $table->unsignedBigInteger('product_id');
            $table->integer('quantity')->default(1);
            $table->decimal('custom_price', 10, 2)->nullable();
            $table->json('custom_attributes')->nullable();
            $table->timestamps();
        });

        Schema::create('cart_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('session_id')->nullable();
            $table->string('email')->nullable();
            $table->timestamp('last_activity')->nullable();
            $table->boolean('abandoned_mail_sent')->default(false);
            $table->boolean('recovered')->default(false);
            $table->timestamps();
        });

        Schema::create('customer_addresses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('country')->nullable();
            $table->string('address');
            $table->string('apartment')->nullable();
            $table->string('city');
            $table->string('state')->nullable();
            $table->string('zipcode')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('order_number')->unique();
            $table->decimal('subtotal', 10, 2);
            $table->decimal('vat_percent', 5, 2)->default(20);
            $table->decimal('vat_amount', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->decimal('shipping', 10, 2)->default(0);
            $table->decimal('grand_total', 10, 2);
            $table->boolean('priority_service')->default(false);
            $table->decimal('priority_fee', 10, 2)->default(0);
            $table->date('priority_dispatch_date')->nullable();
            $table->boolean('priority_cutoff_met')->nullable();
            $table->string('payment_status')->default('pending');
            $table->string('payment_method')->nullable();
            $table->string('stripe_payment_id')->nullable();
            $table->string('coupon_code')->nullable();
            $table->decimal('offer_discount', 10, 2)->default(0);
            $table->text('offer_id')->nullable();
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->string('decora_status')->nullable();
            $table->string('decora_xml_file')->nullable();
            $table->string('decora_order_no')->nullable();
            $table->timestamp('decora_sent_at')->nullable();
            $table->timestamp('decora_acknowledged_at')->nullable();
            $table->text('decora_error')->nullable();
            $table->timestamps();
        });

        Schema::create('decora_order_acknowledgements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->string('remote_file_name')->unique();
            $table->string('local_path');
            $table->string('decora_order_no')->nullable()->index();
            $table->string('customer_order_no')->nullable()->index();
            $table->string('customer_reference')->nullable()->index();
            $table->date('order_date')->nullable();
            $table->date('required_date')->nullable();
            $table->decimal('nett_total', 10, 2)->nullable();
            $table->decimal('vat_total', 10, 2)->nullable();
            $table->decimal('gross_total', 10, 2)->nullable();
            $table->json('header_attributes')->nullable();
            $table->json('details')->nullable();
            $table->timestamp('downloaded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id');
            $table->integer('quantity')->default(1);
            $table->decimal('price', 10, 2);
            $table->text('custom_attribute')->nullable();
            $table->timestamps();
        });

        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('type')->default('percentage');
            $table->decimal('value', 10, 2)->default(0);
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('brand_id')->nullable();
            $table->json('applicable_products')->nullable();
            $table->json('applicable_categories')->nullable();
            $table->decimal('min_order_value', 10, 2)->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('image')->nullable();
            $table->boolean('email_notification')->default(false);
            $table->boolean('auto_apply')->default(false);
            $table->integer('usage_limit')->nullable();
            $table->integer('usage_limit_per_user')->nullable();
            $table->string('applicability')->default('cart');
            $table->integer('priority')->default(1);
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('type')->default('percentage');
            $table->decimal('value', 10, 2)->default(0);
            $table->decimal('minimum_order_amount', 10, 2)->nullable();
            $table->decimal('maximum_discount_amount', 10, 2)->nullable();
            $table->integer('usage_limit')->nullable();
            $table->integer('used_count')->default(0);
            $table->integer('usage_per_user')->nullable();
            $table->boolean('first_time_user_only')->default(false);
            $table->json('applicable_products')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('coupon_usages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('coupon_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('order_id');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('offer_usages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('offer_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('priority_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(true);
            $table->decimal('fee', 10, 2)->default(19.95);
            $table->string('cutoff_time')->default('11:00:00');
            $table->boolean('countdown_enabled')->default(true);
            $table->text('postcode_exclusions')->nullable();
            $table->string('dispatch_message')->nullable();
            $table->boolean('supplier_priority_enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('email_templates', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name')->nullable();
            $table->string('subject');
            $table->text('body');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->string('copyright_text')->nullable();
            $table->string('powered_by_text')->nullable();
            $table->string('powered_by_logo')->nullable();
            $table->timestamps();
        });

        Schema::create('jobs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });

        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });

        Schema::enableForeignKeyConstraints();
    }

    protected function setUpLayoutSchema(): void
    {
        Schema::dropIfExists('brands');
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->string('image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::dropIfExists('home_sections');
        Schema::create('home_sections', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->json('content')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('site_settings', function (Blueprint $table) {
            foreach ([
                'favicon',
                'company_logo',
                'footer_logo',
                'company_address',
                'facebook_url',
                'instagram_url',
                'twitter_url',
                'linkedin_url',
            ] as $column) {
                if (!Schema::hasColumn('site_settings', $column)) {
                    $table->string($column)->nullable();
                }
            }
        });

        if (\Illuminate\Support\Facades\DB::table('site_settings')->count() === 0) {
            \Illuminate\Support\Facades\DB::table('site_settings')->insert([
                'contact_email' => 'info@blindsmarket.co.uk',
                'contact_phone' => '020 0000 0000',
                'company_address' => 'London, UK',
                'copyright_text' => 'Blinds Market',
            ]);
        }

        cache()->forget('site_settings');
    }
}
