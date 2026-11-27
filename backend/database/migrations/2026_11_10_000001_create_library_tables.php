<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->json('permissions');
            $t->timestamps();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('role_id')->nullable()->constrained();
            $t->string('status')->default('Pending')->index();
            $t->string('member_number')->nullable()->unique();
            $t->string('phone')->nullable();
            $t->text('address')->nullable();
            $t->text('status_reason')->nullable();
        });
        foreach (['authors', 'categories', 'publishers'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->id();
                $t->string('name')->unique();
                $t->boolean('archived')->default(false);
                $t->timestamps();
            });
        }
        Schema::create('books', function (Blueprint $t) {
            $t->id();
            $t->string('title')->index();
            $t->string('isbn')->nullable()->unique();
            $t->text('synopsis');
            $t->foreignId('publisher_id')->constrained();
            $t->unsignedSmallInteger('year');
            $t->string('language')->default('Indonesia');
            $t->unsignedInteger('pages');
            $t->string('cover_url')->nullable();
            $t->string('cover_color')->default('#244c43');
            $t->boolean('archived')->default(false)->index();
            $t->timestamps();
        });
        foreach (['author', 'category'] as $relation) {
            Schema::create('book_'.$relation, function (Blueprint $t) use ($relation) {
                $t->foreignId('book_id')->constrained();
                $t->foreignId($relation.'_id')->constrained();
                $t->primary(['book_id', $relation.'_id']);
            });
        }
        Schema::create('book_copies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained();
            $t->string('inventory_code')->unique();
            $t->string('status')->default('Available')->index();
            $t->string('shelf');
            $t->string('condition')->default('Baik');
            $t->date('acquired_at');
            $t->string('source')->nullable();
            $t->unsignedBigInteger('price')->default(0);
            $t->timestamps();
        });
        Schema::create('inventory_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_copy_id')->constrained();
            $t->foreignId('actor_id')->nullable()->constrained('users');
            $t->json('before')->nullable();
            $t->json('after');
            $t->text('reason');
            $t->timestamps();
        });
        Schema::create('reservations', function (Blueprint $t) {
            $t->id();
            $t->string('number')->unique();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('book_id')->constrained();
            $t->foreignId('book_copy_id')->nullable()->constrained();
            $t->string('status')->index();
            $t->timestamp('expires_at')->nullable();
            $t->text('reason')->nullable();
            $t->timestamps();
        });
        Schema::create('loans', function (Blueprint $t) {
            $t->id();
            $t->string('number')->unique();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('actor_id')->nullable()->constrained('users');
            $t->string('status')->index();
            $t->json('policy');
            $t->text('reason')->nullable();
            $t->timestamps();
        });
        Schema::create('loan_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('loan_id')->constrained();
            $t->foreignId('book_copy_id')->constrained();
            // NULL for finished items; unique non-NULL value protects against double allocation at database level.
            $t->foreignId('active_copy_id')->nullable()->unique()->constrained('book_copies');
            $t->foreignId('reservation_id')->nullable()->constrained();
            $t->timestamp('borrowed_at')->nullable();
            $t->date('due_date')->nullable()->index();
            $t->timestamp('returned_at')->nullable();
            $t->string('return_condition')->nullable();
            $t->foreignId('returned_by')->nullable()->constrained('users');
            $t->unsignedInteger('renewal_count')->default(0);
            $t->timestamps();
        });
        Schema::create('renewals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('loan_item_id')->constrained();
            $t->string('status')->default('Pending');
            $t->date('old_due_date');
            $t->date('new_due_date')->nullable();
            $t->foreignId('actor_id')->nullable()->constrained('users');
            $t->text('reason')->nullable();
            $t->timestamps();
        });
        Schema::create('fines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('loan_item_id')->nullable()->constrained();
            $t->string('type');
            $t->unsignedBigInteger('amount');
            $t->unsignedBigInteger('paid')->default(0);
            $t->string('status')->default('Unpaid');
            $t->text('reason');
            $t->json('calculation')->nullable();
            $t->timestamps();
        });
        Schema::create('fine_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('fine_id')->constrained();
            $t->unsignedBigInteger('amount');
            $t->string('method');
            $t->date('paid_at');
            $t->foreignId('actor_id')->constrained('users');
            $t->string('reference')->nullable();
            $t->timestamps();
        });
        Schema::create('book_incidents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_copy_id')->constrained();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->foreignId('actor_id')->constrained('users');
            $t->string('type');
            $t->text('description');
            $t->date('occurred_at');
            $t->string('status')->default('Open');
            $t->text('resolution')->nullable();
            $t->string('documentation_url')->nullable();
            $t->timestamps();
        });
        Schema::create('app_notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('title');
            $t->text('message');
            $t->string('event_key')->nullable()->unique();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
        Schema::create('library_settings', function (Blueprint $t) {
            $t->id();
            $t->json('data');
            $t->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('actor_id')->nullable()->constrained('users');
            $t->string('action')->index();
            $t->string('entity_type');
            $t->unsignedBigInteger('entity_id')->nullable();
            $t->json('before')->nullable();
            $t->json('after')->nullable();
            $t->text('reason')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'library_settings', 'app_notifications', 'book_incidents', 'fine_payments', 'fines', 'renewals', 'loan_items', 'loans', 'reservations', 'inventory_events', 'book_copies', 'book_category', 'book_author', 'books', 'publishers', 'categories', 'authors'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('role_id');
            $t->dropColumn(['status', 'member_number', 'phone', 'address', 'status_reason']);
        });
        Schema::dropIfExists('roles');
    }
};
