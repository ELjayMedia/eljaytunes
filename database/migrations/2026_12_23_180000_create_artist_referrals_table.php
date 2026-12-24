<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// TUNES-27: which artist's link brought each listener to EljayTunes.
return new class extends Migration {
    public function up(): void
    {
        Schema::create('artist_referrals', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('artist_id')->index();
            // a listener is credited to one artist only, the first link they used
            $table->unsignedInteger('user_id')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('artist_referrals');
    }
};
