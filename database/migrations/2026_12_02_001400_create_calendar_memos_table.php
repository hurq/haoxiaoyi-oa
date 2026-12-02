<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendar_memos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->nullable();
            $t->unsignedBigInteger('user_id');
            $t->date('memo_date');
            $t->string('title', 120);
            $t->text('content')->nullable();
            $t->string('color', 20)->default('#1677ff');
            $t->timestamps();
            $t->index(['user_id', 'memo_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_memos');
    }
};
