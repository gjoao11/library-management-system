<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('book_issue_log', function (Blueprint $table) {
            $table->timestamp('issued_at_new')->nullable()->after('issue_by');
            $table->timestamp('return_time_new')->nullable()->after('issued_at_new');
        });

        DB::table('book_issue_log')
            ->select('id', 'issued_at', 'return_time')
            ->orderBy('id')
            ->each(function (object $row) {
                $issuedAt = Carbon::createFromTimestamp((int) $row->issued_at)->toDateTimeString();
                $returnTime = ($row->return_time === '0' || $row->return_time === '' || $row->return_time === null)
                    ? null
                    : Carbon::createFromTimestamp((int) $row->return_time)->toDateTimeString();

                DB::table('book_issue_log')
                    ->where('id', $row->id)
                    ->update([
                        'issued_at_new' => $issuedAt,
                        'return_time_new' => $returnTime,
                    ]);
            });

        Schema::table('book_issue_log', function (Blueprint $table) {
            $table->dropColumn(['issued_at', 'return_time']);
        });

        Schema::table('book_issue_log', function (Blueprint $table) {
            $table->renameColumn('issued_at_new', 'issued_at');
            $table->renameColumn('return_time_new', 'return_time');
        });

        Schema::table('book_issue_log', function (Blueprint $table) {
            $table->timestamp('issued_at')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('book_issue_log', function (Blueprint $table) {
            $table->string('issued_at_old', 50)->nullable()->after('issue_by');
            $table->string('return_time_old', 50)->nullable()->after('issued_at_old');
        });

        DB::table('book_issue_log')
            ->select('id', 'issued_at', 'return_time')
            ->orderBy('id')
            ->each(function (object $row) {
                DB::table('book_issue_log')
                    ->where('id', $row->id)
                    ->update([
                        'issued_at_old' => (string) Carbon::parse($row->issued_at)->timestamp,
                        'return_time_old' => $row->return_time === null
                            ? '0'
                            : (string) Carbon::parse($row->return_time)->timestamp,
                    ]);
            });

        Schema::table('book_issue_log', function (Blueprint $table) {
            $table->dropColumn(['issued_at', 'return_time']);
        });

        Schema::table('book_issue_log', function (Blueprint $table) {
            $table->renameColumn('issued_at_old', 'issued_at');
            $table->renameColumn('return_time_old', 'return_time');
        });

        Schema::table('book_issue_log', function (Blueprint $table) {
            $table->string('issued_at', 50)->nullable(false)->change();
            $table->string('return_time', 50)->nullable(false)->change();
        });
    }
};
