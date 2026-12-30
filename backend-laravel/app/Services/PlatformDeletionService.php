<?php

namespace App\Services;

use App\Institution;
use App\Support\PlatformAccess;
use App\Support\ProtectedSystemAccounts;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permanent removal of institutions and accounts by a platform super admin.
 */
class PlatformDeletionService
{
    /** Tables whose rows survive an institution purge. */
    const KEEP_TABLES = ['platform_audit_logs', 'license_audit_logs', 'users', 'institutions', 'uat_testers'];

    public function userBlockReason(User $target, User $actor): ?string
    {
        if ((int) $target->id === (int) $actor->id) {
            return 'You cannot delete your own account.';
        }
        if (ProtectedSystemAccounts::isProtected($target)) {
            return 'This system account cannot be deleted.';
        }

        return null;
    }

    public function deleteUser(User $user): void
    {
        DB::transaction(function () use ($user) {
            $this->purgeUser($user);
        });
    }

    /**
     * @return array{users_deleted:int,users_detached:int}
     */
    public function deleteInstitution(Institution $institution, User $actor): array
    {
        $id = (int) $institution->id;

        return DB::transaction(function () use ($id, $actor) {
            $deleted = 0;
            $detached = 0;

            $users = User::withTrashed()->with('roles')->where('institution_id', $id)->get();
            foreach ($users as $user) {
                if ($this->userBlockReason($user, $actor) !== null || PlatformAccess::isPlatformSuperAdmin($user)) {
                    DB::table('users')->where('id', $user->id)->update(['institution_id' => null]);
                    $detached++;
                    continue;
                }
                $this->purgeUser($user);
                $deleted++;
            }

            $pending = $this->institutionTables();
            while ($pending) {
                $failed = [];
                $lastError = null;
                foreach ($pending as $table) {
                    try {
                        DB::transaction(function () use ($table, $id) {
                            DB::table($table)->where('institution_id', $id)->delete();
                        });
                    } catch (\Illuminate\Database\QueryException $e) {
                        $failed[] = $table;
                        $lastError = $e;
                    }
                }
                if (count($failed) === count($pending)) {
                    throw $lastError;
                }
                $pending = $failed;
            }

            DB::table('institutions')->where('id', $id)->delete();

            return ['users_deleted' => $deleted, 'users_detached' => $detached];
        });
    }

    protected function purgeUser(User $user): void
    {
        $user->roles()->detach();
        $user->permissions()->detach();

        if (Schema::hasTable('students') && Schema::hasColumn('students', 'user_id')) {
            DB::table('students')->where('user_id', $user->id)->delete();
        }
        if (Schema::hasTable('user_api_tokens')) {
            DB::table('user_api_tokens')->where('user_id', $user->id)->delete();
        }

        DB::table('users')->where('id', $user->id)->delete();
    }

    protected function institutionTables(): array
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();

        if ($driver === 'pgsql') {
            $rows = $connection->select(
                "select c.table_name from information_schema.columns c
                 join information_schema.tables t on t.table_schema = c.table_schema and t.table_name = c.table_name
                 where c.table_schema = current_schema() and t.table_type = 'BASE TABLE' and c.column_name = 'institution_id'"
            );
            $tables = array_map(function ($row) {
                return $row->table_name;
            }, $rows);
        } elseif ($driver === 'mysql') {
            $rows = $connection->select(
                "select c.table_name as table_name from information_schema.columns c
                 join information_schema.tables t on t.table_schema = c.table_schema and t.table_name = c.table_name
                 where c.table_schema = database() and t.table_type = 'BASE TABLE' and c.column_name = 'institution_id'"
            );
            $tables = array_map(function ($row) {
                return $row->table_name;
            }, $rows);
        } else {
            $tables = [];
            foreach ($connection->select("select name from sqlite_master where type = 'table'") as $row) {
                if (Schema::hasColumn($row->name, 'institution_id')) {
                    $tables[] = $row->name;
                }
            }
        }

        return array_values(array_diff($tables, self::KEEP_TABLES));
    }
}
