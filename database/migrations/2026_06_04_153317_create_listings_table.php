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
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->enum('property_type', ['Studio', 'Apartment', 'House', 'Villa']);
            $table->string('location_city');
            $table->string('location_district');
            $table->decimal('price_per_night', 10, 2);
            $table->integer('beds');
            $table->integer('baths');
            $table->float('rating')->default(0.0);
            $table->integer('review_count')->default(0);
            $table->string('thumbnail_url')->nullable();
            $table->json('amenities')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};
