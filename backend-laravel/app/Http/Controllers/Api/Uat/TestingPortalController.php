<?php

namespace App\Http\Controllers\Api\Uat;

use App\Http\Controllers\Controller;
use App\Services\Uat\DemoSchoolService;
use App\Services\Uat\UatAuthService;
use App\Services\Uat\UatCatalog;
use App\Services\Uat\UatNotifier;
use App\Services\Uat\UatProgressService;
use App\Services\Uat\UatReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TestingPortalController extends Controller
{
    public function requestOtp(Request $request, UatAuthService $auth)
    {
        $data = $request->validate(['phone' => 'required|string|max:40']);
        $result = $auth->requestOtp($data['phone']);

        return response()->json($result, ! empty($result['success']) ? 200 : 422);
    }

    public function verifyOtp(Request $request, UatAuthService $auth, UatProgressService $progress)
    {
        $data = $request->validate([
            'phone' => 'required|string|max:40',
            'otp' => 'required|string|max:10',
        ]);
        $result = $auth->verifyOtp($data['phone'], $data['otp'], $request);
        if (empty($result['success'])) {
            return response()->json($result, 422);
        }
        $tester = DB::table('uat_testers')->where('id', $result['tester_id'])->first();
        app(UatNotifier::class)->notify('Tester started testing', $tester, ['module' => 'Portal', 'activity' => 'Login'], 'Signed in');

        return response()->json([
            'success' => true,
            'token' => $result['token'],
            'dashboard' => $progress->dashboard($tester),
        ]);
    }

    public function dashboard(Request $request, UatProgressService $progress)
    {
        return response()->json($progress->dashboard($request->attributes->get('uat_tester')));
    }

    public function welcomeSeen(Request $request)
    {
        $tester = $request->attributes->get('uat_tester');
        DB::table('uat_testers')->where('id', $tester->id)->update(['welcome_seen_at' => now()]);

        return response()->json(['success' => true]);
    }

    public function cases(Request $request, UatProgressService $progress)
    {
        $tester = $request->attributes->get('uat_tester');
        $responses = DB::table('uat_responses')->where('tester_id', $tester->id)->get()->keyBy('case_code');
        $cases = array_map(function ($case) use ($responses) {
            $case['result'] = isset($responses[$case['code']]) ? $responses[$case['code']]->result : 'not_tested';

            return $case;
        }, $progress->assignedCases($tester));

        return response()->json(['data' => $cases]);
    }

    public function showCase(Request $request, string $code, UatProgressService $progress)
    {
        $payload = $progress->casePayload($request->attributes->get('uat_tester'), $code);
        if (! $payload) {
            return response()->json(['message' => 'Test case not found.'], 404);
        }
        DB::table('uat_testers')->where('id', $request->attributes->get('uat_tester')->id)->update([
            'current_case_code' => $code,
            'updated_at' => now(),
        ]);

        return response()->json($payload);
    }

    public function saveCase(Request $request, string $code, UatProgressService $progress)
    {
        $result = $progress->save($request->attributes->get('uat_tester'), $code, $request->all(), $request);
        if (empty($result['ok'])) {
            return response()->json(['message' => $result['message']], 422);
        }

        return response()->json($result);
    }

    public function uploadEvidence(Request $request, string $code, UatProgressService $progress)
    {
        $result = $progress->storeEvidence($request->attributes->get('uat_tester'), $code, $request->file('screenshot'));
        if (empty($result['ok'])) {
            return response()->json(['message' => $result['message']], 422);
        }

        return response()->json($result);
    }

    public function showEvidence(Request $request, int $id, UatProgressService $progress)
    {
        $row = $progress->evidenceFile($request->attributes->get('uat_tester'), $id);
        if (! $row) {
            return response()->json(['message' => 'Screenshot not found.'], 404);
        }

        return Storage::disk('local')->response($row->disk_path, $row->original_name, ['Content-Type' => $row->mime]);
    }

    public function deleteEvidence(Request $request, int $id, UatProgressService $progress)
    {
        if (! $progress->deleteEvidence($request->attributes->get('uat_tester'), $id)) {
            return response()->json(['message' => 'Screenshot not found.'], 404);
        }

        return response()->json(['success' => true]);
    }

    public function chooseOption(Request $request, DemoSchoolService $demo)
    {
        $tester = $request->attributes->get('uat_tester');
        $option = $request->input('option');
        if (! in_array($option, ['scratch', 'demo'], true)) {
            return response()->json(['message' => 'Choose start from scratch or demonstration data.'], 422);
        }
        $school = null;
        if ($option === 'demo') {
            $school = $demo->load(true);
            DB::table('uat_testers')->where('id', $tester->id)->update(['institution_id' => $school['institution_id']]);
        }
        DB::table('uat_testers')->where('id', $tester->id)->update(['testing_option' => $option, 'updated_at' => now()]);

        return response()->json(['success' => true, 'school' => $school]);
    }

    public function report(Request $request, UatReportService $reports)
    {
        return response()->json($reports->build($request->attributes->get('uat_tester'), false));
    }

    public function submit(Request $request, UatReportService $reports, UatProgressService $progress)
    {
        $tester = $request->attributes->get('uat_tester');
        $dash = $progress->dashboard($tester);
        if ((int) $dash['counts']['not_tested'] > 0) {
            return response()->json(['message' => 'Finish or mark every assigned test before submitting the final report.'], 422);
        }

        return response()->json($reports->build($tester, true));
    }

    public function catalog()
    {
        return response()->json(['modules' => UatCatalog::modules(), 'total' => count(UatCatalog::cases())]);
    }
}
