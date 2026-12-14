<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table): void {
                $table->id();
                $table->string('slug', 32)->unique();
                $table->string('name', 80);
                $table->foreignId('facility_id')->nullable();
                $table->boolean('is_system')->default(false);
                $table->timestamps();
            });
        }

        $this->ensureForeignKey('roles', 'facility_id', 'health_facilities', 'id');

        $now = now();
        DB::table('roles')->insertOrIgnore([
            ['slug' => 'administrator', 'name' => 'Super administrator', 'facility_id' => null, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'facility_administrator', 'name' => 'Facility administrator', 'facility_id' => null, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'healthcare_staff', 'name' => 'Healthcare staff', 'facility_id' => null, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'patient', 'name' => 'Patient', 'facility_id' => null, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->ensureForeignKey('users', 'role', 'roles', 'slug');

        DB::table('role_permissions')->insertOrIgnore([
            'role' => 'facility_administrator',
            'permission' => 'roles.manage',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasForeignKey('users', ['role'])) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropForeign(['role']);
            });
        }

        if (Schema::hasTable('role_permissions') && Schema::hasTable('roles')) {
            DB::table('role_permissions')->whereIn('role', DB::table('roles')->pluck('slug'))->delete();
        }

        Schema::dropIfExists('roles');
    }

    private function ensureForeignKey(string $tableName, string $column, string $referencedTable, string $referencedColumn): void
    {
        $existingForeignKey = collect(Schema::getForeignKeys($tableName))
            ->first(fn (array $foreignKey): bool => $foreignKey['columns'] === [$column]);

        if ($existingForeignKey !== null && $existingForeignKey['foreign_table'] === $referencedTable) {
            return;
        }

        if ($existingForeignKey !== null) {
            Schema::table($tableName, fn (Blueprint $blueprint) => $blueprint->dropForeign($existingForeignKey['name']));
        }

        Schema::table($tableName, function (Blueprint $blueprint) use ($column, $referencedTable, $referencedColumn): void {
            $blueprint->foreign($column)
                ->references($referencedColumn)
                ->on($referencedTable)
                ->restrictOnDelete();
        });
    }
};
