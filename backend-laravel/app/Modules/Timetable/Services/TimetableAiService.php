<?php

namespace App\Modules\Timetable\Services;

use App\Modules\AiAssistant\Services\OpenAiClient;
use App\Modules\Timetable\Models\Classroom;
use App\Modules\Timetable\Models\Course;
use App\Modules\Timetable\Models\CourseAssignment;
use App\Modules\Timetable\Models\TeacherAvailability;
use App\Modules\Timetable\Models\TimetableEntry;
use App\Modules\Timetable\Models\TimetableSetting;
use Illuminate\Support\Carbon;

class TimetableAiService
{
    protected $openAi;
    protected $generator;
    protected $timetable;

    public function __construct(OpenAiClient $openAi, TimetableGeneratorService $generator, TimetableService $timetable)
    {
        $this->openAi = $openAi;
        $this->generator = $generator;
        $this->timetable = $timetable;
    }

    public function chat(int $institutionId, ?int $userId, string $message, array $options = []): array
    {
        $apply = ! empty($options['apply']);
        $incomingSlots = isset($options['slots']) && is_array($options['slots']) ? $options['slots'] : [];
        $context = $this->buildContext($institutionId, $options);

        if ($apply && $incomingSlots) {
            $applied = $this->applySlots($institutionId, $userId, $incomingSlots, $options);
            $applied['reply'] = $applied['message'];
            $applied['grid'] = $this->gridFromSlots($incomingSlots, $context);
            $applied['slots'] = $incomingSlots;
            $applied['provider'] = 'manual';

            return $applied;
        }

        $proposal = $this->propose($institutionId, $message, $context, isset($options['history']) ? $options['history'] : []);

        if ($apply && ! empty($proposal['slots'])) {
            $applied = $this->applySlots($institutionId, $userId, $proposal['slots'], $options);
            $proposal['created'] = $applied['created'];
            $proposal['skipped'] = $applied['skipped'];
            $proposal['unscheduled'] = $applied['unscheduled'];
            $proposal['message'] = $applied['message'];
            $proposal['reply'] = trim($proposal['reply']."\n\n".$applied['message']);
        }

        return $proposal;
    }

    public function generateWithInstructions(int $institutionId, ?int $userId, array $params, string $instructions): array
    {
        $context = $this->buildContext($institutionId, $params);
        $proposal = $this->propose($institutionId, $instructions, $context, []);

        if (empty($proposal['slots'])) {
            $fallback = $this->generator->generate($institutionId, $userId, $params);
            $fallback['provider'] = $proposal['provider'];
            $fallback['reply'] = $proposal['reply'];

            return $fallback;
        }

        return $this->applySlots($institutionId, $userId, $proposal['slots'], $params);
    }

    public function buildContext(int $institutionId, array $filters = []): array
    {
        $settings = TimetableSetting::forInstitution($institutionId);
        $weeks = max(1, (int) $settings->weeks_per_semester);

        $courses = Course::query()
            ->where('institution_id', $institutionId)
            ->where('is_active', true)
            ->when(! empty($filters['department_id']), function ($q) use ($filters) {
                $q->where('department_id', $filters['department_id']);
            })
            ->when(! empty($filters['programme_id']), function ($q) use ($filters) {
                $q->where('programme_id', $filters['programme_id']);
            })
            ->when(! empty($filters['programme_semester_id']), function ($q) use ($filters) {
                $q->where('programme_semester_id', $filters['programme_semester_id']);
            })
            ->with(['department:id,name', 'programme:id,name,code', 'programmeSemester:id,name,semester_number'])
            ->orderBy('code')
            ->get();

        $assignments = CourseAssignment::query()
            ->where('institution_id', $institutionId)
            ->where('is_active', true)
            ->when(! empty($filters['programme_id']), function ($q) use ($filters) {
                $q->where('programme_id', $filters['programme_id']);
            })
            ->when(! empty($filters['programme_semester_id']), function ($q) use ($filters) {
                $q->where('programme_semester_id', $filters['programme_semester_id']);
            })
            ->when(! empty($filters['academic_year']), function ($q) use ($filters) {
                $q->where('academic_year', $filters['academic_year']);
            })
            ->with(['course:id,code,name,contact_hours,credit_hours,laboratory_hours,practical_hours,department_id,programme_id,programme_semester_id', 'teacher:id,name', 'classroom:id,name'])
            ->get();

        if (! empty($filters['department_id'])) {
            $assignments = $assignments->filter(function ($a) use ($filters) {
                return optional($a->course)->department_id == $filters['department_id'];
            })->values();
        }

        $classrooms = Classroom::where('institution_id', $institutionId)->where('is_active', true)->get(['id', 'name', 'room_type', 'capacity']);
        $availability = TeacherAvailability::where('institution_id', $institutionId)->get(['teacher_id', 'day_of_week', 'is_available', 'start_time', 'end_time']);

        $coursePayload = $courses->map(function ($c) use ($weeks) {
            $contact = (int) $c->contact_hours;
            $weekly = $contact > 0 ? round($contact / $weeks, 2) : (float) $c->credit_hours;

            return [
                'id' => $c->id,
                'code' => $c->code,
                'name' => $c->name,
                'credit_hours' => (float) $c->credit_hours,
                'contact_hours' => $contact,
                'practical_hours' => (int) $c->practical_hours,
                'laboratory_hours' => (int) $c->laboratory_hours,
                'weekly_hours' => $weekly,
                'department' => optional($c->department)->name,
                'programme' => optional($c->programme)->name,
                'semester' => optional($c->programmeSemester)->name,
                'programme_id' => $c->programme_id,
                'programme_semester_id' => $c->programme_semester_id,
                'department_id' => $c->department_id,
            ];
        })->values()->all();

        $assignmentPayload = $assignments->map(function ($a) {
            return [
                'id' => $a->id,
                'course_id' => $a->course_id,
                'course_code' => optional($a->course)->code,
                'course_name' => optional($a->course)->name,
                'teacher_id' => $a->teacher_id,
                'teacher' => optional($a->teacher)->name,
                'classroom_id' => $a->classroom_id,
                'classroom' => optional($a->classroom)->name,
                'programme_id' => $a->programme_id,
                'programme_semester_id' => $a->programme_semester_id,
                'academic_year' => $a->academic_year,
                'expected_contact_hours' => (int) $a->expected_contact_hours,
                'contact_hours' => (int) optional($a->course)->contact_hours,
                'credit_hours' => (float) optional($a->course)->credit_hours,
                'laboratory_hours' => (int) optional($a->course)->laboratory_hours,
                'practical_hours' => (int) optional($a->course)->practical_hours,
            ];
        })->values()->all();

        return [
            'settings' => [
                'max_weekly_teaching_hours' => (int) $settings->max_weekly_teaching_hours,
                'default_lesson_minutes' => (int) $settings->default_lesson_minutes,
                'weeks_per_semester' => $weeks,
                'day_start' => substr((string) $settings->day_start_time, 0, 5),
                'day_end' => substr((string) $settings->day_end_time, 0, 5),
                'working_days' => $settings->workingDays(),
            ],
            'courses' => $coursePayload,
            'assignments' => $assignmentPayload,
            'classrooms' => $classrooms->toArray(),
            'availability' => $availability->map(function ($row) {
                return [
                    'teacher_id' => $row->teacher_id,
                    'day_of_week' => $row->day_of_week,
                    'is_available' => (bool) $row->is_available,
                    'start_time' => $row->start_time,
                    'end_time' => $row->end_time,
                ];
            })->values()->all(),
        ];
    }

    protected function propose(int $institutionId, string $message, array $context, array $history): array
    {
        if ($this->openAi->configured()) {
            try {
                return $this->proposeWithOpenAi($message, $context, $history);
            } catch (\Throwable $e) {
                $fallback = $this->proposeLocally($context, $message);
                $fallback['reply'] = 'OpenAI was unavailable ('.$e->getMessage().'). A local conflict-aware draft was prepared instead.'."\n\n".$fallback['reply'];
                $fallback['provider'] = 'local_fallback';

                return $fallback;
            }
        }

        $fallback = $this->proposeLocally($context, $message);
        $fallback['reply'] = 'OpenAI is not configured on this server, so a local draft was built from course contact hours and assignments. Add OPENAI_API_KEY for query-aware generation.'."\n\n".$fallback['reply'];
        $fallback['provider'] = 'local';

        return $fallback;
    }

    protected function proposeWithOpenAi(string $message, array $context, array $history): array
    {
        $messages = [
            [
                'role' => 'system',
                'content' => 'You are the Okusoma timetable AI. Read the provided courses, semester contact hours, assignments, classrooms and teacher availability. Produce a conflict-free weekly timetable that matches the user query. Use only IDs from the context. Do not invent courses or teachers. Prefer lecture halls for theory and laboratories when laboratory_hours or practical_hours > 0. Respect working days, day_start, day_end, default_lesson_minutes and max_weekly_teaching_hours. Reply with JSON only: {"reply":"short explanation","grid":{"Monday":[{"start":"08:00","end":"09:00","course_code":"CSC101","course_name":"...","teacher":"...","classroom":"..."}],"Tuesday":[]},"slots":[{"course_id":1,"teacher_id":2,"classroom_id":3,"assignment_id":4,"programme_id":1,"programme_semester_id":2,"day_of_week":1,"start_time":"08:00","end_time":"09:00"}],"notes":["..."]}. day_of_week is 1=Monday ... 7=Sunday. If data is missing, explain in reply and return empty slots.',
            ],
            [
                'role' => 'user',
                'content' => json_encode([
                    'query' => $message,
                    'context' => $context,
                    'recent_history' => array_slice($history, -6),
                ]),
            ],
        ];

        $body = $this->openAi->chat($messages);
        $choice = isset($body['choices'][0]['message']['content']) ? $body['choices'][0]['message']['content'] : '';
        $parsed = $this->extractJson($choice);
        $slots = $this->normalizeSlots(isset($parsed['slots']) ? $parsed['slots'] : [], $context);
        $grid = isset($parsed['grid']) && is_array($parsed['grid']) ? $parsed['grid'] : $this->gridFromSlots($slots, $context);
        $reply = isset($parsed['reply']) ? (string) $parsed['reply'] : $this->formatGridText($grid);

        return [
            'reply' => $reply ?: $this->formatGridText($grid),
            'grid' => $grid,
            'slots' => $slots,
            'notes' => isset($parsed['notes']) && is_array($parsed['notes']) ? $parsed['notes'] : [],
            'provider' => 'openai',
            'created' => 0,
            'skipped' => [],
            'unscheduled' => [],
            'message' => count($slots).' proposed slot(s). Review and apply to save them.',
        ];
    }

    protected function proposeLocally(array $context, string $message): array
    {
        $settings = $context['settings'];
        $lesson = max(30, (int) $settings['default_lesson_minutes']);
        $days = $settings['working_days'] ?: [1, 2, 3, 4, 5];
        $dayStart = $settings['day_start'] ?: '08:00';
        $avoidAfter = $this->extractAvoidAfter($message);
        $preferDay = $this->extractPreferredDay($message);

        $slots = [];
        $cursorByDay = [];
        $dayIndex = 0;

        foreach ($context['assignments'] as $assignment) {
            $weekly = ! empty($assignment['contact_hours'])
                ? $assignment['contact_hours'] / max(1, (int) $settings['weeks_per_semester'])
                : max(1, (float) $assignment['credit_hours']);
            $sessions = max(1, min(8, (int) ceil(($weekly * 60) / $lesson)));

            for ($i = 0; $i < $sessions; $i++) {
                $day = $preferDay ?: $days[$dayIndex % count($days)];
                $dayIndex++;
                $start = isset($cursorByDay[$day]) ? $cursorByDay[$day] : $dayStart;
                $endCarbon = Carbon::createFromFormat('H:i', $start)->addMinutes($lesson);
                $end = $endCarbon->format('H:i');
                if ($avoidAfter && strcmp($end, $avoidAfter) > 0) {
                    $day = $days[$dayIndex % count($days)];
                    $dayIndex++;
                    $start = $dayStart;
                    $end = Carbon::createFromFormat('H:i', $start)->addMinutes($lesson)->format('H:i');
                }
                $slots[] = [
                    'course_id' => $assignment['course_id'],
                    'teacher_id' => $assignment['teacher_id'],
                    'classroom_id' => $assignment['classroom_id'],
                    'assignment_id' => $assignment['id'],
                    'programme_id' => $assignment['programme_id'],
                    'programme_semester_id' => $assignment['programme_semester_id'],
                    'day_of_week' => (int) $day,
                    'start_time' => $start,
                    'end_time' => $end,
                    'course_code' => $assignment['course_code'],
                    'course_name' => $assignment['course_name'],
                    'teacher' => $assignment['teacher'],
                    'classroom' => $assignment['classroom'],
                ];
                $cursorByDay[$day] = $end;
            }
        }

        $grid = $this->gridFromSlots($slots, $context);

        return [
            'reply' => $this->formatGridText($grid),
            'grid' => $grid,
            'slots' => $slots,
            'notes' => $context['assignments'] ? [] : ['No active course assignments found. Assign teachers to courses first.'],
            'provider' => 'local',
            'created' => 0,
            'skipped' => [],
            'unscheduled' => [],
            'message' => count($slots).' proposed slot(s). Review and apply to save them.',
        ];
    }

    public function applySlots(int $institutionId, ?int $userId, array $slots, array $params = []): array
    {
        if (! empty($params['replace'])) {
            TimetableEntry::query()
                ->where('institution_id', $institutionId)
                ->when(! empty($params['programme_id']), function ($q) use ($params) {
                    $q->where('programme_id', $params['programme_id']);
                })
                ->when(! empty($params['programme_semester_id']), function ($q) use ($params) {
                    $q->where('programme_semester_id', $params['programme_semester_id']);
                })
                ->when(! empty($params['department_id']), function ($q) use ($params) {
                    $q->where('department_id', $params['department_id']);
                })
                ->when(! empty($params['academic_year']), function ($q) use ($params) {
                    $q->where('academic_year', $params['academic_year']);
                })
                ->forceDelete();
        }

        $created = [];
        $skipped = [];
        $unscheduled = [];

        foreach ($slots as $raw) {
            $slot = $this->prepareSlot($raw);
            if (empty($slot['course_id']) || empty($slot['day_of_week']) || empty($slot['start_time']) || empty($slot['end_time'])) {
                $unscheduled[] = ['reason' => 'Incomplete slot', 'slot' => $raw];
                continue;
            }

            $conflicts = $this->timetable->detectConflicts($institutionId, $slot);
            if ($conflicts) {
                $skipped[] = [
                    'slot' => $slot,
                    'conflicts' => $conflicts,
                ];
                continue;
            }

            $slot['institution_id'] = $institutionId;
            $slot['created_by'] = $userId;
            $slot['source'] = 'ai';
            $slot['status'] = 'draft';
            if (! empty($params['academic_year'])) {
                $slot['academic_year'] = $params['academic_year'];
            }
            $entry = TimetableEntry::create($slot);
            $created[] = $entry->id;
        }

        return [
            'created' => count($created),
            'entries' => $created,
            'skipped' => $skipped,
            'unscheduled' => $unscheduled,
            'message' => count($created).' slot(s) saved as draft.'
                .(count($skipped) ? ' '.count($skipped).' skipped due to conflicts.' : '')
                .(count($unscheduled) ? ' '.count($unscheduled).' incomplete.' : ''),
            'provider' => 'applied',
        ];
    }

    protected function prepareSlot(array $raw): array
    {
        $start = $this->normalizeTime(isset($raw['start_time']) ? $raw['start_time'] : (isset($raw['start']) ? $raw['start'] : null));
        $end = $this->normalizeTime(isset($raw['end_time']) ? $raw['end_time'] : (isset($raw['end']) ? $raw['end'] : null));

        return [
            'course_id' => isset($raw['course_id']) ? (int) $raw['course_id'] : null,
            'teacher_id' => ! empty($raw['teacher_id']) ? (int) $raw['teacher_id'] : null,
            'classroom_id' => ! empty($raw['classroom_id']) ? (int) $raw['classroom_id'] : null,
            'assignment_id' => ! empty($raw['assignment_id']) ? (int) $raw['assignment_id'] : null,
            'department_id' => ! empty($raw['department_id']) ? (int) $raw['department_id'] : null,
            'programme_id' => ! empty($raw['programme_id']) ? (int) $raw['programme_id'] : null,
            'programme_semester_id' => ! empty($raw['programme_semester_id']) ? (int) $raw['programme_semester_id'] : null,
            'day_of_week' => $this->normalizeDay(isset($raw['day_of_week']) ? $raw['day_of_week'] : (isset($raw['day']) ? $raw['day'] : null)),
            'start_time' => $start,
            'end_time' => $end,
        ];
    }

    protected function normalizeSlots(array $slots, array $context): array
    {
        $byCode = [];
        foreach ($context['assignments'] as $a) {
            $byCode[strtoupper((string) $a['course_code'])] = $a;
        }

        $out = [];
        foreach ($slots as $raw) {
            if (! is_array($raw)) {
                continue;
            }
            if (empty($raw['course_id']) && ! empty($raw['course_code'])) {
                $code = strtoupper((string) $raw['course_code']);
                if (isset($byCode[$code])) {
                    $raw = array_merge($byCode[$code], $raw);
                    $raw['course_id'] = $byCode[$code]['course_id'];
                    $raw['assignment_id'] = $byCode[$code]['id'];
                    $raw['teacher_id'] = $raw['teacher_id'] ?: $byCode[$code]['teacher_id'];
                    $raw['classroom_id'] = $raw['classroom_id'] ?: $byCode[$code]['classroom_id'];
                    $raw['programme_id'] = $raw['programme_id'] ?: $byCode[$code]['programme_id'];
                    $raw['programme_semester_id'] = $raw['programme_semester_id'] ?: $byCode[$code]['programme_semester_id'];
                }
            }
            $prepared = $this->prepareSlot($raw);
            if ($prepared['course_id'] && $prepared['day_of_week'] && $prepared['start_time'] && $prepared['end_time']) {
                $out[] = array_merge($raw, $prepared);
            }
        }

        return $out;
    }

    public function extractJson($text): array
    {
        $text = trim((string) $text);
        if ($text === '') {
            return [];
        }
        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/s', $text, $m)) {
            $text = $m[1];
        }
        $decoded = json_decode($text, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $decoded = json_decode(substr($text, $start, $end - $start + 1), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return ['reply' => $text, 'slots' => [], 'grid' => []];
    }

    protected function gridFromSlots(array $slots, array $context): array
    {
        $names = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
        $grid = [];
        foreach ($names as $name) {
            $grid[$name] = [];
        }
        $courses = [];
        foreach ($context['courses'] as $c) {
            $courses[$c['id']] = $c;
        }
        foreach ($slots as $slot) {
            $day = $this->normalizeDay(isset($slot['day_of_week']) ? $slot['day_of_week'] : null);
            if (! $day) {
                continue;
            }
            $course = isset($slot['course_id']) && isset($courses[$slot['course_id']]) ? $courses[$slot['course_id']] : null;
            $grid[$names[$day]][] = [
                'start' => substr((string) (isset($slot['start_time']) ? $slot['start_time'] : ''), 0, 5),
                'end' => substr((string) (isset($slot['end_time']) ? $slot['end_time'] : ''), 0, 5),
                'course_code' => isset($slot['course_code']) ? $slot['course_code'] : ($course ? $course['code'] : ''),
                'course_name' => isset($slot['course_name']) ? $slot['course_name'] : ($course ? $course['name'] : ''),
                'teacher' => isset($slot['teacher']) ? $slot['teacher'] : '',
                'classroom' => isset($slot['classroom']) ? $slot['classroom'] : '',
            ];
        }
        foreach ($grid as $day => $rows) {
            usort($grid[$day], function ($a, $b) {
                return strcmp($a['start'], $b['start']);
            });
        }

        return $grid;
    }

    protected function formatGridText(array $grid): string
    {
        $lines = ['Proposed weekly timetable:'];
        foreach ($grid as $day => $rows) {
            if (! $rows) {
                continue;
            }
            $lines[] = $day;
            foreach ($rows as $row) {
                $lines[] = sprintf(
                    '  %s–%s  %s %s  %s  %s',
                    $row['start'],
                    $row['end'],
                    $row['course_code'],
                    $row['course_name'],
                    $row['teacher'] ? '· '.$row['teacher'] : '',
                    $row['classroom'] ? '· '.$row['classroom'] : ''
                );
            }
        }
        if (count($lines) === 1) {
            return 'No timetable slots could be proposed. Add courses and teacher assignments, then try again.';
        }

        return implode("\n", $lines);
    }

    protected function normalizeTime($value)
    {
        if ($value === null || $value === '') {
            return null;
        }
        $value = trim((string) $value);
        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $value, $m)) {
            return sprintf('%02d:%02d:%02d', $m[1], $m[2], isset($m[3]) ? $m[3] : 0);
        }

        return $value;
    }

    protected function normalizeDay($value)
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            $n = (int) $value;

            return ($n >= 1 && $n <= 7) ? $n : null;
        }
        $map = [
            'monday' => 1, 'mon' => 1,
            'tuesday' => 2, 'tue' => 2, 'tues' => 2,
            'wednesday' => 3, 'wed' => 3,
            'thursday' => 4, 'thu' => 4, 'thur' => 4, 'thurs' => 4,
            'friday' => 5, 'fri' => 5,
            'saturday' => 6, 'sat' => 6,
            'sunday' => 7, 'sun' => 7,
        ];
        $key = strtolower(trim((string) $value));

        return isset($map[$key]) ? $map[$key] : null;
    }

    protected function extractAvoidAfter($message)
    {
        if (preg_match('/after\s+(\d{1,2})(?::(\d{2}))?\s*(am|pm)?/i', (string) $message, $m)) {
            $hour = (int) $m[1];
            $min = isset($m[2]) ? (int) $m[2] : 0;
            $ampm = isset($m[3]) ? strtolower($m[3]) : '';
            if ($ampm === 'pm' && $hour < 12) {
                $hour += 12;
            }
            if ($ampm === 'am' && $hour === 12) {
                $hour = 0;
            }

            return sprintf('%02d:%02d', $hour, $min);
        }

        return null;
    }

    protected function extractPreferredDay($message)
    {
        $map = [
            'monday' => 1, 'tuesday' => 2, 'wednesday' => 3, 'thursday' => 4,
            'friday' => 5, 'saturday' => 6, 'sunday' => 7,
        ];
        if (preg_match('/\b(labs?|laboratory|practicals?)\b.*\b(monday|tuesday|wednesday|thursday|friday|saturday|sunday)\b/i', (string) $message, $m)) {
            return $map[strtolower($m[2])];
        }

        return null;
    }
}
