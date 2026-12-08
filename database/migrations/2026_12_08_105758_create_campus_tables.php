<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campus_sections', function (Blueprint $table) {
            $table->id();
            $table->string('youtube_url')->nullable();
            $table->string('image')->nullable();
            $table->string('badge')->nullable();
            $table->string('badge_bn')->nullable();
            $table->string('title')->nullable();
            $table->string('title_bn')->nullable();
            $table->text('description')->nullable();
            $table->text('description_bn')->nullable();
            $table->timestamps();
        });

        Schema::create('campus_facilities', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('title_bn')->nullable();
            $table->string('image');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $defaults = [
            ['Smart Classrooms', 'স্মার্ট শ্রেণিকক্ষ', 'classroom'],
            ['Science Labs', 'বিজ্ঞান ল্যাব', 'lab'],
            ['Library', 'গ্রন্থাগার', 'library'],
            ['Sports Complex', 'ক্রীড়া কমপ্লেক্স', 'sports'],
        ];
        foreach ($defaults as $order => [$title, $titleBn, $image]) {
            DB::table('campus_facilities')->insert([
                'title' => $title, 'title_bn' => $titleBn, 'image' => "images/landing/{$image}.jpg",
                'sort_order' => $order, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('campus_facilities');
        Schema::dropIfExists('campus_sections');
    }
};
