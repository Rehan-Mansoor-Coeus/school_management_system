<?php

namespace App\Services\Uat;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UatProgressService
{
    const RESULTS = ['passed', 'failed', 'partial', 'blocked', 'not_applicable', 'not_tested', 'skipped'];

    public function assignedCases($tester): array
    {
        $modules = $this->modules($tester);
        $cases = UatCatalog::cases();
        if (! $modules) {
            return $cases;
        }

        return array_values(array_filter($cases, function ($case) use ($modules) {
            return in_array($case['module'], $modules, true);
        }));
    }

    public function dashboard($tester): array
    {
        $cases = $this->assignedCases($tester);
        $responses = DB::table('uat_responses')->where('tester_id', $tester->id)->get()->keyBy('case_code');
        $counts = [
            'total' => count($cases),
            'passed' => 0,
            'failed' => 0,
            'partial' => 0,
            'blocked' => 0,
            'not_applicable' => 0,
            'not_tested' => 0,
        ];
        $modules = [];
        $resume = $tester->current_case_code;
        $firstOpen = null;

        foreach ($cases as $case) {
            $result = isset($responses[$case['code']]) ? $responses[$case['code']]->result : 'not_tested';
            if ($result === 'skipped' || $result === '') {
                $result = 'not_tested';
            }
            if (! isset($counts[$result])) {
                $result = 'not_tested';
            }
            $counts[$result]++;
            if (! isset($modules[$case['module']])) {
                $modules[$case['module']] = ['module' => $case['module'], 'total' => 0, 'done' => 0, 'failed' => 0];
            }
            $modules[$case['module']]['total']++;
            if ($result !== 'not_tested') {
                $modules[$case['module']]['done']++;
            }
            if (in_array($result, ['failed', 'partial', 'blocked'], true)) {
                $modules[$case['module']]['failed']++;
            }
            if ($firstOpen === null && $result === 'not_tested') {
                $firstOpen = $case['code'];
            }
        }

        $answered = $counts['total'] - $counts['not_tested'];
        $progress = $counts['total'] ? (int) round(($answered / $counts['total']) * 100) : 0;
        $resumeCase = $resume && UatCatalog::find($resume) ? $resume : $firstOpen;

        return [
            'tester' => [
                'id' => (int) $tester->id,
                'name' => $tester->name,
                'welcome_seen' => (bool) $tester->welcome_seen_at,
                'submitted_at' => $tester->submitted_at,
                'institution_id' => $tester->institution_id ? (int) $tester->institution_id : null,
                'testing_option' => $tester->testing_option,
            ],
            'counts' => $counts,
            'progress' => $progress,
            'resume_case' => $resumeCase,
            'modules' => array_values($modules),
            'retest' => DB::table('uat_issues')
                ->where('tester_id', $tester->id)
                ->where('status', 'awaiting_retest')
                ->orderBy('id')
                ->get(),
        ];
    }

    public function casePayload($tester, string $code): ?array
    {
        $case = UatCatalog::find($code);
        if (! $case) {
            return null;
        }
        $allowed = collect($this->assignedCases($tester))->pluck('code')->all();
        if (! in_array($code, $allowed, true)) {
            return null;
        }
        $response = DB::table('uat_responses')->where('tester_id', $tester->id)->where('case_code', $code)->first();
        $evidence = DB::table('uat_evidence')->where('tester_id', $tester->id)->where('case_code', $code)->orderBy('id')->get();
        $codes = collect($this->assignedCases($tester))->pluck('code')->values();
        $index = $codes->search($code);

        return [
            'case' => $case,
            'index' => $index === false ? 0 : $index,
            'total' => $codes->count(),
            'previous' => $index > 0 ? $codes[$index - 1] : null,
            'next' => ($index !== false && $index < $codes->count() - 1) ? $codes[$index + 1] : null,
            'response' => $response,
            'evidence' => $evidence->map(function ($row) {
                return [
                    'id' => (int) $row->id,
                    'name' => $row->original_name,
                    'url' => '/api/testing/evidence/'.$row->id,
                ];
            })->values(),
            'history' => DB::table('uat_response_history')
                ->where('tester_id', $tester->id)
                ->where('case_code', $code)
                ->orderBy('id')
                ->get(),
        ];
    }

    public function save($tester, string $code, array $input, Request $request): array
    {
        $case = UatCatalog::find($code);
        if (! $case) {
            return ['ok' => false, 'message' => 'Unknown test case.'];
        }
        $result = (string) ($input['result'] ?? 'not_tested');
        if (! in_array($result, self::RESULTS, true)) {
            return ['ok' => false, 'message' => 'Choose a testing result.'];
        }
        $comment = trim((string) ($input['comment'] ?? ''));
        $draft = ! empty($input['draft']);
        if (! $draft && in_array($result, ['failed', 'partial', 'blocked'], true) && $comment === '') {
            return ['ok' => false, 'message' => 'Please explain what happened.'];
        }

        $now = now();
        $existing = DB::table('uat_responses')->where('tester_id', $tester->id)->where('case_code', $code)->first();
        $row = [
            'result' => $result,
            'comment' => $comment !== '' ? $comment : null,
            'page_url' => substr((string) ($input['page_url'] ?? $case['path']), 0, 500),
            'browser' => substr((string) ($input['browser'] ?? ''), 0, 120),
            'os' => substr((string) ($input['os'] ?? ''), 0, 120),
            'device_type' => substr((string) ($input['device_type'] ?? ''), 0, 40),
            'app_version' => substr((string) ($input['app_version'] ?? $this->appVersion()), 0, 40),
            'answered_at' => $result === 'not_tested' ? null : $now,
            'updated_at' => $now,
        ];
        if ($existing) {
            DB::table('uat_responses')->where('id', $existing->id)->update($row);
        } else {
            $row['tester_id'] = $tester->id;
            $row['case_code'] = $code;
            $row['created_at'] = $now;
            DB::table('uat_responses')->insert($row);
        }

        if (! $existing || $existing->result !== $result || (string) $existing->comment !== $comment) {
            DB::table('uat_response_history')->insert([
                'tester_id' => $tester->id,
                'case_code' => $code,
                'result' => $result,
                'comment' => $comment !== '' ? $comment : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $nextCode = $input['next_case'] ?? $code;
        DB::table('uat_testers')->where('id', $tester->id)->update([
            'current_case_code' => $nextCode,
            'updated_at' => $now,
        ]);

        if (! $draft && in_array($result, ['failed', 'partial', 'blocked'], true)) {
            $this->openIssue($tester, $case, $comment, $row['app_version']);
        }
        if ($result === 'passed') {
            $this->verifyIssue($tester, $code);
        }

        $fresh = DB::table('uat_testers')->where('id', $tester->id)->first();
        $this->notifyProgress($fresh);

        return ['ok' => true, 'dashboard' => $this->dashboard($fresh)];
    }

    public function storeEvidence($tester, string $code, $file): array
    {
        if (! UatCatalog::find($code)) {
            return ['ok' => false, 'message' => 'Unknown test case.'];
        }
        if (! $file || ! $file->isValid()) {
            return ['ok' => false, 'message' => 'The screenshot could not be read.'];
        }
        $mime = (string) $file->getMimeType();
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
            return ['ok' => false, 'message' => 'Only image screenshots are accepted.'];
        }
        if ($file->getSize() > 6 * 1024 * 1024) {
            return ['ok' => false, 'message' => 'Each screenshot must be smaller than 6 MB.'];
        }
        $path = $file->store('uat-evidence/'.$tester->id, 'local');
        $id = DB::table('uat_evidence')->insertGetId([
            'tester_id' => $tester->id,
            'case_code' => $code,
            'disk_path' => $path,
            'original_name' => substr((string) $file->getClientOriginalName(), 0, 180),
            'mime' => $mime,
            'size' => (int) $file->getSize(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ['ok' => true, 'id' => $id, 'url' => '/api/testing/evidence/'.$id];
    }

    public function evidenceFile($tester, int $id, bool $admin = false)
    {
        $query = DB::table('uat_evidence')->where('id', $id);
        if (! $admin) {
            $query->where('tester_id', $tester->id);
        }
        $row = $query->first();
        if (! $row || ! Storage::disk('local')->exists($row->disk_path)) {
            return null;
        }

        return $row;
    }

    public function deleteEvidence($tester, int $id): bool
    {
        $row = DB::table('uat_evidence')->where('id', $id)->where('tester_id', $tester->id)->first();
        if (! $row) {
            return false;
        }
        Storage::disk('local')->delete($row->disk_path);
        DB::table('uat_evidence')->where('id', $id)->delete();

        return true;
    }

    protected function openIssue($tester, array $case, string $comment, string $version): void
    {
        $open = DB::table('uat_issues')
            ->where('tester_id', $tester->id)
            ->where('case_code', $case['code'])
            ->whereNotIn('status', ['verified', 'closed'])
            ->first();
        if ($open) {
            DB::table('uat_issues')->where('id', $open->id)->update([
                'description' => $comment,
                'status' => $open->status === 'awaiting_retest' ? 'open' : $open->status,
                'updated_at' => now(),
            ]);
            if ($open->status === 'awaiting_retest') {
                app(UatNotifier::class)->notify('A previously fixed issue failed again', $tester, $case, $comment);
            }

            return;
        }
        $next = (int) DB::table('uat_issues')->max('id') + 1;
        DB::table('uat_issues')->insert([
            'issue_code' => 'OKU-BUG-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT),
            'tester_id' => $tester->id,
            'case_code' => $case['code'],
            'module' => $case['module'],
            'title' => $case['activity'],
            'description' => $comment,
            'severity' => $case['severity'],
            'status' => 'open',
            'app_version' => $version,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        if ($case['severity'] === 'critical') {
            app(UatNotifier::class)->notify('Critical issue reported', $tester, $case, $comment);
        }
    }

    protected function verifyIssue($tester, string $code): void
    {
        DB::table('uat_issues')
            ->where('tester_id', $tester->id)
            ->where('case_code', $code)
            ->where('status', 'awaiting_retest')
            ->update([
                'status' => 'verified',
                'verified_at' => now(),
                'updated_at' => now(),
            ]);
    }

    protected function notifyProgress($tester): void
    {
        $dash = $this->dashboard($tester);
        if (! $tester->started_at) {
            return;
        }
        if ((int) $dash['progress'] >= 50 && ! (int) $tester->notified_half) {
            DB::table('uat_testers')->where('id', $tester->id)->update(['notified_half' => 1]);
            app(UatNotifier::class)->notify('Testing reached 50%', $tester, ['module' => 'All modules', 'activity' => 'Progress'], $dash['progress'].'% complete');
        }
        if ((int) $dash['counts']['not_tested'] === 0) {
            app(UatNotifier::class)->notify('Testing reached 100%', $tester, ['module' => 'All modules', 'activity' => 'Progress'], 'Every assigned case has a result.');
        }
    }

    protected function modules($tester): array
    {
        if (! $tester->assigned_modules) {
            return [];
        }
        $decoded = json_decode($tester->assigned_modules, true);

        return is_array($decoded) ? $decoded : [];
    }

    public function appVersion(): string
    {
        $file = base_path('../VERSION');
        if (is_file($file)) {
            return trim((string) file_get_contents($file));
        }

        return '';
    }
}
