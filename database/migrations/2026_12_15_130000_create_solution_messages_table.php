<?php

use App\Enums\SolutionMessageRoleEnum;
use App\Enums\SolutionStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solution_messages', function (Blueprint $table) {
            $table->id()->comment('Primary key');
            $table->foreignId('solution_id')->comment('The solution this chat message follows up on')->constrained()->cascadeOnDelete();
            $table->enum('role', array_column(SolutionMessageRoleEnum::cases(), 'value'))->comment('Who wrote it: the user or Claude');
            $table->enum('status', array_column(SolutionStatusEnum::cases(), 'value'))->default(SolutionStatusEnum::Found->value)->comment('For a reply by Claude: whether it is still being written');
            $table->text('content')->nullable()->comment('The text of the message, null while Claude is writing');
            $table->json('sources')->nullable()->comment('Web pages Claude cited, as a list of {title, url}');
            $table->string('locale', 5)->nullable()->comment('Language "content" is written in, a key of config translatable.locales; null until Claude has translated it');
            $table->json('translations')->nullable()->comment('The text in every other language, as {locale: text}; null until Claude has translated it');
            $table->unsignedBigInteger('gitlab_note_id')->nullable()->comment('ID of the GitLab comment that holds this chat message - null until it is synced');
            $table->timestamps();

            $table->index(['solution_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solution_messages');
    }
};
