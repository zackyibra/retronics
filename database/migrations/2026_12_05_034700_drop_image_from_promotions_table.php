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
        if (Schema::hasColumn('promotions', 'image')) {
            Schema::table('promotions', function (Blueprint $table): void {
                $table->dropColumn('image');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('promotions', 'image')) {
            Schema::table('promotions', function (Blueprint $table): void {
                $table->string('image')->nullable()->after('category_id');
            });
        }
    }
};
