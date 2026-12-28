<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Institution;
use App\InstitutionRegistrationRequest;
use App\Modules\Licensing\Models\LicensePlan;
use App\PlatformAuditLog;
use App\Services\PlatformDeletionService;
use App\Support\PlatformAccess;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PlatformDeletionController extends Controller
{
    protected $deletions;

    public function __construct(PlatformDeletionService $deletions)
    {
        $this->deletions = $deletions;
        $this->middleware(function ($request, $next) {
            if (! PlatformAccess::isPlatformSuperAdmin($request->user())) {
                abort(403, 'Only platform super administrators can delete platform records.');
            }

            return $next($request);
        });
    }

    public function destroyInstitution(Request $request, $id)
    {
        $institution = Institution::withTrashed()->findOrFail((int) $id);
        $expected = trim((string) ($institution->code ?: $institution->name));
        $given = trim((string) $request->input('confirmation', ''));

        if ($given === '' || strcasecmp($given, $expected) !== 0) {
            return response()->json(['message' => "Type {$expected} to confirm deletion."], 422);
        }

        $meta = ['name' => $institution->name, 'code' => $institution->code];

        try {
            $result = $this->deletions->deleteInstitution($institution, $request->user());
        } catch (\Throwable $e) {
            Log::error('Institution deletion failed: '.$e->getMessage(), ['institution_id' => $institution->id]);

            return response()->json(['message' => 'The institution could not be deleted. No data was removed.'], 500);
        }

        PlatformAuditLog::record($request->user()->id, 'delete_institution', $institution->id, array_merge($meta, $result), $request);

        return response()->json(['message' => 'Institution deleted permanently.', 'data' => $result]);
    }

    public function destroyUser(Request $request, $id)
    {
        $user = User::withTrashed()->with('roles')->findOrFail((int) $id);
        $reason = $this->deletions->userBlockReason($user, $request->user());
        if ($reason !== null) {
            return response()->json(['message' => $reason], 422);
        }

        $meta = [
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'roles' => $user->roles->pluck('name')->values()->all(),
        ];

        try {
            $this->deletions->deleteUser($user);
        } catch (\Throwable $e) {
            Log::error('User deletion failed: '.$e->getMessage(), ['user_id' => $user->id]);

            return response()->json(['message' => 'This user could not be deleted.'], 500);
        }

        PlatformAuditLog::record($request->user()->id, 'delete_user', $user->institution_id, $meta, $request);

        return response()->json(['message' => 'User deleted permanently.']);
    }

    public function destroyRegistrationRequest(Request $request, $id)
    {
        $registration = InstitutionRegistrationRequest::findOrFail((int) $id);
        $meta = [
            'request_id' => $registration->id,
            'name' => $registration->institution_name,
            'email' => $registration->email,
            'status' => $registration->status,
        ];

        $registration->delete();

        PlatformAuditLog::record($request->user()->id, 'delete_institution_request', $registration->institution_id, $meta, $request);

        return response()->json(['message' => 'Institution request deleted.']);
    }

    public function destroyLicensePlan(Request $request, $id)
    {
        $plan = LicensePlan::withTrashed()->findOrFail((int) $id);

        foreach (['institution_licenses', 'institution_semester_licenses'] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->where('license_plan_id', $plan->id)->exists()) {
                return response()->json([
                    'message' => 'This plan is assigned to an institution. Archive it instead.',
                ], 422);
            }
        }

        $meta = ['plan_id' => $plan->id, 'name' => $plan->name, 'code' => $plan->code];

        DB::transaction(function () use ($plan) {
            if (Schema::hasTable('license_plan_modules')) {
                DB::table('license_plan_modules')->where('license_plan_id', $plan->id)->delete();
            }
            if (Schema::hasTable('institution_registration_requests')
                && Schema::hasColumn('institution_registration_requests', 'license_plan_id')) {
                DB::table('institution_registration_requests')
                    ->where('license_plan_id', $plan->id)
                    ->update(['license_plan_id' => null]);
            }
            $plan->forceDelete();
        });

        PlatformAuditLog::record($request->user()->id, 'delete_license_plan', null, $meta, $request);

        return response()->json(['message' => 'License plan deleted.']);
    }
}
