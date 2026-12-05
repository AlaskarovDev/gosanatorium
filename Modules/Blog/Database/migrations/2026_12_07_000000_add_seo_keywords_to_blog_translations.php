<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Admin → Блог: «SEO Keywords» field (meta keywords) per translation. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('blog_translations') && !Schema::hasColumn('blog_translations', 'seo_keywords')) {
            Schema::table('blog_translations', function (Blueprint $table) {
                $table->text('seo_keywords')->nullable()->after('seo_description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('blog_translations', 'seo_keywords')) {
            Schema::table('blog_translations', function (Blueprint $table) {
                $table->dropColumn('seo_keywords');
            });
        }
    }
};
