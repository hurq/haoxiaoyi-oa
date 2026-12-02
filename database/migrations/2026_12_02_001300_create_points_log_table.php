<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('points_log', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id');
            $t->unsignedBigInteger('employee_id');
            $t->date('work_date');
            $t->string('type', 30);            // punch_in / ontime / punch_out / streak
            $t->integer('points');
            $t->string('note', 80)->nullable();
            $t->timestamps();
            $t->unique(['company_id', 'employee_id', 'work_date', 'type'], 'points_unique');
            $t->index(['company_id', 'work_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('points_log');
    }
};
