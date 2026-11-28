<?php

use App\Support\SlugCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slug_redirects', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 32);
            $table->string('old_slug');
            $table->string('new_slug');
            $table->timestamps();
            $table->unique(['kind', 'old_slug']);
        });

        app(SlugCatalog::class)->rewriteExisting();
    }

    public function down(): void
    {
        Schema::dropIfExists('slug_redirects');
    }
};
