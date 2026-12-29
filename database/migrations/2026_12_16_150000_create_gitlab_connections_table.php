<?php

use App\Enums\GitlabErrorEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gitlab_connections', function (Blueprint $table) {
            $table->id()->comment('Primary key');
            $table->foreignId('user_id')->unique()->comment('The user whose tasks are synced; each user has at most one GitLab connection')->constrained()->cascadeOnDelete();
            $table->string('base_url')->comment('Address of the GitLab instance without a trailing slash, HTTPS only, for example https://gitlab.example.com');
            $table->string('project')->comment('The GitLab project the issues go into: its numeric ID or its full path (group/project)');
            $table->text('token')->comment('GitLab access token with the api scope, encrypted');
            $table->boolean('is_enabled')->default(false)->comment('The switch in the profile: whether the scheduled sync runs for this user');
            $table->timestamp('last_synced_at')->nullable()->comment('When a task was last synced without an error - null before the first sync');
            $table->enum('last_error', GitlabErrorEnum::values())->nullable()->comment('Why the last sync run failed - null while all is well');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gitlab_connections');
    }
};
