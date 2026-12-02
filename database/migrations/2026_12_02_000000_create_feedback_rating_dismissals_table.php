<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Checked first, like the migrations before it: safe to re-run after a half-finished deploy.
        if (Schema::hasTable('feedback_rating_dismissals')) {
            return;
        }

        // "Not now" and "Don't ask again" on the rating card, kept per person so every device
        // and browser they use respects them.
        Schema::create('feedback_rating_dismissals', function (Blueprint $table): void {
            $table->id();
            // morphs() follows the app's morph key type, so UUID user tables work too.
            $table->morphs('user');
            // Null: every module ("Don't ask again").
            $table->string('module', 100)->nullable();
            // Null: for good.
            $table->timestamp('until')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_rating_dismissals');
    }
};
