<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Katra lietotāja personīgais kods e-pasta adresei
        Schema::table('users', function (Blueprint $table) {
            $table->string('inbox_token', 16)->nullable()->unique()->after('password');
        });

        // Ieteikumi, kas izveidoti no pārsūtītajiem e-pastiem
        Schema::create('email_suggestions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('message_id')->unique();   // lai vienu e-pastu neapstrādā divreiz
            $table->string('name');
            $table->decimal('amount', 8, 2)->nullable();
            $table->date('next_payment')->nullable();
            $table->string('sender')->nullable();
            $table->string('status', 16)->default('pending'); // pending / accepted / rejected
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_suggestions');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('inbox_token');
        });
    }
};