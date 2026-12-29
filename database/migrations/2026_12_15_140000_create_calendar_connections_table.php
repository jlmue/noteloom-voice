<?php

use App\Enums\CalendarErrorEnum;
use App\Enums\CalendarProviderEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendar_connections', function (Blueprint $table) {
            $table->id()->comment('Primary key');
            $table->foreignId('user_id')->comment('The user whose tasks are synced into this calendar')->constrained()->cascadeOnDelete();
            $table->enum('provider', CalendarProviderEnum::values())->comment('The calendar service: google, outlook or synology');
            $table->string('client_id')->nullable()->comment('Client ID of the user\'s own OAuth app - null for Synology, which has no OAuth');
            $table->text('client_secret')->nullable()->comment('Client secret of the user\'s OAuth app, encrypted - null for Synology');
            $table->string('tenant')->nullable()->comment('Microsoft tenant the OAuth app signs in ("common", a tenant ID or a domain) - null for the other providers');
            $table->string('server_url', 500)->nullable()->comment('CalDAV address of the Synology calendar the events go into - null for the OAuth providers');
            $table->string('username')->nullable()->comment('Synology account name for CalDAV - null for the OAuth providers');
            $table->text('password')->nullable()->comment('Synology account password, encrypted - null for the OAuth providers');
            $table->text('refresh_token')->nullable()->comment('OAuth refresh token, encrypted - null until the user has connected, and always for Synology');
            $table->timestamp('connected_at')->nullable()->comment('When the user connected the calendar - null while only the credentials are saved');
            $table->enum('last_error', CalendarErrorEnum::values())->nullable()->comment('Why the connection or the last sync failed - null while all is well');
            $table->timestamps();

            $table->unique(['user_id', 'provider']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_connections');
    }
};
