<?php

use App\Models\Ruangan;
use App\Models\User;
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
        Schema::create('ruangan_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ruangan_id')->constrained('ruangan')->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_pic')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'ruangan_id']);
        });

        // Backfill existing data
        // From users.ruangan_id
        User::whereNotNull('ruangan_id')->each(function (User $user) {
            $user->ruanganLinks()->syncWithoutDetaching([
                $user->ruangan_id => ['is_primary' => true],
            ]);
        });

        // From ruangan.pic_user_id
        Ruangan::whereNotNull('pic_user_id')->each(function (Ruangan $ruangan) {
            // Check if a primary link already exists for this user and room
            $existingLink = $ruangan->guruLinks()->where('user_id', $ruangan->pic_user_id)->first();
            $ruangan->guruLinks()->syncWithoutDetaching([
                $ruangan->pic_user_id => ['is_pic' => true, 'is_primary' => $existingLink ? $existingLink->pivot->is_primary : false],
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ruangan_user');
    }
};
