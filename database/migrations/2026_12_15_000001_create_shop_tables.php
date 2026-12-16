<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
        });
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 40)->unique();
            $table->string('name', 120);
            $table->string('category', 60)->index();
            $table->text('description');
            $table->unsignedInteger('price');
            $table->unsignedInteger('stock');
            $table->string('illustration', 20)->default('mug');
            $table->string('image', 50)->nullable();
            $table->boolean('featured')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->uuid('checkout_token')->unique();
            $table->string('customer_name', 100);
            $table->string('customer_email', 160);
            $table->string('phone', 40);
            $table->string('address', 240)->default('');
            $table->string('city', 100)->default('');
            $table->string('postal_code', 20)->default('');
            $table->string('delivery', 12);
            $table->string('status', 12)->default('NEW')->index();
            $table->unsignedBigInteger('subtotal');
            $table->unsignedInteger('shipping');
            $table->unsignedBigInteger('total');
            $table->timestamps();
            $table->index(['user_id', 'id']);
        });
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('product_name', 120);
            $table->string('sku', 40);
            $table->unsignedInteger('price');
            $table->unsignedSmallInteger('quantity');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('products');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_admin'));
    }
};
