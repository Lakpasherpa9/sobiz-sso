<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('auth_user_mappings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('local_user_id')->unique();
            $table->uuid('global_auth_id')->unique();
            $table->string('email');
            $table->timestamp('migrated_at')->nullable();
            $table->timestamps();

            $table->foreign('local_user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            $table->index(['global_auth_id', 'email']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('auth_user_mappings');
    }
};