<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUatTestingTables extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('uat_testers')) {
            Schema::create('uat_testers', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('name');
                $table->string('phone', 40)->unique();
                $table->unsignedBigInteger('institution_id')->nullable()->index();
                $table->boolean('enabled')->default(true);
                $table->json('assigned_modules')->nullable();
                $table->string('current_case_code', 40)->nullable();
                $table->string('testing_option', 20)->nullable();
                $table->timestamp('welcome_seen_at')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('last_seen_at')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->unsignedTinyInteger('notified_half')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('uat_sessions')) {
            Schema::create('uat_sessions', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('tester_id')->index();
                $table->string('token_hash', 64)->unique();
                $table->timestamp('expires_at');
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('uat_responses')) {
            Schema::create('uat_responses', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('tester_id')->index();
                $table->string('case_code', 40);
                $table->string('result', 20)->default('not_tested');
                $table->text('comment')->nullable();
                $table->string('page_url', 500)->nullable();
                $table->string('browser', 120)->nullable();
                $table->string('os', 120)->nullable();
                $table->string('device_type', 40)->nullable();
                $table->string('app_version', 40)->nullable();
                $table->timestamp('answered_at')->nullable();
                $table->timestamps();
                $table->unique(['tester_id', 'case_code']);
            });
        }

        if (! Schema::hasTable('uat_response_history')) {
            Schema::create('uat_response_history', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('tester_id')->index();
                $table->string('case_code', 40)->index();
                $table->string('result', 20);
                $table->text('comment')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('uat_evidence')) {
            Schema::create('uat_evidence', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('tester_id')->index();
                $table->string('case_code', 40)->index();
                $table->unsignedBigInteger('issue_id')->nullable()->index();
                $table->string('disk_path');
                $table->string('original_name')->nullable();
                $table->string('mime', 80)->nullable();
                $table->unsignedInteger('size')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('uat_issues')) {
            Schema::create('uat_issues', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('issue_code', 30)->unique();
                $table->unsignedBigInteger('tester_id')->index();
                $table->string('case_code', 40)->index();
                $table->string('module', 120)->nullable();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('severity', 20)->default('high');
                $table->string('status', 30)->default('open');
                $table->string('app_version', 40)->nullable();
                $table->timestamp('fixed_at')->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('uat_reports')) {
            Schema::create('uat_reports', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('tester_id')->index();
                $table->json('counts');
                $table->json('modules')->nullable();
                $table->text('ai_summary')->nullable();
                $table->string('readiness', 40)->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tt_timetable_versions')) {
            Schema::create('tt_timetable_versions', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('institution_id')->index();
                $table->unsignedInteger('version_number');
                $table->string('label')->nullable();
                $table->json('entries');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('tt_timetable_versions');
        Schema::dropIfExists('uat_reports');
        Schema::dropIfExists('uat_issues');
        Schema::dropIfExists('uat_evidence');
        Schema::dropIfExists('uat_response_history');
        Schema::dropIfExists('uat_responses');
        Schema::dropIfExists('uat_sessions');
        Schema::dropIfExists('uat_testers');
    }
}
