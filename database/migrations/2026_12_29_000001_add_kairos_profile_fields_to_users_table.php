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
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_verified')->default(false)->after('password');
            $table->timestamp('verified_at')->nullable()->after('is_verified');
            $table->string('bio', 500)->nullable()->after('verified_at');
            $table->string('avatar_url')->nullable()->after('bio');
            $table->string('intent', 32)->nullable()->after('avatar_url');
            $table->json('interests')->nullable()->after('intent');
            $table->json('social_links')->nullable()->after('interests');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'is_verified',
                'verified_at',
                'bio',
                'avatar_url',
                'intent',
                'interests',
                'social_links',
            ]);
        });
    }
};
