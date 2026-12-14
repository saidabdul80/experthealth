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
            Schema::create('roles', function (Blueprint $table): void {
                $table->id();
                $table->string('slug', 32)->unique();
                $table->string('name', 80);
                $table->foreignId('facility_id')->nullable();
                $table->boolean('is_system')->default(false);
                $table->timestamps();
            });
        }

        // The table may pre-date this migration without a unique key on slug.
        $this->ensureUniqueIndex('roles', 'slug');

        $this->ensureForeignKey('roles', 'facility_id', 'health_facilities', 'id');

        $now = now();
        DB::table('roles')->insertOrIgnore([
            ['slug' => 'administrator', 'name' => 'Super administrator', 'facility_id' => null, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'facility_administrator', 'name' => 'Facility administrator', 'facility_id' => null, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'healthcare_staff', 'name' => 'Healthcare staff', 'facility_id' => null, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'patient', 'name' => 'Patient', 'facility_id' => null, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Every users.role must exist in roles.slug before the FK can be added.
        $orphanRoles = DB::table('users')
            ->whereNotNull('role')
            ->distinct()
            ->pluck('role')
            ->diff(DB::table('roles')->pluck('slug'))
            ->values();

        if ($orphanRoles->isNotEmpty()) {
            throw new RuntimeException(
                'users.role contains values with no matching roles.slug: '.$orphanRoles->implode(', ')
                .'. Add these roles or fix the users before re-running.'
            );
        }

        $this->ensureForeignKey('users', 'role', 'roles', 'slug');

        if (Schema::hasTable('role_permissions')) {
            DB::table('role_permissions')->insertOrIgnore([
                'role' => 'facility_administrator',
                'permission' => 'roles.manage',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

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

    private function ensureUniqueIndex(string $tableName, string $column): void
    {
        $hasUnique = collect(Schema::getIndexes($tableName))
            ->contains(fn (array $index): bool => $index['columns'] === [$column]
                && ($index['unique'] || $index['primary']));

        if ($hasUnique) {
            return;
        }

        $duplicates = DB::table($tableName)
            ->select($column)
            ->groupBy($column)
            ->havingRaw('COUNT(*) > 1')
            ->pluck($column);

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(
                "Cannot add unique index on {$tableName}.{$column}; duplicates: ".$duplicates->implode(', ')
            );
        }

        Schema::table($tableName, fn (Blueprint $blueprint) => $blueprint->unique($column));
    }

    private function ensureForeignKey(string $tableName, string $column, string $referencedTable, string $referencedColumn): void
    {
        $existingForeignKey = collect(Schema::getForeignKeys($tableName))
            ->first(fn (array $foreignKey): bool => $foreignKey['columns'] === [$column]);

        if ($existingForeignKey !== null
            && $existingForeignKey['foreign_table'] === $referencedTable
            && $existingForeignKey['foreign_columns'] === [$referencedColumn]) {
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