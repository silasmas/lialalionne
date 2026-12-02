<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  /**
   * Crée la table des témoignages clients (site et réseaux sociaux).
   */
  public function up(): void
  {
    Schema::create('testimonials', function (Blueprint $table) {
      $table->id();
      $table->string('author_name');
      $table->string('author_role')->nullable();
      $table->text('content');
      $table->string('source')->default('site');
      $table->string('source_url', 500)->nullable();
      $table->string('avatar_path')->nullable();
      $table->string('image_path')->nullable();
      $table->unsignedInteger('sort_order')->default(0);
      $table->boolean('is_active')->default(true);
      $table->timestamps();
    });
  }

  /**
   * Supprime la table des témoignages.
   */
  public function down(): void
  {
    Schema::dropIfExists('testimonials');
  }
};
