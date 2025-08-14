<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | 1. MASTER DATA
        |--------------------------------------------------------------------------
        */
        Schema::create('plant_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('scientific_name', 150)->nullable();
            $table->integer('days_to_harvest')->default(30);
            $table->decimal('optimal_ph_min', 3, 1)->default(5.5);
            $table->decimal('optimal_ph_max', 3, 1)->default(6.5);
            $table->integer('optimal_temp_min')->default(20);
            $table->integer('optimal_temp_max')->default(25);
            $table->string('nutrient_type', 50)->nullable();
            $table->text('description')->nullable();
            $table->string('image_url', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('growing_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->enum('location_type', ['indoor', 'outdoor', 'greenhouse'])->default('indoor');
            $table->integer('capacity')->default(20);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | 2. MONITORING PRODUKSI
        |--------------------------------------------------------------------------
        */
        Schema::create('planting_batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_code', 50)->unique();
            $table->foreignId('plant_type_id')->constrained('plant_types');
            $table->foreignId('location_id')->constrained('growing_locations');
            $table->date('planting_date');
            $table->date('estimated_harvest_date');
            $table->date('actual_harvest_date')->nullable();
            $table->integer('quantity_planted');
            $table->string('media_type', 100)->nullable();
            $table->decimal('initial_ph', 3, 1)->nullable();
            $table->integer('initial_nutrient_ppm')->nullable();
            $table->enum('status', ['planted', 'growing', 'ready_harvest', 'harvested', 'failed'])->default('planted');
            $table->text('notes')->nullable();
            $table->string('initial_photo', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('monitoring_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('planting_batches');
            $table->date('log_date');
            $table->decimal('ph_level', 3, 1)->nullable();
            $table->integer('nutrient_ppm')->nullable();
            $table->decimal('water_temp', 4, 1)->nullable();
            $table->decimal('air_temp', 4, 1)->nullable();
            $table->decimal('humidity', 3, 1)->nullable();
            $table->text('notes')->nullable();
            $table->string('photo', 255)->nullable();
            $table->string('logged_by', 100)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['batch_id', 'log_date']);
        });

        Schema::create('maintenance_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('planting_batches');
            $table->enum('task_type', ['check_ph', 'change_nutrient', 'harvest', 'general_check']);
            $table->date('scheduled_date');
            $table->boolean('is_completed')->default(false);
            $table->dateTime('completed_date')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('reminder_sent')->default(false);
            $table->timestamps();
        });

        Schema::create('harvests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('planting_batches');
            $table->date('harvest_date');
            $table->decimal('weight_kg', 6, 2);
            $table->enum('quality_grade', ['A', 'B', 'C'])->default('A');
            $table->decimal('selling_price', 10, 2)->nullable();
            $table->decimal('total_value', 12, 2)->storedAs('weight_kg * selling_price');
            $table->text('notes')->nullable();
            $table->string('photo', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        /*
        |--------------------------------------------------------------------------
        | 3. SISTEM PENJUALAN
        |--------------------------------------------------------------------------
        */
        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plant_type_id')->constrained('plant_types');
            $table->foreignId('category_id')->nullable()->constrained('product_categories');
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->decimal('price_per_kg', 10, 2);
            $table->decimal('min_order_kg', 4, 2)->default(0.5);
            $table->decimal('stock_kg', 6, 2)->default(0);
            $table->string('unit', 20)->default('kg');
            $table->string('image_url', 255)->nullable();
            $table->boolean('is_available')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->string('seo_slug', 150)->unique()->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('email', 150)->nullable();
            $table->string('phone', 20);
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->enum('customer_type', ['individual', 'restaurant', 'retail'])->default('individual');
            $table->enum('preferred_delivery_day', ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'])->nullable();
            $table->text('notes')->nullable();
            $table->integer('total_orders')->default(0);
            $table->decimal('total_spent', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('subscription_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->enum('frequency', ['weekly', 'biweekly', 'monthly'])->default('weekly');
            $table->decimal('price', 10, 2);
            $table->decimal('discount_percent', 3, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('subscription_package_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('subscription_packages')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products');
            $table->decimal('quantity_kg', 4, 2);
        });

        Schema::create('customer_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('package_id')->constrained('subscription_packages');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->date('next_delivery_date')->nullable();
            $table->enum('status', ['active', 'paused', 'cancelled'])->default('active');
            $table->text('delivery_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 50)->unique();
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('subscription_id')->nullable()->constrained('customer_subscriptions');
            $table->dateTime('order_date')->useCurrent();
            $table->date('delivery_date')->nullable();
            $table->enum('status', ['pending', 'confirmed', 'preparing', 'ready', 'delivered', 'cancelled'])->default('pending');
            $table->enum('payment_method', ['cod', 'transfer', 'ewallet'])->default('cod');
            $table->enum('payment_status', ['pending', 'paid', 'failed'])->default('pending');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('delivery_fee', 8, 2)->default(0);
            $table->decimal('discount', 8, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->text('delivery_address')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products');
            $table->decimal('quantity_kg', 4, 2);
            $table->decimal('unit_price', 10, 2);
            $table->decimal('total_price', 12, 2)->storedAs('quantity_kg * unit_price');
            $table->string('notes', 255)->nullable();
        });

        /*
        |--------------------------------------------------------------------------
        | 4. SISTEM NOTIFIKASI
        |--------------------------------------------------------------------------
        */
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['whatsapp', 'email', 'sms']);
            $table->string('recipient', 150);
            $table->string('subject', 255)->nullable();
            $table->text('message');
            $table->enum('status', ['sent', 'failed', 'pending'])->default('pending');
            $table->dateTime('sent_at')->nullable();
            $table->json('response_data')->nullable();
            $table->string('related_table', 50)->nullable();
            $table->integer('related_id')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        /*
        |--------------------------------------------------------------------------
        | 5. KONFIGURASI SISTEM
        |--------------------------------------------------------------------------
        */
        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key', 100)->unique();
            $table->text('setting_value')->nullable();
            $table->string('description', 255)->nullable();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username', 50)->unique();
            $table->string('email', 150)->unique();
            $table->string('password', 255);
            $table->string('full_name', 150);
            $table->enum('role', ['admin', 'operator', 'viewer'])->default('operator');
            $table->string('phone', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('last_login')->nullable();
            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | 6. IOT (OPSIONAL)
        |--------------------------------------------------------------------------
        */
        Schema::create('sensor_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained('growing_locations');
            $table->enum('sensor_type', ['ph', 'temperature', 'humidity', 'light', 'water_level']);
            $table->decimal('value', 6, 2);
            $table->string('unit', 10);
            $table->dateTime('reading_time')->useCurrent();
            $table->string('device_id', 50)->nullable();
            $table->index(['location_id', 'sensor_type', 'reading_time'], 'idx_location_type_time');
        });

        /*
        |--------------------------------------------------------------------------
        | INDEXES
        |--------------------------------------------------------------------------
        */
        DB::statement("CREATE INDEX idx_batch_status ON planting_batches(status)");
        DB::statement("CREATE INDEX idx_order_status ON orders(status)");
        DB::statement("CREATE INDEX idx_customer_phone ON customers(phone)");
        DB::statement("CREATE INDEX idx_harvest_date ON harvests(harvest_date)");
        DB::statement("CREATE INDEX idx_monitoring_date ON monitoring_logs(log_date)");
        DB::statement("CREATE INDEX idx_planting_harvest_date ON planting_batches(estimated_harvest_date)");

        /*
        |--------------------------------------------------------------------------
        | VIEWS
        |--------------------------------------------------------------------------
        */
        DB::statement("
            CREATE VIEW v_active_plantings AS
            SELECT
                pb.id,
                pb.batch_code,
                pt.name as plant_name,
                gl.name as location_name,
                pb.planting_date,
                pb.estimated_harvest_date,
                DATEDIFF(pb.estimated_harvest_date, CURDATE()) as days_to_harvest,
                pb.quantity_planted,
                pb.status
            FROM planting_batches pb
            JOIN plant_types pt ON pb.plant_type_id = pt.id
            JOIN growing_locations gl ON pb.location_id = gl.id
            WHERE pb.status IN ('planted', 'growing', 'ready_harvest')
        ");

        DB::statement("
            CREATE VIEW v_product_stock AS
            SELECT
                p.id,
                p.name,
                p.stock_kg,
                COALESCE(SUM(h.weight_kg), 0) as total_harvested,
                COALESCE(SUM(oi.quantity_kg), 0) as total_sold,
                (COALESCE(SUM(h.weight_kg), 0) - COALESCE(SUM(oi.quantity_kg), 0)) as calculated_stock
            FROM products p
            LEFT JOIN plant_types pt ON p.plant_type_id = pt.id
            LEFT JOIN planting_batches pb ON pt.id = pb.plant_type_id
            LEFT JOIN harvests h ON pb.id = h.batch_id
            LEFT JOIN order_items oi ON p.id = oi.product_id
            LEFT JOIN orders o ON oi.order_id = o.id AND o.status = 'delivered'
            GROUP BY p.id
        ");

        /*
        |--------------------------------------------------------------------------
        | SAMPLE DATA
        |--------------------------------------------------------------------------
        */
        DB::table('plant_types')->insert([
            ['name' => 'Kangkung', 'scientific_name' => 'Ipomoea aquatica', 'days_to_harvest' => 25, 'optimal_ph_min' => 5.5, 'optimal_ph_max' => 6.0],
            ['name' => 'Sawi Hijau', 'scientific_name' => 'Brassica juncea', 'days_to_harvest' => 30, 'optimal_ph_min' => 6.0, 'optimal_ph_max' => 6.5],
            ['name' => 'Pakcoy', 'scientific_name' => 'Brassica rapa chinensis', 'days_to_harvest' => 35, 'optimal_ph_min' => 5.8, 'optimal_ph_max' => 6.2],
            ['name' => 'Selada', 'scientific_name' => 'Lactuca sativa', 'days_to_harvest' => 40, 'optimal_ph_min' => 5.5, 'optimal_ph_max' => 6.0],
            ['name' => 'Bayam', 'scientific_name' => 'Amaranthus spp', 'days_to_harvest' => 28, 'optimal_ph_min' => 6.0, 'optimal_ph_max' => 7.0],
        ]);

        DB::table('growing_locations')->insert([
            ['name' => 'Rak A (Indoor)', 'location_type' => 'indoor', 'capacity' => 30],
            ['name' => 'Rak B (Indoor)', 'location_type' => 'indoor', 'capacity' => 30],
            ['name' => 'Greenhouse 1', 'location_type' => 'greenhouse', 'capacity' => 50],
            ['name' => 'Area Outdoor', 'location_type' => 'outdoor', 'capacity' => 20],
        ]);

        DB::table('product_categories')->insert([
            ['name' => 'Sayuran Daun', 'description' => 'Sayuran berdaun hijau segar'],
            ['name' => 'Sayuran Premium', 'description' => 'Sayuran kualitas premium'],
            ['name' => 'Paket Hemat', 'description' => 'Paket bundling dengan harga hemat'],
        ]);

        DB::table('app_settings')->insert([
            ['setting_key' => 'company_name', 'setting_value' => 'Kebun Hidroponik Saya', 'description' => 'Nama perusahaan'],
            ['setting_key' => 'whatsapp_api_token', 'setting_value' => '', 'description' => 'Token API WhatsApp'],
            ['setting_key' => 'default_delivery_fee', 'setting_value' => '5000', 'description' => 'Biaya kirim default'],
            ['setting_key' => 'min_order_amount', 'setting_value' => '25000', 'description' => 'Minimum order amount'],
            ['setting_key' => 'notification_phone', 'setting_value' => '08123456789', 'description' => 'Nomor WA untuk notifikasi'],
        ]);
    }

    public function down(): void
    {
        DB::statement("DROP VIEW IF EXISTS v_active_plantings");
        DB::statement("DROP VIEW IF EXISTS v_product_stock");

        Schema::dropIfExists('sensor_readings');
        Schema::dropIfExists('users');
        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('notification_logs');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('customer_subscriptions');
        Schema::dropIfExists('subscription_package_items');
        Schema::dropIfExists('subscription_packages');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('products');
        Schema::dropIfExists('product_categories');
        Schema::dropIfExists('harvests');
        Schema::dropIfExists('maintenance_schedules');
        Schema::dropIfExists('monitoring_logs');
        Schema::dropIfExists('planting_batches');
        Schema::dropIfExists('growing_locations');
        Schema::dropIfExists('plant_types');
    }
};
