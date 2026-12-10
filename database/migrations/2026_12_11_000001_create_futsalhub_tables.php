<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('setting_key', 80)->primary();
            $table->string('setting_value', 255);
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('auth_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->dateTime('expires_at');
            $table->dateTime('last_used_at')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index('expires_at');
        });

        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->text('description')->nullable();
            $table->string('address', 255);
            $table->string('city', 80);
            $table->string('phone', 30)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('cover_image_url', 500)->nullable();
            $table->enum('approval_status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->string('rejection_reason', 500)->nullable();
            $table->decimal('commission_rate', 5, 2)->nullable();
            $table->timestamps();

            $table->index('approval_status');
            $table->index('city');
        });

        Schema::create('courts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->enum('court_type', ['indoor', 'outdoor'])->default('indoor');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();

            $table->unique(['venue_id', 'name']);
            $table->index('status');
        });

        Schema::create('operating_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week')->comment('0 = Sunday, 6 = Saturday');
            $table->time('opens_at');
            $table->time('closes_at');
            $table->boolean('is_closed')->default(false);

            $table->unique(['venue_id', 'day_of_week']);
        });

        Schema::create('pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('court_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80)->default('Standard');
            $table->time('start_time');
            $table->time('end_time');
            $table->decimal('hourly_rate', 10, 2);
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['court_id', 'start_time', 'end_time']);
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('venue_id')->constrained()->restrictOnDelete();
            $table->foreignId('court_id')->constrained()->restrictOnDelete();
            $table->date('booking_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('duration_minutes');
            $table->decimal('hourly_rate', 10, 2)->default(0);
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->enum('status', ['pending', 'confirmed', 'cancelled', 'completed', 'expired'])->default('pending');
            $table->decimal('commission_rate', 5, 2)->default(0);
            $table->decimal('commission_amount', 10, 2)->default(0);
            $table->decimal('venue_net_amount', 10, 2)->default(0);
            $table->enum('commission_status', ['pending', 'earned', 'reversed'])->default('pending');
            $table->dateTime('expires_at')->nullable();
            $table->string('notes', 500)->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'booking_date']);
            $table->index(['venue_id', 'booking_date']);
            $table->index(['court_id', 'booking_date']);
            $table->index('status');
            $table->index(['status', 'expires_at']);
        });

        // One row per 30-minute slot. The composite primary key is the database-level
        // guarantee that two active bookings can never occupy the same court slot.
        Schema::create('booking_slots', function (Blueprint $table) {
            $table->foreignId('court_id')->constrained()->cascadeOnDelete();
            $table->date('booking_date');
            $table->time('slot_start');
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();

            $table->primary(['court_id', 'booking_date', 'slot_start']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->enum('gateway', ['esewa', 'khalti', 'mock']);
            $table->decimal('amount', 10, 2);
            $table->enum('status', ['initiated', 'success', 'failed', 'cancelled', 'refunded'])->default('initiated');
            $table->string('provider_reference', 120)->nullable()->unique();
            $table->longText('provider_payload')->nullable();
            $table->dateTime('verified_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('booking_slots');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('pricing_rules');
        Schema::dropIfExists('operating_hours');
        Schema::dropIfExists('courts');
        Schema::dropIfExists('venues');
        Schema::dropIfExists('auth_tokens');
        Schema::dropIfExists('settings');
    }
};
