<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_settings', function (Blueprint $table) {
            $table->id();
            foreach (['name', 'name_bn', 'short_name', 'tagline', 'motto', 'phone', 'email', 'address', 'address_bn', 'facebook', 'youtube', 'linkedin', 'logo'] as $column) {
                $table->string($column)->nullable();
            }
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_settings');
    }
};
