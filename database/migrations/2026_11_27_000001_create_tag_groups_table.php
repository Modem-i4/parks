<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tag_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('public')->default(false);
            $table->timestamps();
        });

        $now = now();
        $firstGroupId = DB::table('tag_groups')->insertGetId([
            'name' => 'Якісні показники',
            'public' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('tag_groups')->insert([
            'name' => 'Особливості',
            'public' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        Schema::table('tags', function (Blueprint $table) {
            $table->foreignId('tag_group_id')->nullable()->constrained()->restrictOnDelete();
        });

        DB::table('tags')->update(['tag_group_id' => $firstGroupId]);

        Schema::table('tags', function (Blueprint $table) {
            $table->unsignedBigInteger('tag_group_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('tags', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tag_group_id');
        });
        Schema::dropIfExists('tag_groups');
    }
};
