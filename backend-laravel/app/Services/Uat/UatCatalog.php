<?php

namespace App\Services\Uat;

class UatCatalog
{
    public static function cases(): array
    {
        $rows = array_merge(
            self::stage('Website and authentication', 'critical', [
                ['001', 'Open Okusoma website', 'Open the Okusoma home page and wait for it to load.', 'The website loads with the school name, menus and main buttons.', '/'],
                ['002', 'Test navigation menus', 'Open each main menu link on the home page.', 'Every menu link opens the correct page.', '/'],
                ['003', 'Test registration', 'Open Create an account. Use demonstration details only.', 'The registration form works, or it clearly says what is required.', '/signup'],
                ['004', 'Test OTP delivery', 'Request a login code on an authorised test phone.', 'The WhatsApp code arrives.', '/admin'],
                ['005', 'Enter incorrect OTP', 'Enter a wrong code on purpose.', 'Access is rejected.', '/admin'],
                ['006', 'Test login', 'Sign in with an authorised test account.', 'The correct dashboard opens.', '/admin'],
                ['007', 'Test logout', 'Use Sign Out.', 'The session ends and login returns.', '/dashboard'],
                ['008', 'Test account recovery', 'Open Forgot password and follow the steps with a test account.', 'Access can be restored securely.', '/forgot-password'],
                ['009', 'Test mobile responsiveness', 'Open the home page and login page on a phone.', 'Pages stay usable on a phone.', '/'],
                ['010', 'Test browser refresh', 'Save a form, refresh, and check the information is still there.', 'Saved information is retained.', '/dashboard'],
            ]),
            self::stage('School configuration', 'high', [
                ['011', 'Create school', 'Use only the assigned testing school. Do not edit a live customer school.', 'The testing school is available.', '/super-admin/institutions'],
                ['012', 'Enter school details', 'Enter the school name, address and contacts, then save.', 'The information is saved.', '/system/institution-settings'],
                ['013', 'Upload school logo', 'Upload a demonstration logo.', 'The logo is displayed.', '/system/institution-settings'],
                ['014', 'Configure school letterhead', 'Open letter settings and preview the letterhead.', 'A letterhead preview is generated.', '/letters/settings'],
                ['015', 'Configure school motto', 'Enter the school motto and save.', 'The motto is displayed.', '/system/institution-settings'],
                ['016', 'Configure school contacts', 'Save telephone, email and website.', 'The contact details are saved.', '/system/institution-settings'],
                ['017', 'Configure academic year', 'Create or activate an academic year.', 'The academic year is available.', '/academics'],
                ['018', 'Configure terms or semesters', 'Create the terms or semesters.', 'The correct periods are created.', '/academics/semesters'],
                ['019', 'Configure grading system', 'Open Results. If the page is not ready, choose Unable to test.', 'Grading rules are saved, or the page is not yet available.', '/results'],
                ['020', 'Configure school calendar', 'Open the working week or academic calendar.', 'The calendar is displayed.', '/timesheets/working-week'],
                ['021', 'Configure working days', 'Set the school working days.', 'The working days are saved.', '/timetable/settings'],
                ['022', 'Configure opening and closing times', 'Set opening and closing times.', 'The hours are applied.', '/timetable/settings'],
                ['023', 'Configure holidays', 'Record a holiday if the calendar supports it.', 'The holiday is recognised, or mark Not applicable.', '/academics'],
                ['024', 'Edit school information', 'Change one school detail and refresh.', 'The change is retained.', '/system/institution-settings'],
            ]),
            self::stage('Academic structure', 'high', [
                ['025', 'Create departments', 'Create a demonstration department.', 'The department is available.', '/departments'],
                ['026', 'Create educational levels', 'Open educational levels.', 'The levels are available.', '/academics/organization'],
                ['027', 'Create classes', 'Create a demonstration class or programme.', 'The class is created.', '/academics/programmes'],
                ['028', 'Create class sections', 'Create a section linked to a class.', 'The section is linked.', '/academics/semesters'],
                ['029', 'Create programmes', 'Create a demonstration programme.', 'The programme is saved.', '/academics/programmes'],
                ['030', 'Create courses and subjects', 'Create a subject and a timetable course.', 'The course is available.', '/timetable/courses'],
                ['031', 'Assign subjects to classes', 'Assign a course to a class.', 'The correct subjects are displayed.', '/timetable/assignments'],
                ['032', 'Assign course coefficients', 'Enter credit values and save.', 'The values are retained.', '/timetable/courses'],
                ['033', 'Define weekly teaching hours', 'Enter weekly contact hours.', 'The hours are saved.', '/timetable/courses'],
                ['034', 'Configure compulsory subjects', 'Mark a subject as required if the screen allows it.', 'The rule is applied, or mark Not applicable.', '/academics/subjects'],
                ['035', 'Configure optional subjects', 'Mark a subject as optional if the screen allows it.', 'The choice is available, or mark Not applicable.', '/academics/subjects'],
                ['036', 'Edit academic structure', 'Edit a department or course and save.', 'The change is reflected.', '/academics'],
                ['037', 'Attempt duplicate entries', 'Try to create the same code twice.', 'The duplicate is prevented.', '/departments'],
            ]),
            self::stage('Staff and teachers', 'high', [
                ['038', 'Register a teacher', 'Create a demonstration teacher in the testing school.', 'The teacher is created.', '/users/teachers/add'],
                ['039', 'Upload teacher photograph', 'Upload a photograph if the form allows it.', 'The image is displayed, or mark Not applicable.', '/users/teachers'],
                ['040', 'Assign teacher to department', 'Link the teacher to a department.', 'The department is updated.', '/users/teachers'],
                ['041', 'Assign subjects', 'Assign a course to the teacher.', 'The subjects are linked.', '/timetable/assignments'],
                ['042', 'Assign classes', 'Assign the teacher to a class.', 'The classes are linked.', '/timetable/assignments'],
                ['043', 'Assign class master', 'Record a class responsibility if the screen exists.', 'The responsibility is recorded, or mark Not applicable.', '/users/teachers'],
                ['044', 'Configure teacher availability', 'Set the days and hours the teacher can teach.', 'Availability is saved.', '/timetable/availability'],
                ['045', 'Configure maximum teaching hours', 'Set the weekly teaching limit.', 'The limit is saved.', '/timetable/settings'],
                ['046', 'Configure part-time teachers', 'Restrict a teacher to selected days.', 'The restriction is applied.', '/timetable/availability'],
                ['047', 'Register administrative staff', 'Create a demonstration staff member.', 'The staff member is created.', '/users/staff/add'],
                ['048', 'Assign user permissions', 'Give a test user a role.', 'The correct access is granted.', '/roles-permissions'],
                ['049', 'Edit teacher information', 'Edit the teacher and save.', 'The change is retained.', '/users/teachers'],
                ['050', 'Disable teacher account', 'Disable a demonstration teacher.', 'The account can no longer sign in.', '/users/teachers'],
                ['051', 'Import teachers', 'Look for teacher import. If none exists, mark Not applicable.', 'Valid records import, or the case is Not applicable.', '/users/teachers'],
            ]),
            self::stage('Students and parents', 'high', [
                ['052', 'Register student', 'Create a demonstration student with fictional details.', 'The student is created.', '/users/students/add'],
                ['053', 'Generate admission number', 'Confirm the student receives a unique number.', 'A unique number is assigned.', '/users/students'],
                ['054', 'Upload student photograph', 'Upload a photograph if the form allows it.', 'The image is displayed, or mark Not applicable.', '/users/students'],
                ['055', 'Assign student to class', 'Place the student in a class.', 'The class is updated.', '/users/students'],
                ['056', 'Register parent or guardian', 'Create a demonstration guardian if the screen exists.', 'The guardian is created, or mark Not applicable.', '/users/customers'],
                ['057', 'Link parent to student', 'Link the guardian if the screen exists.', 'The relationship is established, or mark Not applicable.', '/users/students'],
                ['058', 'Link multiple children', 'Link a second child if supported.', 'The children are displayed, or mark Not applicable.', '/users/customers'],
                ['059', 'Import students', 'Look for student import.', 'Records import, or mark Not applicable.', '/users/students'],
                ['060', 'Edit student details', 'Edit a demonstration student and save.', 'The changes are saved.', '/users/students'],
                ['061', 'Transfer student', 'Move a student to another class if supported.', 'The class is updated, or mark Not applicable.', '/users/students'],
                ['062', 'Search student', 'Search by the demonstration student name.', 'The correct record is returned.', '/users/students'],
                ['063', 'Filter students', 'Use an available student filter.', 'The correct results are displayed.', '/users/students'],
                ['064', 'Generate student ID card', 'Look for a printable student card.', 'A card is generated, or mark Not applicable.', '/users/students'],
            ]),
            self::stage('Fees and finance', 'high', [
                ['065', 'Create fee categories', 'Create a demonstration fee item.', 'The category is saved.', '/fees'],
                ['066', 'Assign fees to classes', 'Assign a demonstration fee.', 'The fee is applied.', '/admissions/finance'],
                ['067', 'Generate student bill', 'Open a demonstration bill. Do not pay real money.', 'The amount is displayed.', '/fees'],
                ['068', 'Record full payment', 'Record a demonstration payment that clears a test balance.', 'The balance is cleared.', '/admissions/finance'],
                ['069', 'Record partial payment', 'Record a smaller demonstration payment.', 'The remaining balance is correct.', '/admissions/finance'],
                ['070', 'Apply discount', 'Apply a demonstration discount if allowed.', 'The amount is recalculated, or mark Not applicable.', '/fees'],
                ['071', 'Generate receipt', 'Generate a receipt for the demonstration payment.', 'The receipt is generated.', '/fees'],
                ['072', 'Print receipt', 'Print or preview the receipt.', 'The receipt shows school branding.', '/fees'],
                ['073', 'View outstanding balances', 'Open outstanding balances.', 'The balances are accurate.', '/fees'],
                ['074', 'Generate financial report', 'Open a finance report.', 'The totals reconcile.', '/fees'],
                ['075', 'Export financial report', 'Export a report if export exists.', 'A valid export is generated, or mark Not applicable.', '/fees'],
                ['076', 'Test payment reversal permissions', 'Confirm only an authorised user can reverse a demonstration payment.', 'Only authorised users are permitted.', '/admissions/finance'],
            ]),
            self::stage('Attendance', 'high', [
                ['ATT01', 'Create daily attendance', 'Open attendance and start a demonstration day.', 'The attendance page opens.', '/attendance'],
                ['ATT02', 'Mark students present', 'Mark a demonstration student present.', 'The present mark is saved.', '/attendance'],
                ['ATT03', 'Mark students absent', 'Mark a demonstration student absent.', 'The absent mark is saved.', '/attendance'],
                ['ATT04', 'Mark late arrivals', 'Mark a late arrival if allowed.', 'The late mark is saved, or mark Not applicable.', '/attendance'],
                ['ATT05', 'Edit attendance', 'Change a saved mark.', 'The change is retained.', '/attendance'],
                ['ATT06', 'Record teacher attendance', 'Look for teacher attendance.', 'It is recorded, or mark Not applicable.', '/attendance'],
                ['ATT07', 'Daily attendance report', 'Open the daily report.', 'The report is accurate.', '/attendance/report'],
                ['ATT08', 'Monthly attendance report', 'Open a monthly view if available.', 'The figures are accurate, or mark Not applicable.', '/attendance/report'],
                ['ATT09', 'Absence notifications', 'Check absence notices for test recipients only.', 'The notice is sent or clearly unavailable.', '/attendance'],
                ['ATT10', 'Attendance statistics', 'Compare totals with the marks you entered.', 'The statistics match.', '/attendance/report'],
            ]),
            self::stage('Examinations and results', 'medium', [
                ['EX01', 'Create examination periods', 'Open Results. If it is not ready, choose Unable to test.', 'The period is created, or the page is not yet available.', '/results'],
                ['EX02', 'Create assessments', 'Create an assessment if the screen exists.', 'The assessment is saved, or mark Unable to test.', '/results'],
                ['EX03', 'Assign assessment weights', 'Assign weights if the screen exists.', 'The weights are saved, or mark Unable to test.', '/results'],
                ['EX04', 'Enter student marks', 'Enter demonstration marks if the screen exists.', 'The marks are saved, or mark Unable to test.', '/results'],
                ['EX05', 'Import marks', 'Import marks if supported.', 'Marks import, or mark Not applicable.', '/results'],
                ['EX06', 'Edit marks', 'Edit a demonstration mark.', 'The change is saved, or mark Unable to test.', '/results'],
                ['EX07', 'Reject invalid scores', 'Enter a score above the maximum.', 'The invalid score is rejected, or mark Unable to test.', '/results'],
                ['EX08', 'Subject averages', 'Check an average against your own calculation.', 'The average is correct, or mark Unable to test.', '/results'],
                ['EX09', 'Weighted averages', 'Check a weighted average.', 'The average is correct, or mark Unable to test.', '/results'],
                ['EX10', 'Class averages', 'Check a class average.', 'The average is correct, or mark Unable to test.', '/results'],
                ['EX11', 'Rankings', 'Check rankings if used.', 'The ranking is correct, or mark Not applicable.', '/results'],
                ['EX12', 'Generate grades', 'Generate grades from marks.', 'Grades match the rules, or mark Unable to test.', '/results'],
                ['EX13', 'Teacher comments', 'Add a teacher comment if supported.', 'The comment is saved, or mark Not applicable.', '/results'],
                ['EX14', 'Principal comments', 'Add a principal comment if supported.', 'The comment is saved, or mark Not applicable.', '/results'],
                ['EX15', 'Generate report cards', 'Generate a demonstration report card.', 'The card is generated, or mark Unable to test.', '/results'],
                ['EX16', 'Print report cards', 'Print one report card.', 'The card is complete, or mark Unable to test.', '/results'],
                ['EX17', 'Class report cards', 'Generate cards for a class.', 'Every card is generated, or mark Unable to test.', '/results'],
                ['EX18', 'Publish results', 'Publish demonstration results.', 'Authorised users can see them, or mark Unable to test.', '/results'],
                ['EX19', 'Parent access to results', 'Sign in as a demonstration parent if that role exists.', 'The parent sees only linked children, or mark Not applicable.', '/admin'],
                ['EX20', 'Promotion decisions', 'Check a promotion decision if supported.', 'The decision matches the rules, or mark Not applicable.', '/results'],
            ]),
            self::stage('Communication', 'high', [
                ['COM01', 'WhatsApp notifications', 'Send a notice to an authorised test number only.', 'The message is delivered or a clear failure is shown.', '/letters/whatsapp-settings'],
                ['COM02', 'SMS notifications', 'Check whether SMS is available.', 'SMS works, or mark Not applicable.', '/letters/message-logs'],
                ['COM03', 'Email notifications', 'Check whether email notices are available.', 'Email works, or mark Not applicable.', '/letters/message-logs'],
                ['COM04', 'Internal messaging', 'Open notifications.', 'Messages can be read.', '/notifications'],
                ['COM05', 'School announcements', 'Create a demonstration announcement for test recipients only.', 'The announcement is saved.', '/letters/announcements'],
                ['COM06', 'Parent notifications', 'Send a notice to one demonstration parent if supported.', 'Only that recipient is targeted, or mark Not applicable.', '/letters/announcements'],
                ['COM07', 'Class notifications', 'Send a class notice to test recipients only.', 'The notice is recorded, or mark Not applicable.', '/letters/announcements'],
                ['COM08', 'Staff notifications', 'Send a staff notice to a test recipient.', 'The notice is recorded, or mark Not applicable.', '/letters/announcements'],
                ['COM09', 'Fee reminders', 'Check fee reminders. Do not message real parents.', 'The reminder is available, or mark Not applicable.', '/fees'],
                ['COM10', 'Attendance alerts', 'Check absence alerts for a demonstration student.', 'The alert is available, or mark Not applicable.', '/attendance'],
                ['COM11', 'Examination notifications', 'Check result notifications.', 'The notification is available, or mark Not applicable.', '/results'],
                ['COM12', 'Timetable publication notifications', 'Publish a demonstration timetable and check for a notice.', 'The notice is sent or clearly unavailable.', '/timetable/schedule'],
                ['COM13', 'Delivery status', 'Open message logs.', 'Delivery status and failures are visible.', '/letters/message-logs'],
            ]),
            self::stage('Roles and permissions', 'critical', [
                ['ROL01', 'Super Administrator', 'Open Institutions as the platform administrator.', 'Platform administration is available.', '/super-admin/institutions'],
                ['ROL02', 'School Administrator', 'Sign in as a demonstration school administrator.', 'Only the assigned school can be managed.', '/dashboard'],
                ['ROL03', 'Principal', 'Sign in as a principal if that role exists.', 'Academic oversight is available, or mark Not applicable.', '/dashboard'],
                ['ROL04', 'Teacher', 'Sign in as a demonstration teacher.', 'Only assigned classes are available.', '/timetable/my'],
                ['ROL05', 'Class Master', 'Sign in as a class master if that role exists.', 'Only the assigned class can be managed, or mark Not applicable.', '/dashboard'],
                ['ROL06', 'Accountant', 'Sign in as a finance officer.', 'Only authorised finance operations are available.', '/fees'],
                ['ROL07', 'Student', 'Sign in as a demonstration student.', 'The student sees only their own information.', '/dashboard'],
                ['ROL08', 'Parent', 'Sign in as a demonstration parent if that role exists.', 'The parent sees only linked children, or mark Not applicable.', '/dashboard'],
                ['ROL09', 'Tester access', 'Confirm this portal opens only after the WhatsApp phone code.', 'A wrong code is rejected, and a correct code opens the saved testing progress.', '/testing'],
                ['ROL10', 'School isolation', 'Try to open another school record.', 'The other school is refused.', '/dashboard'],
            ]),
            self::stage('AI timetable', 'critical', [
                ['TT01', 'Load existing classes', 'Open timetable generation and confirm classes are listed.', 'All classes are retrieved.', '/timetable/generate'],
                ['TT02', 'Load teachers', 'Open course assignments.', 'Assigned teachers are retrieved.', '/timetable/assignments'],
                ['TT03', 'Load subjects', 'Open timetable courses.', 'The correct subjects are retrieved.', '/timetable/courses'],
                ['TT04', 'Configure teaching periods', 'Set lesson length and school hours.', 'The periods are calculated.', '/timetable/settings'],
                ['TT05', 'Configure breaks', 'Check that lessons do not cover a configured break.', 'Breaks are protected, or mark Not applicable.', '/timetable/schedule'],
                ['TT06', 'Restrict teacher availability', 'Mark a teacher unavailable on one day and generate again.', 'The restriction is respected.', '/timetable/availability'],
                ['TT07', 'Assign double periods', 'Give a practical course enough hours and generate.', 'Consecutive lessons appear where required.', '/timetable/generate'],
                ['TT08', 'Shared laboratory', 'Create a laboratory and generate.', 'The laboratory is not double-booked.', '/timetable/classrooms'],
                ['TT09', 'Generate timetable', 'Generate the timetable.', 'A complete timetable is produced, or a clear reason is shown.', '/timetable/generate'],
                ['TT10', 'Teacher clashes', 'Check that no teacher is in two places at once.', 'Zero teacher conflicts.', '/timetable/schedule'],
                ['TT11', 'Class clashes', 'Check that no class has two subjects at once.', 'Zero class conflicts.', '/timetable/schedule'],
                ['TT12', 'Room clashes', 'Check that no room is used twice at once.', 'Zero room conflicts.', '/timetable/schedule'],
                ['TT13', 'Weekly subject hours', 'Compare generated lessons with required hours.', 'Required periods are allocated for feasible data.', '/timetable/schedule'],
                ['TT14', 'Teacher workload', 'Open the workload page.', 'Each teacher is within the limit.', '/timetable/workload'],
                ['TT15', 'Lock selected lessons', 'Approve a lesson, regenerate, and confirm it stays.', 'Locked lessons are preserved.', '/timetable/schedule'],
                ['TT16', 'Generate an alternative', 'Generate again with different instructions.', 'A valid alternative or a clear explanation is shown.', '/timetable/ai-assistant'],
                ['TT17', 'AI modification', 'Ask the assistant for a change such as morning Mathematics.', 'The change is validated before it is applied.', '/timetable/ai-assistant'],
                ['TT18', 'Impossible requirements', 'Remove enough teachers or rooms that a full timetable cannot be made.', 'A clear feasibility warning is shown.', '/timetable/generate'],
                ['TT19', 'Remove required teacher', 'Remove the only teacher for a subject and generate.', 'The missing resource is identified.', '/timetable/assignments'],
                ['TT20', 'Restore teacher', 'Assign the teacher again and generate.', 'Generation works when the data is feasible.', '/timetable/generate'],
                ['TT21', 'Manually move lesson', 'Move a lesson to a free period.', 'The change is saved.', '/timetable/schedule'],
                ['TT22', 'Conflicting manual move', 'Try to move a lesson onto a busy teacher or room.', 'The invalid move is prevented.', '/timetable/schedule'],
                ['TT23', 'Download class timetable', 'Download or print one class timetable.', 'A branded print view is produced.', '/timetable/reports'],
                ['TT24', 'Download teacher timetable', 'Download or print one teacher timetable.', 'The teacher schedule is correct.', '/timetable/reports'],
                ['TT25', 'Download master timetable', 'Download or print the whole school timetable.', 'The complete schedule is included.', '/timetable/reports'],
                ['TT26', 'Export Excel', 'Export the timetable if Excel is available.', 'A spreadsheet is generated, or mark Not applicable.', '/timetable/reports'],
                ['TT27', 'Print timetable', 'Print the timetable and check the layout.', 'Columns are readable and branding is present.', '/timetable/reports'],
                ['TT28', 'Publish timetable', 'Approve or publish the timetable.', 'Authorised users can see it.', '/timetable/schedule'],
                ['TT29', 'Teacher view', 'Sign in as the demonstration teacher.', 'The teacher sees the correct timetable.', '/timetable/my'],
                ['TT30', 'Student view', 'Sign in as a demonstration student.', 'The student sees the correct class timetable.', '/timetable/my'],
                ['TT31', 'Restore previous version', 'Restore the previous timetable if the button is available.', 'The previous timetable is restored.', '/timetable/generate'],
                ['TT32', 'School letterhead', 'Check logo, name, contacts and motto on a printed timetable.', 'The branding is correct.', '/timetable/reports'],
            ]),
            self::stage('Other modules', 'medium', [
                ['LIB01', 'Register a book', 'Register a demonstration library book.', 'The book is saved.', '/library/books'],
                ['LIB02', 'Borrow and return', 'Issue and return a demonstration book.', 'The loan is recorded.', '/library/borrow'],
                ['HOS01', 'Hostel rooms', 'Open Hostel rooms.', 'Rooms are listed, or mark Not applicable.', '/hostel/rooms'],
                ['CAN01', 'Canteen', 'Open Canteen. Do not take real money.', 'The page opens, or mark Not applicable.', '/canteen'],
                ['HR01', 'HR staff', 'Open HR staff.', 'Staff records are listed.', '/hr/staff'],
                ['TS01', 'Fill a timesheet', 'Save a demonstration timesheet entry.', 'The entry is saved.', '/timesheets/fill'],
                ['TS02', 'Timesheet approval', 'Open timesheet management if your role allows it.', 'The page works, or mark Not applicable.', '/timesheets/admin/manage-all'],
                ['TSK01', 'Create a task', 'Create a demonstration task.', 'The task is saved.', '/tasks/create'],
                ['LET01', 'Create a letter', 'Create a demonstration letter.', 'The letter is saved.', '/letters/create'],
                ['LET02', 'Print a letter', 'Preview a letter.', 'The letter shows the letterhead.', '/letters/print'],
                ['ADM01', 'Admissions list', 'Open admissions applications.', 'The workflow opens.', '/admissions/applications'],
                ['ADM02', 'Admission letter', 'Open an admitted demonstration application.', 'The letter is available, or mark Not applicable.', '/admissions/applications'],
                ['CHR01', 'Character certificates', 'Open character certificates.', 'The page opens.', '/character-certificates'],
                ['CON01', 'Contracts', 'Open the contracts list.', 'Contracts are listed.', '/contracts/list'],
                ['DOC01', 'Document workflow', 'Open documents.', 'Documents are listed.', '/document-workflow/documents'],
                ['SET01', 'Settings', 'Open settings.', 'Settings load.', '/system/general-settings'],
                ['HLP01', 'Help', 'Open Help.', 'The guide is readable.', '/help'],
                ['AUD01', 'Audit logs', 'Open audit logs if your role allows it.', 'Recent actions are listed, or mark Not applicable.', '/audit'],
            ])
        );

        return $rows;
    }

    public static function find(string $code): ?array
    {
        foreach (self::cases() as $case) {
            if ($case['code'] === $code) {
                return $case;
            }
        }

        return null;
    }

    public static function modules(): array
    {
        $modules = [];
        foreach (self::cases() as $case) {
            $modules[$case['module']] = true;
        }

        return array_keys($modules);
    }

    protected static function stage(string $module, string $severity, array $items): array
    {
        $cases = [];
        foreach ($items as $item) {
            $cases[] = [
                'code' => $item[0],
                'module' => $module,
                'activity' => $item[1],
                'instructions' => [
                    $item[2],
                    'Use demonstration records only. Do not change a live customer school.',
                    'If the screen is missing, choose Unable to test or Not applicable and explain why.',
                ],
                'expected' => $item[3],
                'path' => $item[4],
                'severity' => $severity,
            ];
        }

        return $cases;
    }
}
