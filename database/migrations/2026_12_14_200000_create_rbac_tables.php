<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('description')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('permissions')) {
            Schema::create('permissions', function (Blueprint $table) {
                $table->id();
                $table->string('code')->unique();
                $table->string('description')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('user_roles')) {
            Schema::create('user_roles', function (Blueprint $table) {
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('role_id')->constrained()->cascadeOnDelete();
                $table->primary(['user_id', 'role_id']);
            });
        }

        if (! Schema::hasTable('role_permissions')) {
            Schema::create('role_permissions', function (Blueprint $table) {
                $table->foreignId('role_id')->constrained()->cascadeOnDelete();
                $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
                $table->primary(['role_id', 'permission_id']);
            });
        }

        $permissions = [
            'dashboard.view',
            'loans.view', 'loans.create', 'loans.return', 'loans.manage',
            'books.view', 'books.create', 'books.update', 'books.delete',
            'categories.manage',
            'users.view', 'users.create', 'users.update', 'users.delete',
            'fines.collect', 'cards.renew',
            'book_copies.manage',
            'self_loans.view', 'self_loans.extend', 'bookshelf.manage',
        ];

        foreach ($permissions as $code) {
            DB::table('permissions')->insertOrIgnore([
                'code' => $code,
                'description' => $code,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ([
            'admin' => 'Quản trị viên',
            'librarian' => 'Thủ thư',
            'reader' => 'Độc giả',
        ] as $name => $description) {
            DB::table('roles')->insertOrIgnore([
                'name' => $name,
                'description' => $description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $rolePermissions = [
            'admin' => $permissions,
            'librarian' => [
                'dashboard.view',
                'loans.view', 'loans.create', 'loans.return', 'loans.manage',
                'books.view', 'books.create', 'books.update',
                'categories.manage',
                'users.view', 'users.create',
                'fines.collect', 'cards.renew', 'book_copies.manage',
            ],
            'reader' => [
                'books.view',
                'self_loans.view', 'self_loans.extend', 'bookshelf.manage',
            ],
        ];

        foreach ($rolePermissions as $roleName => $codes) {
            $roleId = DB::table('roles')->where('name', $roleName)->value('id');
            foreach ($codes as $code) {
                $permissionId = DB::table('permissions')->where('code', $code)->value('id');
                if ($roleId && $permissionId) {
                    DB::table('role_permissions')->insertOrIgnore([
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                    ]);
                }
            }
        }

        $users = DB::table('users')->select('id', 'role')->get();
        foreach ($users as $user) {
            $roleId = DB::table('roles')->where('name', $user->role)->value('id');
            if ($roleId) {
                DB::table('user_roles')->insertOrIgnore([
                    'user_id' => $user->id,
                    'role_id' => $roleId,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
