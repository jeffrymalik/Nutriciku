<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('pelanggan')->index();
            $t->string('phone', 20)->nullable();
            $t->boolean('is_active')->default(true);
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->json('value');
            $t->timestamps();
        });

        Schema::create('terms_versions', function (Blueprint $t) {
            $t->id();
            $t->string('version')->unique();
            $t->longText('terms_body');
            $t->longText('privacy_body');
            $t->timestamp('published_at')->nullable()->index();
            $t->timestamps();
        });

        Schema::create('terms_acceptances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('terms_version_id')->constrained()->restrictOnDelete();
            $t->timestamp('accepted_at')->useCurrent();
            $t->unique(['user_id', 'terms_version_id']);
        });

        Schema::create('zones', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('city')->nullable();
            $t->unsignedInteger('fee');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('addresses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('zone_id')->constrained()->restrictOnDelete();
            $t->string('label', 50);
            $t->string('recipient');
            $t->string('phone', 20);
            $t->text('detail');
            $t->string('notes')->nullable();
            $t->boolean('is_default')->default(false);
            $t->timestamps();
        });

        foreach (['categories', 'diet_types', 'allergens'] as $name) {
            Schema::create($name, function (Blueprint $t) {
                $t->id();
                $t->string('name');
                $t->string('slug')->unique();
                $t->timestamps();
            });
        }

        Schema::create('preferences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('diet_type_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedSmallInteger('calorie_target')->nullable();
            $t->json('disliked')->nullable();
            $t->timestamps();
        });

        Schema::create('allergen_user', function (Blueprint $t) {
            $t->foreignId('allergen_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->primary(['allergen_id', 'user_id']);
        });

        Schema::create('menus', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained()->restrictOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('description');
            $t->string('image')->nullable();
            $t->unsignedInteger('price');
            $t->json('ingredients')->nullable();
            $t->unsignedSmallInteger('calories')->nullable();
            $t->decimal('protein', 6, 1)->nullable();
            $t->decimal('carbs', 6, 1)->nullable();
            $t->decimal('fat', 6, 1)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('allergen_menu', function (Blueprint $t) {
            $t->foreignId('allergen_id')->constrained()->restrictOnDelete();
            $t->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $t->primary(['allergen_id', 'menu_id']);
        });

        Schema::create('diet_type_menu', function (Blueprint $t) {
            $t->foreignId('diet_type_id')->constrained()->cascadeOnDelete();
            $t->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $t->primary(['diet_type_id', 'menu_id']);
        });

        Schema::create('menu_schedules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->unsignedInteger('quota')->nullable();
            $t->unsignedInteger('reserved')->default(0);
            $t->timestamps();
            $t->unique(['date', 'menu_id']);
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('type', 20)->default('satuan')->index();
            $t->string('status', 30)->index();
            $t->unsignedInteger('subtotal');
            $t->unsignedInteger('shipping_total');
            $t->unsignedInteger('total');
            $t->timestamp('expires_at')->nullable()->index();
            $t->timestamp('paid_at')->nullable()->index();
            $t->timestamp('cancelled_at')->nullable();
            $t->string('cancel_reason')->nullable();
            $t->string('refund_status', 20)->nullable()->index();
            $t->string('refund_note')->nullable();
            $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('provider', 20);
            $t->string('reference')->unique();
            $t->string('status', 30)->default('pending');
            $t->string('method')->nullable();
            $t->unsignedInteger('amount');
            $t->string('snap_token')->nullable();
            $t->text('redirect_url')->nullable();
            $t->json('payload')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });

        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('description')->nullable();
            $t->unsignedSmallInteger('days');
            $t->unsignedInteger('price');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // Alamat disalin agar perubahan buku alamat tidak mengubah transaksi.
        $address = function (Blueprint $t) {
            $t->foreignId('zone_id')->nullable()->constrained()->nullOnDelete();
            $t->string('zone_name');
            $t->string('recipient');
            $t->string('phone', 20);
            $t->text('address');
            $t->string('address_notes')->nullable();
            $t->unsignedInteger('shipping_fee');
        };

        Schema::create('subscriptions', function (Blueprint $t) use ($address) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('plan_id')->constrained()->restrictOnDelete();
            $t->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $t->string('plan_name');
            $t->unsignedSmallInteger('days_total');
            $t->unsignedInteger('price');
            $t->date('start_date');
            $t->string('slot', 20);
            $t->string('status', 30)->index();
            $address($t);
            $t->timestamps();
        });

        Schema::create('deliveries', function (Blueprint $t) use ($address) {
            $t->id();
            $t->string('code', 40)->unique();
            $t->foreignId('order_id')->constrained()->restrictOnDelete();
            $t->foreignId('subscription_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('courier_id')->nullable()->constrained('users')->nullOnDelete();
            $t->date('date');
            $t->string('slot', 20);
            $t->string('status', 30);
            $address($t);
            $t->string('courier_note')->nullable();
            $t->timestamps();
            $t->index(['date', 'slot', 'status']);
        });

        Schema::create('delivery_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('delivery_id')->constrained()->cascadeOnDelete();
            $t->foreignId('menu_id')->constrained()->restrictOnDelete();
            $t->string('menu_name');
            $t->unsignedInteger('price');
            $t->unsignedSmallInteger('qty');
        });

        Schema::create('delivery_status_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('delivery_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status', 30);
            $t->string('note')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('subscription_days', function (Blueprint $t) {
            $t->id();
            $t->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->foreignId('menu_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('delivery_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status', 30)->default('terjadwal');
            $t->boolean('auto_selected')->default(false);
            $t->timestamps();
            $t->unique(['subscription_id', 'date']);
            $t->index(['status', 'date']);
        });

        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $t->foreignId('delivery_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('rating');
            $t->text('comment')->nullable();
            $t->boolean('is_hidden')->default(false);
            $t->timestamps();
            $t->unique(['delivery_id', 'menu_id']);
        });
    }

    public function down(): void
    {
        foreach (['reviews', 'subscription_days', 'delivery_status_logs', 'delivery_items', 'deliveries', 'subscriptions', 'plans', 'payments', 'orders', 'menu_schedules', 'diet_type_menu', 'allergen_menu', 'menus', 'allergen_user', 'preferences', 'allergens', 'diet_types', 'categories', 'addresses', 'zones', 'terms_acceptances', 'terms_versions', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'phone', 'is_active']));
    }
};
