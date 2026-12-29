<?php

use App\Enums\SolutionStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solutions', function (Blueprint $table) {
            $table->id()->comment('Primary key');
            $table->string('solvable_type', 20)->comment('What the solution is for: "note" or "task", a name of the morph map');
            $table->unsignedBigInteger('solvable_id')->comment('ID of that note or task. No foreign key, because it names a row of either table; the models delete the solutions with their entry');
            $table->enum('status', array_column(SolutionStatusEnum::cases(), 'value'))->default(SolutionStatusEnum::Searching->value)->comment('Whether Claude is still searching the web');
            $table->text('content')->nullable()->comment('The solution Claude wrote, null until found');
            $table->json('sources')->nullable()->comment('Web pages Claude cited, as a list of {title, url}');
            $table->string('locale', 5)->nullable()->comment('Language "content" is written in, a key of config translatable.locales; null until Claude has translated it');
            $table->json('translations')->nullable()->comment('The text in every other language, as {locale: text}; null until Claude has translated it');
            $table->unsignedBigInteger('gitlab_note_id')->nullable()->comment('ID of the GitLab comment that holds this solution - null until it is synced, and always for the solution of a note');
            $table->timestamps();

            $table->index(['solvable_type', 'solvable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solutions');
    }
};
