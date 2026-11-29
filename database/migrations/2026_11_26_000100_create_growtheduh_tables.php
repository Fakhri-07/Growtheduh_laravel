<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * GROWTHEDUH content schema (MySQL).
 *
 * A professional profile & information website — deliberately NO booking,
 * payment, diagnosis or counselling-record tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
        });

        // Single-row site settings (id = 1).
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('brand_name', 80)->default('GROWTHEDUH');
            $table->string('tagline', 200)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('whatsapp_number', 20)->nullable();
            $table->string('whatsapp_message', 500)->nullable();
            $table->string('email')->nullable();
            $table->string('instagram_url')->nullable();
            $table->string('tiktok_url')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->text('address')->nullable();
            $table->string('maps_url')->nullable();
            $table->text('business_hours')->nullable();
            $table->string('hero_headline', 200)->nullable();
            $table->string('hero_description', 600)->nullable();
            $table->text('about_intro')->nullable();
            $table->text('brand_story')->nullable();
            $table->text('vision')->nullable();
            $table->text('mission')->nullable();
            $table->text('values_text')->nullable();
            $table->string('footer_description', 400)->nullable();
            $table->text('emergency_info')->nullable();
            $table->timestamps();
        });

        // The featured row is the main professional profile.
        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('full_name', 120);
            $table->string('professional_title', 160)->nullable();
            $table->string('portrait_path')->nullable();
            $table->string('short_bio', 400)->nullable();
            $table->text('biography')->nullable();
            $table->text('education')->nullable();
            $table->text('experience')->nullable();
            $table->text('specializations')->nullable();
            $table->text('qualifications')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->string('profile_url')->nullable();
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_published', 'sort_order']);
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title', 120);
            $table->string('summary', 400);
            $table->text('description')->nullable();
            $table->text('items')->nullable();
            $table->string('icon', 40)->nullable();
            $table->string('image_path')->nullable();
            $table->string('whatsapp_message', 500)->nullable();
            $table->string('price_info', 500)->nullable();
            $table->string('duration_info', 500)->nullable();
            $table->string('location_info', 500)->nullable();
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_published', 'sort_order']);
        });

        Schema::create('article_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('slug')->unique();
            $table->string('description', 400)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title', 200);
            $table->string('excerpt', 400)->nullable();
            $table->longText('content');
            $table->string('featured_image_path')->nullable();
            $table->string('featured_image_alt', 200)->nullable();
            $table->foreignId('author_id')->nullable()->constrained('team_members')->nullOnDelete();
            $table->string('author_name', 120)->nullable();
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->boolean('is_featured')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->string('seo_title', 120)->nullable();
            $table->string('seo_description', 300)->nullable();
            $table->timestamps();
            $table->index(['status', 'published_at']);
        });

        Schema::create('article_article_category', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('article_category_id')->constrained()->cascadeOnDelete();
            $table->primary(['article_id', 'article_category_id']);
        });

        // Public submissions always start as "pending".
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('display_name', 60);
            $table->unsignedTinyInteger('rating');
            $table->text('content');
            $table->string('service_category', 120)->nullable();
            $table->boolean('claims_client')->default(false);
            $table->boolean('consent_publication')->default(false);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->boolean('is_verified')->default(false);
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question', 300);
            $table->text('answer');
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_published', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('testimonials');
        Schema::dropIfExists('article_article_category');
        Schema::dropIfExists('articles');
        Schema::dropIfExists('article_categories');
        Schema::dropIfExists('services');
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('site_settings');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_admin'));
    }
};
