<?php

namespace App\Services\Uat;

use App\Services\PlatformDeletionService;
use App\Institution;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoSchoolService
{
    const CODE = 'OKUDEMO';
    const BROKEN_CODE = 'OKUDEMOX';

    public function load(bool $feasible = true): array
    {
        $code = $feasible ? self::CODE : self::BROKEN_CODE;
        $existing = Institution::withTrashed()->where('code', $code)->first();
        if ($existing) {
            $this->wipe($existing);
        }

        $institutionId = DB::table('institutions')->insertGetId([
            'name' => $feasible ? 'Okusoma Demonstration School' : 'Okusoma Infeasible Demonstration School',
            'code' => $code,
            'type' => 'school',
            'email' => strtolower($code).'@okusoma.test',
            'phone' => '+250700000001',
            'website' => 'https://okusoma.com',
            'address' => 'Demonstration Campus',
            'city' => 'Kigali',
            'country' => 'Rwanda',
            'language' => 'en',
            'is_active' => true,
            'subscription_status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $departmentIds = [];
        for ($i = 1; $i <= 6; $i++) {
            $departmentIds[] = DB::table('departments')->insertGetId([
                'institution_id' => $institutionId,
                'name' => 'Department '.$i,
                'code' => $code.'-D'.$i,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $programmeIds = [];
        $semesterIds = [];
        for ($i = 1; $i <= 20; $i++) {
            $departmentId = $departmentIds[($i - 1) % 6];
            $programmeId = DB::table('programmes')->insertGetId([
                'institution_id' => $institutionId,
                'department_id' => $departmentId,
                'name' => 'Form '.$i,
                'code' => $code.'-F'.$i,
                'duration_years' => 1,
                'semester_count' => 3,
                'level' => 'degree',
                'tuition_fee' => 0,
                'application_fee' => 0,
                'registration_fee' => 0,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $programmeIds[] = $programmeId;
            $semesterIds[] = DB::table('programme_semesters')->insertGetId([
                'programme_id' => $programmeId,
                'semester_number' => 1,
                'name' => 'Term 1',
                'academic_year' => '2026/2027',
                'total_semester_fee' => 0,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $subjects = ['Mathematics', 'English', 'French', 'Physics', 'Chemistry', 'Biology', 'History', 'Geography', 'ICT', 'Sports', 'Economics', 'Literature', 'Agriculture', 'Music', 'Art', 'Civics', 'Kiswahili', 'Religious Studies'];
        $teacherIds = [];
        $teacherCount = $feasible ? 35 : 4;
        for ($i = 1; $i <= $teacherCount; $i++) {
            $teacherIds[] = $this->user($institutionId, 'Demo Teacher '.$i, 'demo.teacher.'.$code.'.'.$i, 'teacher');
        }

        $roomIds = [];
        for ($i = 1; $i <= 20; $i++) {
            $roomIds[] = DB::table('tt_classrooms')->insertGetId([
                'institution_id' => $institutionId,
                'name' => 'Room '.$i,
                'building' => 'Main',
                'capacity' => 40,
                'room_type' => 'lecture_hall',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        foreach (['Science Lab 1', 'Science Lab 2'] as $name) {
            DB::table('tt_classrooms')->insert([
                'institution_id' => $institutionId,
                'name' => $name,
                'capacity' => 30,
                'room_type' => 'laboratory',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        foreach (['Computer Lab 1', 'Computer Lab 2'] as $name) {
            DB::table('tt_classrooms')->insert([
                'institution_id' => $institutionId,
                'name' => $name,
                'capacity' => 30,
                'room_type' => 'computer_lab',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('tt_settings')->updateOrInsert(
            ['institution_id' => $institutionId],
            [
                'max_weekly_teaching_hours' => 24,
                'default_lesson_minutes' => 45,
                'weeks_per_semester' => 12,
                'day_start_time' => '08:00:00',
                'day_end_time' => '15:00:00',
                'working_days' => json_encode([1, 2, 3, 4, 5]),
                'require_dean_approval' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $courseIds = [];
        foreach ($subjects as $index => $name) {
            $practical = in_array($name, ['Physics', 'Chemistry', 'Biology', 'ICT'], true);
            $courseIds[] = DB::table('tt_courses')->insertGetId([
                'institution_id' => $institutionId,
                'department_id' => $departmentIds[$index % 6],
                'code' => $code.'-S'.($index + 1),
                'name' => $name,
                'credit_hours' => 3,
                'contact_hours' => $practical ? 36 : 48,
                'practical_hours' => $practical ? 12 : 0,
                'laboratory_hours' => $practical ? 12 : 0,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ($programmeIds as $pIndex => $programmeId) {
            foreach ($courseIds as $cIndex => $courseId) {
                if ($cIndex % 3 !== $pIndex % 3) {
                    continue;
                }
                $teacherId = $teacherIds[$cIndex % count($teacherIds)];
                DB::table('tt_course_assignments')->insert([
                    'institution_id' => $institutionId,
                    'course_id' => $courseId,
                    'teacher_id' => $teacherId,
                    'classroom_id' => $roomIds[$pIndex % count($roomIds)],
                    'programme_id' => $programmeId,
                    'programme_semester_id' => $semesterIds[$pIndex],
                    'academic_year' => '2026/2027',
                    'expected_contact_hours' => 48,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        if ($feasible) {
            DB::table('tt_teacher_availability')->insert([
                'institution_id' => $institutionId,
                'teacher_id' => $teacherIds[0],
                'day_of_week' => 3,
                'is_available' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        for ($i = 1; $i <= 600; $i++) {
            $this->user($institutionId, 'Demo Student '.$i, 'demo.student.'.$code.'.'.$i, 'student');
        }
        for ($i = 1; $i <= 450; $i++) {
            $this->user($institutionId, 'Demo Guardian '.$i, 'demo.guardian.'.$code.'.'.$i, null);
        }

        return [
            'institution_id' => $institutionId,
            'code' => $code,
            'feasible' => $feasible,
            'teachers' => count($teacherIds),
            'classes' => count($programmeIds),
            'subjects' => count($courseIds),
        ];
    }

    public function reset(): array
    {
        $loaded = [];
        foreach ([self::CODE, self::BROKEN_CODE] as $code) {
            $institution = Institution::withTrashed()->where('code', $code)->first();
            if ($institution) {
                $this->wipe($institution);
                $loaded[] = $code;
            }
        }

        return ['reset' => $loaded];
    }

    protected function wipe(Institution $institution): void
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('uat_testers')) {
            DB::table('uat_testers')->where('institution_id', $institution->id)->update([
                'institution_id' => null,
                'updated_at' => now(),
            ]);
        }
        $actor = User::query()->orderBy('id')->first();
        if (! $actor) {
            DB::table('institutions')->where('id', $institution->id)->delete();

            return;
        }
        app(PlatformDeletionService::class)->deleteInstitution($institution, $actor);
    }

    protected function user(int $institutionId, string $name, string $username, ?string $role): int
    {
        $id = DB::table('users')->insertGetId([
            'institution_id' => $institutionId,
            'name' => $name,
            'username' => $username,
            'email' => $username.'@okusoma.test',
            'password' => Hash::make(Str::random(16)),
            'status' => 'active',
            'is_active' => true,
            'locale' => 'en',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        if ($role) {
            $roleId = DB::table('roles')->where('name', $role)->where('guard_name', 'api')->value('id');
            if ($roleId) {
                DB::table('model_has_roles')->insert([
                    'role_id' => $roleId,
                    'model_type' => 'App\\User',
                    'model_id' => $id,
                ]);
            }
        }

        return $id;
    }
}
