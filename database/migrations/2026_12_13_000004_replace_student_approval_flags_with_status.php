<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->enum('status', ['pending', 'approved', 'rejected'])
                ->default('pending')
                ->after('last_name');
        });

        DB::table('students')
            ->select('student_id', 'approved', 'rejected')
            ->orderBy('student_id')
            ->each(function (object $row) {
                $status = match (true) {
                    (int) $row->rejected === 1 => 'rejected',
                    (int) $row->approved === 1 => 'approved',
                    default => 'pending',
                };

                DB::table('students')
                    ->where('student_id', $row->student_id)
                    ->update(['status' => $status]);
            });

        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['approved', 'rejected']);
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->tinyInteger('approved')->default(0)->after('last_name');
            $table->tinyInteger('rejected')->default(0)->after('approved');
        });

        DB::table('students')
            ->select('student_id', 'status')
            ->orderBy('student_id')
            ->each(function (object $row) {
                $approved = $row->status === 'approved' ? 1 : 0;
                $rejected = $row->status === 'rejected' ? 1 : 0;

                DB::table('students')
                    ->where('student_id', $row->student_id)
                    ->update([
                        'approved' => $approved,
                        'rejected' => $rejected,
                    ]);
            });

        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
