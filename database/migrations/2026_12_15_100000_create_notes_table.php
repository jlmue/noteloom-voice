<?php

use App\Contracts\EntryInterface;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table) {
            $table->id()->comment('Primary key');
            $table->foreignId('user_id')->comment('Owner of the note')->constrained()->cascadeOnDelete();
            $table->boolean('is_important')->default(false)->comment('True when the note is marked as important');
            $table->timestamps();
            $table->softDeletes()->comment('When the note was deleted and moved to the archive; null while it shows in the list. A month later the row is removed for good');

            $table->index(['user_id', 'created_at']);
            $table->index(['user_id', 'deleted_at']);
        });

        Schema::create('note_translations', function (Blueprint $table) {
            $table->id()->comment('Primary key');
            $table->foreignId('note_id')->comment('The note this title and text belong to')->constrained()->cascadeOnDelete();
            $table->string('locale', 5)->comment('Language of the title and text, a key of config translatable.locales (en, de, ru)');
            $table->string('title', EntryInterface::TITLE_MAX_LENGTH)->comment('Short headline of the note in this language');
            $table->text('content')->comment('Full text of the note in this language');
            $table->timestamps();

            $table->unique(['note_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('note_translations');
        Schema::dropIfExists('notes');
    }
};
