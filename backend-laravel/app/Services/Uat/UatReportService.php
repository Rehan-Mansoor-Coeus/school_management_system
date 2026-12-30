<?php

namespace App\Services\Uat;

use App\Modules\AiAssistant\Services\OpenAiClient;
use Illuminate\Support\Facades\DB;

class UatReportService
{
    public function build($tester, bool $submit = false): array
    {
        $progress = app(UatProgressService::class)->dashboard($tester);
        $modules = [];
        foreach ($progress['modules'] as $module) {
            $modules[] = [
                'module' => $module['module'],
                'passed' => $this->countResult($tester->id, $module['module'], 'passed'),
                'failed' => $module['failed'],
                'total' => $module['total'],
                'success' => $module['total'] ? (int) round(($this->countResult($tester->id, $module['module'], 'passed') / $module['total']) * 100) : 0,
            ];
        }
        $counts = $progress['counts'];
        $summary = $this->summarise($tester, $counts, $modules);
        $readiness = ($counts['failed'] + $counts['blocked'] + $counts['not_tested']) === 0 ? 'ready' : 'not_ready';

        $report = [
            'tester' => $tester->name,
            'counts' => $counts,
            'progress' => $progress['progress'],
            'modules' => $modules,
            'ai_summary' => $summary,
            'readiness' => $readiness,
            'issues' => DB::table('uat_issues')->where('tester_id', $tester->id)->orderByDesc('id')->get(),
        ];

        if ($submit) {
            DB::table('uat_reports')->insert([
                'tester_id' => $tester->id,
                'counts' => json_encode($counts),
                'modules' => json_encode($modules),
                'ai_summary' => $summary,
                'readiness' => $readiness,
                'submitted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('uat_testers')->where('id', $tester->id)->update(['submitted_at' => now(), 'updated_at' => now()]);
            app(UatNotifier::class)->notify('Final report submitted', $tester, ['module' => 'Report', 'activity' => 'Submit'], $readiness);
        }

        return $report;
    }

    protected function countResult(int $testerId, string $module, string $result): int
    {
        $codes = [];
        foreach (UatCatalog::cases() as $case) {
            if ($case['module'] === $module) {
                $codes[] = $case['code'];
            }
        }
        if (! $codes) {
            return 0;
        }

        return DB::table('uat_responses')->where('tester_id', $testerId)->whereIn('case_code', $codes)->where('result', $result)->count();
    }

    protected function summarise($tester, array $counts, array $modules): string
    {
        $lines = [
            'Tester '.$tester->name.' has recorded '.$counts['passed'].' passed, '.$counts['failed'].' failed, '.$counts['partial'].' partial, '.$counts['blocked'].' blocked and '.$counts['not_tested'].' not tested.',
        ];
        foreach ($modules as $module) {
            if ($module['failed'] > 0) {
                $lines[] = $module['module'].' has '.$module['failed'].' failed, partial or blocked cases.';
            }
        }
        $fallback = implode(' ', $lines).' Figures above are calculated from saved testing results. Nasrah has not been marked as having tested a case unless she saved a response.';

        try {
            $client = app(OpenAiClient::class);
            $result = $client->chat([
                ['role' => 'system', 'content' => 'Summarise school software acceptance testing. Use only the figures provided. Do not invent test results. Say clearly that a person has tested a case only when the figures show a saved response.'],
                ['role' => 'user', 'content' => $fallback.' Module figures: '.json_encode($modules)],
            ]);
            $text = '';
            if (is_array($result)) {
                $text = (string) ($result['choices'][0]['message']['content'] ?? '');
            }
            if (trim($text) !== '') {
                return trim($text);
            }
        } catch (\Throwable $e) {
            return $fallback;
        }

        return $fallback;
    }
}
