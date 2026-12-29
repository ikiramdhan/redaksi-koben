<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password')->nullable();
            $t->json('roles');
            $t->json('work_days');
            $t->date('start_date');
            $t->boolean('active')->default(true);
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
        });
        Schema::create('rubrics', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->unsignedTinyInteger('page_from');
            $t->unsignedTinyInteger('page_to');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('rubric_user', function (Blueprint $t) {
            $t->foreignId('rubric_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->primary(['rubric_id', 'user_id']);
        });
        // Target berlaku sejak bulan ini sampai ada baris bulan yang lebih baru.
        Schema::create('targets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->char('month', 7);
            $t->unsignedSmallInteger('amount')->default(0);
            $t->unsignedSmallInteger('reserve')->default(0);
            $t->unique(['user_id', 'month']);
        });
        Schema::create('locations', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->decimal('lat', 10, 7);
            $t->decimal('lng', 10, 7);
            $t->unsignedTinyInteger('radius')->default(30);
            $t->boolean('for_all')->default(true);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('location_user', function (Blueprint $t) {
            $t->foreignId('location_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->primary(['location_id', 'user_id']);
        });
        Schema::create('holidays', function (Blueprint $t) {
            $t->id();
            $t->date('date')->unique();
            $t->string('name');
        });
        Schema::create('attendances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->string('status', 10); // hadir, izin, alpha, batal
            $t->dateTime('checked_at')->nullable();
            $t->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $t->string('location_name')->nullable();
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            $t->unsignedSmallInteger('accuracy')->nullable();
            $t->unsignedSmallInteger('distance')->nullable();
            $t->string('photo')->nullable();
            $t->string('note')->nullable();
            $t->boolean('corrected')->default(false);
            $t->timestamps();
            $t->unique(['user_id', 'date']); // satu absen per hari dijaga database
        });
        Schema::create('leaves', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('type', 10); // izin, sakit
            $t->date('from');
            $t->date('to');
            $t->string('reason', 500);
            $t->string('attachment')->nullable();
            $t->string('status', 10)->default('menunggu'); // menunggu, disetujui, ditolak
            $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('decided_at')->nullable();
            $t->string('decision_note')->nullable();
            $t->timestamps();
        });
        Schema::create('editions', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('number')->unique();
            $t->dateTime('deadline');
            $t->unsignedTinyInteger('week')->nullable();
            $t->date('published_on')->nullable();
            $t->string('status', 10)->default('terbuka'); // terbuka, selesai
            $t->dateTime('finished_at')->nullable();
            $t->timestamps();
        });
        Schema::create('edition_pages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('edition_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('page');
            $t->string('status', 10); // dilayout, selesai
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->dateTime('finished_at')->nullable();
            $t->unique(['edition_id', 'page']);
        });
        Schema::create('articles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('rubric_id')->nullable()->constrained();
            $t->foreignId('edition_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedTinyInteger('page')->nullable();
            $t->string('title')->default('');
            $t->longText('body')->nullable();
            $t->string('source')->nullable();
            $t->string('note', 1000)->nullable();
            $t->string('status', 10)->default('draf');
            $t->boolean('reserve')->default(false);
            $t->boolean('late')->default(false);
            $t->foreignId('editor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('editor_note', 1000)->nullable();
            $t->dateTime('first_submitted_at')->nullable()->index();
            $t->dateTime('submitted_at')->nullable();
            $t->dateTime('approved_at')->nullable();
            $t->dateTime('content_changed_at')->nullable();
            $t->dateTime('downloaded_at')->nullable();
            $t->string('news_url')->nullable()->unique();
            $t->dateTime('news_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'edition_id']);
        });
        Schema::create('article_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('article_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('kind', 10); // kirim, koreksi
            $t->string('title');
            $t->longText('body');
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('article_photos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('article_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->string('thumb')->nullable();
            $t->string('name');
            $t->unsignedInteger('width');
            $t->unsignedInteger('height');
            $t->string('caption', 500)->nullable();
            $t->string('photographer')->nullable();
            $t->timestamps();
        });
        Schema::create('article_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('article_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('text');
            $t->string('note', 1000)->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('monthly_scores', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->char('month', 7);
            $t->json('data');
            $t->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('locked_at')->nullable();
            $t->unique(['user_id', 'month']);
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action');
            $t->json('old')->nullable();
            $t->json('new')->nullable();
            $t->string('reason', 500)->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('notifs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->string('body', 500);
            $t->string('url')->nullable();
            $t->dateTime('read_at')->nullable();
            $t->timestamps();
        });
        Schema::create('push_subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('endpoint');
            $t->char('hash', 64)->unique();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['push_subscriptions', 'notifs', 'audit_logs', 'monthly_scores', 'article_events', 'article_photos', 'article_versions', 'articles', 'edition_pages', 'editions', 'leaves', 'attendances', 'holidays', 'location_user', 'locations', 'targets', 'rubric_user', 'rubrics', 'settings', 'sessions', 'password_reset_tokens', 'users'] as $x) {
            Schema::dropIfExists($x);
        }
    }
};
