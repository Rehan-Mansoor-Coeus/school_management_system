<?php

namespace App\Http\Controllers\Api\Uat;

use App\Http\Controllers\Controller;
use App\Services\Uat\DemoSchoolService;
use App\Services\Uat\UatCatalog;
use App\Services\Uat\UatNotifier;
use App\Services\Uat\UatProgressService;
use App\Services\Uat\UatAuthService;
use App\Services\Uat\UatReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TestingAdminController extends Controller
{
    public function overview(UatProgressService $progress)
    {
        $testers = DB::table('uat_testers')->orderBy('name')->get()->map(function ($tester) use ($progress) {
            $dash = $progress->dashboard($tester);

            return [
                'id' => (int) $tester->id,
                'name' => $tester->name,
                'phone' => $tester->phone,
                'enabled' => (bool) $tester->enabled,
                'institution_id' => $tester->institution_id,
                'progress' => $dash['progress'],
                'counts' => $dash['counts'],
                'status' => $tester->submitted_at ? 'submitted' : ($tester->started_at ? 'in_progress' : 'not_started'),
                'current_case_code' => $tester->current_case_code,
                'submitted_at' => $tester->submitted_at,
            ];
        });

        return response()->json([
            'testers' => $testers,
            'modules' => UatCatalog::modules(),
            'total_cases' => count(UatCatalog::cases()),
            'issues' => DB::table('uat_issues')->orderByDesc('id')->limit(50)->get(),
        ]);
    }

    public function storeTester(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:40',
            'institution_id' => 'nullable|integer',
            'assigned_modules' => 'nullable|array',
        ]);
        $phone = app(UatAuthService::class)->canonicalPhone($data['phone']);
        if (DB::table('uat_testers')->where('phone', $phone)->exists()) {
            return response()->json(['message' => 'This phone number is already registered.'], 422);
        }
        $id = DB::table('uat_testers')->insertGetId([
            'name' => $data['name'],
            'phone' => $phone,
            'institution_id' => $data['institution_id'] ?? null,
            'enabled' => true,
            'assigned_modules' => ! empty($data['assigned_modules']) ? json_encode(array_values($data['assigned_modules'])) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['success' => true, 'id' => $id], 201);
    }

    public function updateTester(Request $request, int $id)
    {
        $tester = DB::table('uat_testers')->where('id', $id)->first();
        if (! $tester) {
            return response()->json(['message' => 'Tester not found.'], 404);
        }
        $update = ['updated_at' => now()];
        if ($request->has('enabled')) {
            $update['enabled'] = filter_var($request->input('enabled'), FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        }
        if ($request->filled('name')) {
            $update['name'] = $request->input('name');
        }
        if ($request->has('institution_id')) {
            $update['institution_id'] = $request->input('institution_id');
        }
        if ($request->has('assigned_modules')) {
            $modules = $request->input('assigned_modules');
            $update['assigned_modules'] = $modules ? json_encode(array_values($modules)) : null;
        }
        if (filter_var($request->input('reset'), FILTER_VALIDATE_BOOLEAN)) {
            DB::table('uat_responses')->where('tester_id', $id)->delete();
            DB::table('uat_sessions')->where('tester_id', $id)->delete();
            $update['current_case_code'] = null;
            $update['submitted_at'] = null;
            $update['started_at'] = null;
            $update['welcome_seen_at'] = null;
            $update['notified_half'] = 0;
        }
        DB::table('uat_testers')->where('id', $id)->update($update);

        return response()->json(['success' => true]);
    }

    public function showCase(int $testerId, string $code, UatProgressService $progress)
    {
        $tester = DB::table('uat_testers')->where('id', $testerId)->first();
        if (! $tester) {
            return response()->json(['message' => 'Tester not found.'], 404);
        }
        $payload = $progress->casePayload($tester, $code);
        if (! $payload) {
            return response()->json(['message' => 'Test case not found.'], 404);
        }

        return response()->json($payload);
    }

    public function evidence(int $id, UatProgressService $progress)
    {
        $row = $progress->evidenceFile(null, $id, true);
        if (! $row) {
            return response()->json(['message' => 'Screenshot not found.'], 404);
        }

        return Storage::disk('local')->response($row->disk_path, $row->original_name, ['Content-Type' => $row->mime]);
    }

    public function updateIssue(Request $request, int $id)
    {
        $issue = DB::table('uat_issues')->where('id', $id)->first();
        if (! $issue) {
            return response()->json(['message' => 'Issue not found.'], 404);
        }
        $status = $request->input('status', $issue->status);
        $allowed = ['open', 'investigating', 'fix_in_progress', 'fix_deployed', 'awaiting_retest', 'verified', 'closed'];
        if (! in_array($status, $allowed, true)) {
            return response()->json(['message' => 'Unknown status.'], 422);
        }
        if ($status === 'verified' && $issue->status !== 'awaiting_retest') {
            return response()->json(['message' => 'An issue is verified only after the tester passes the retest.'], 422);
        }
        $update = ['status' => $status, 'updated_at' => now()];
        if ($status === 'awaiting_retest') {
            $update['fixed_at'] = now();
            $tester = DB::table('uat_testers')->where('id', $issue->tester_id)->first();
            if ($tester) {
                app(UatNotifier::class)->notify('Fix ready for retest', $tester, ['module' => $issue->module, 'activity' => $issue->title, 'code' => $issue->case_code], 'Open https://okusoma.com/testing and retest '.$issue->case_code);
            }
        }
        DB::table('uat_issues')->where('id', $id)->update($update);

        return response()->json(['success' => true]);
    }

    public function report(int $testerId, UatReportService $reports)
    {
        $tester = DB::table('uat_testers')->where('id', $testerId)->first();
        if (! $tester) {
            return response()->json(['message' => 'Tester not found.'], 404);
        }

        return response()->json($reports->build($tester, false));
    }

    public function loadDemo(Request $request, DemoSchoolService $demo)
    {
        return response()->json($demo->load(! filter_var($request->input('infeasible'), FILTER_VALIDATE_BOOLEAN)));
    }

    public function resetDemo(DemoSchoolService $demo)
    {
        return response()->json($demo->reset());
    }
}
