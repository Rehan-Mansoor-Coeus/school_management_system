import React from 'react'
import { Routes, Route, Navigate } from 'react-router-dom'
import LoginPage from './pages/Login'
import StudentSignupPage from './pages/StudentSignupPage'
import ForgotPasswordPage from './pages/ForgotPassword'
import SetupInstitutionAdminPage from './pages/SetupInstitutionAdminPage'
import LandingPage from './landing/LandingPage'
import LandingShell from './landing/LandingShell'
import RegisterPage from './landing/pages/RegisterPage'
import PublicInstitutionsPage from './landing/pages/PublicInstitutionsPage'
import RequestInstitutionPage from './landing/pages/RequestInstitutionPage'
import ContactPage from './landing/pages/ContactPage'
import GeneralSettingsPage from './pages/GeneralSettingsPage'
import InstitutionPlatformSettingsPage from './pages/InstitutionPlatformSettingsPage'
import SystemLayout from './components/system/SystemLayout'
import SystemIndexRedirect from './components/system/SystemIndexRedirect'
import InstitutionRequestsPage from './pages/InstitutionRequestsPage'
import ApplicationsEntry from './pages/ApplicationsEntry'
import DashboardPage from './pages/Dashboard'
import SchoolAdminHelpPage from './pages/help/SchoolAdminHelpPage'
import SchoolDetailPage from './pages/superadmin/SchoolDetail'
import InstitutionsPage from './pages/superadmin/InstitutionsPage'
import PlatformUsersPage from './pages/superadmin/PlatformUsersPage'
import LicensingOverviewPage from './pages/superadmin/licensing/LicensingOverviewPage'
import LicensePlansPage from './pages/superadmin/licensing/LicensePlansPage'
import InstitutionLicensesPage from './pages/superadmin/licensing/InstitutionLicensesPage'
import ModulePricingPage from './pages/superadmin/licensing/ModulePricingPage'
import AssignLicenseWizardPage from './pages/superadmin/licensing/AssignLicenseWizardPage'
import SemesterLicensesPage from './pages/superadmin/licensing/SemesterLicensesPage'
import LicenseInvoicesPage from './pages/superadmin/licensing/LicenseInvoicesPage'
import LicensePaymentsPage from './pages/superadmin/licensing/LicensePaymentsPage'
import LicensingReportsPage from './pages/superadmin/licensing/LicensingReportsPage'
import AiKnowledgeManagerPage from './pages/superadmin/AiKnowledgeManagerPage'
import InstitutionBillingPage from './pages/InstitutionBillingPage'
import RolesAndPermissionsPage from './pages/RolesAndPermissions'
import LibraryLayout from './components/library/LibraryLayout'
import TimesheetEmployeeLayout from './components/timesheets/TimesheetEmployeeLayout'
import TimesheetAdminLayout from './components/timesheets/TimesheetAdminLayout'
import LettersModuleLayout from './components/letters/LettersModuleLayout'
import AcademicsHubLayout from './components/academics/AcademicsHubLayout'
import ModulesPage from './pages/Modules'
import InstitutionList from './modules/Institutions/pages/InstitutionList'
import DepartmentsPage from './pages/Departments'
import AcademicsPage from './pages/Academics'
import AcademicUnitsPage from './pages/academics/AcademicUnitsPage'
import AcademicSemestersPage from './pages/academics/AcademicSemestersPage'
import AcademicOrganizationPage from './pages/academics/AcademicOrganizationPage'
import PlaceholderModulePage from './pages/PlaceholderModule'
import AuditLogsPage from './pages/AuditLogsPage'
import FeesDashboardPage from './modules/fees/pages/FeesDashboardPage'
import TimesheetCategoriesPage from './pages/TimesheetCategories'
import TimesheetActivitiesPage from './pages/TimesheetActivities'
import FillTimesheetPage from './pages/FillTimesheet'
import WorkingWeekPage from './pages/WorkingWeek'
import TimesheetManageAllPage from './pages/TimesheetManageAll'
import TimesheetReportPage from './pages/TimesheetReport'
import OvertimeReportPage from './pages/OvertimeReport'
import ReportsLayout from './modules/reports/components/ReportsLayout'
import StudentReportPage from './modules/reports/pages/StudentReportPage'
import ProtectedRoute from './components/ProtectedRoute'
import MainLayout from './components/MainLayout'
import { ToastProvider } from './components/ui/ToastProvider'
import { TimesheetI18nProvider } from './hooks/useTimesheetI18n'
import { LettersI18nProvider } from './hooks/useLettersI18n'
import CreateLetterPage from './pages/letters/CreateLetterPage'
import LetterCategoriesPage from './pages/letters/LetterCategoriesPage'
import LetterListingPage from './pages/letters/LetterListingPage'
import LetterPrintPage from './pages/letters/LetterPrintPage'
import LetterVerifyPage from './pages/letters/LetterVerifyPage'
import LetterSettingsPage from './pages/letters/LetterSettingsPage'
import LetterTemplatesPage from './pages/letters/LetterTemplatesPage'
import {
  AwaitingApprovalLettersPage,
  AwaitingEditingLettersPage,
  AwaitingSignatureLettersPage,
  DownloadableLettersPage,
  PendingLettersPage,
  PrintableLettersPage,
  ReadyToSendLettersPage,
  RejectedLettersPage,
  SentLettersPage,
} from './pages/letters/LetterStatusPages'
import MessageLogsPage from './pages/letters/MessageLogsPage'
import WhatsAppSettingsPage from './pages/letters/WhatsAppSettingsPage'
import {
  AnnouncementListPage,
  AnnouncementTemplatesPage,
  CreateAnnouncementPage,
  ScheduledAnnouncementsPage,
} from './pages/letters/AnnouncementPages'
import LibraryDashboard from './pages/library/LibraryDashboard'
import LibrarySettings from './pages/library/LibrarySettings'
import BookCategories from './pages/library/BookCategories'
import RegisterBook from './pages/library/RegisterBook'
import BookCopies from './pages/library/BookCopies'
import BorrowBook from './pages/library/BorrowBook'
import BorrowRequests from './pages/library/BorrowRequests'
import BorrowedBooks from './pages/library/BorrowedBooks'
import DueForReturn from './pages/library/DueForReturn'
import OverdueBooks from './pages/library/OverdueBooks'
import FinesManagement from './pages/library/FinesManagement'
import FrequentlySignedBooks from './pages/library/FrequentlySignedBooks'
import BorrowingHistory from './pages/library/BorrowingHistory'
import StudentPendingBorrowPage from './pages/library/StudentPendingBorrowPage'
import AddUserPage from './pages/people/AddUserPage'
import PeopleEntityPage from './pages/people/PeopleEntityPage'
import CustomersPage from './pages/people/CustomersPage'
import StudentsPage from './pages/people/StudentsPage'
import TeachersPage from './pages/people/TeachersPage'
import StaffPage from './pages/people/StaffPage'
import AdmissionsLayout from './modules/admissions/components/AdmissionsLayout'
import AdmissionsOverviewPage from './modules/admissions/pages/AdmissionsOverviewPage'
import { ApplicationPage } from './modules/admissions/pages/ApplicationPage'
import MyApplicationsPage from './modules/admissions/pages/MyApplicationsPage'
import ApplicationDetailPage from './modules/admissions/pages/ApplicationDetailPage'
import EditApplicationPage from './modules/admissions/pages/EditApplicationPage'
import AllApplicationsPage from './modules/admissions/pages/AllApplicationsPage'
import RegistryPage from './modules/admissions/pages/RegistryPage'
import DepartmentPage from './modules/admissions/pages/DepartmentPage'
import RegistrarAdmissionsPage from './modules/admissions/pages/RegistrarAdmissionsPage'
import FinancePage from './modules/admissions/pages/FinancePage'
import CourseRegistrationPage from './modules/admissions/pages/CourseRegistrationPage'
import HodCourseApprovalPage from './modules/admissions/pages/HodCourseApprovalPage'
import CanteenLayout from './modules/canteen/components/CanteenLayout'
import CanteenOverviewPage from './modules/canteen/pages/CanteenOverviewPage'
import MealPlansPage from './modules/canteen/pages/MealPlansPage'
import FeedingPlansPage from './modules/canteen/pages/FeedingPlansPage'
import WalletsPage from './modules/canteen/pages/WalletsPage'
import MyWalletPage from './modules/canteen/pages/MyWalletPage'
import VerifyMealPage from './modules/canteen/pages/VerifyMealPage'
import PosPage from './modules/canteen/pages/PosPage'
import SalesPage from './modules/canteen/pages/SalesPage'
import MealAttendancePage from './modules/canteen/pages/MealAttendancePage'
import ReportsPage from './modules/canteen/pages/ReportsPage'
import CharacterCertificatesLayout, {
  CharacterCertificatesIndexPage,
  CharacterCertificatesStaffRoute,
} from './modules/characterCertificates/components/CharacterCertificatesLayout'
import CreateCertificatePage from './modules/characterCertificates/pages/CreateCertificatePage'
import CertificateDetailPage from './modules/characterCertificates/pages/CertificateDetailPage'
import MyCertificatesPage from './modules/characterCertificates/pages/MyCertificatesPage'
import HostelLayout from './modules/hostel/components/HostelLayout'
import HostelOverviewPage from './modules/hostel/pages/HostelOverviewPage'
import HostelsPage from './modules/hostel/pages/HostelsPage'
import RoomsPage from './modules/hostel/pages/RoomsPage'
import RegistrationsPage from './modules/hostel/pages/RegistrationsPage'
import AllocationsPage from './modules/hostel/pages/AllocationsPage'
import PaymentsPage from './modules/hostel/pages/PaymentsPage'
import ClearancePage from './modules/hostel/pages/ClearancePage'
import MaintenancePage from './modules/hostel/pages/MaintenancePage'
import MyHostelPage from './modules/hostel/pages/MyHostelPage'
import UsersLayout, { UsersIndexPage } from './components/users/UsersLayout'
import HrLayout from './modules/hr/components/HrLayout'
import HrOverviewPage from './modules/hr/pages/HrOverviewPage'
import HrStaffPage from './modules/hr/pages/HrStaffPage'
import HrCategoriesPage from './modules/hr/pages/HrCategoriesPage'
import HrJobsPage from './modules/hr/pages/HrJobsPage'
import HrJobDetailPage from './modules/hr/pages/HrJobDetailPage'
import HrMonthlyPayrollPage from './modules/hr/pages/HrMonthlyPayrollPage'
import HrAllowancesPage from './modules/hr/pages/HrAllowancesPage'
import HrDeductionsPage from './modules/hr/pages/HrDeductionsPage'
import HrAdvancesPage from './modules/hr/pages/HrAdvancesPage'
import HrPayslipsPage from './modules/hr/pages/HrPayslipsPage'
import HrApprovalsPage from './modules/hr/pages/HrApprovalsPage'
import HrFinancePage from './modules/hr/pages/HrFinancePage'
import HrReportsPage from './modules/hr/pages/HrReportsPage'
import HrPayrollDetailPage from './modules/hr/pages/HrPayrollDetailPage'
import HrLettersPage from './modules/hr/pages/HrLettersPage'
import TasksLayout from './modules/tasks/components/TasksLayout'
import TaskDashboardPage from './modules/tasks/pages/TaskDashboardPage'
import TaskListPage from './modules/tasks/pages/TaskListPage'
import CreateTaskPage from './modules/tasks/pages/CreateTaskPage'
import ScheduledTasksPage from './modules/tasks/pages/ScheduledTasksPage'
import TaskSettingsPage from './modules/tasks/pages/TaskSettingsPage'
import MyTasksPage from './modules/tasks/pages/MyTasksPage'
import PendingAcceptancesPage from './modules/tasks/pages/PendingAcceptancesPage'
import AttendancePage from './modules/attendance/pages/AttendancePage'
import AttendanceReportPage from './modules/attendance/pages/AttendanceReportPage'
import TaskInvitePage from './pages/TaskInvitePage'
import ContractSignPage from './pages/ContractSignPage'
import DocumentVerifyPage from './pages/DocumentVerifyPage'
import DocumentWorkflowLayout from './modules/documentWorkflow/components/DocumentWorkflowLayout'
import TimetableLayout from './modules/timetable/components/TimetableLayout'
import CoursesPage from './modules/timetable/pages/CoursesPage'
import CourseAssignmentsPage from './modules/timetable/pages/CourseAssignmentsPage'
import WorkloadPage from './modules/timetable/pages/WorkloadPage'
import AvailabilityPage from './modules/timetable/pages/AvailabilityPage'
import SchedulePage from './modules/timetable/pages/SchedulePage'
import GeneratePage from './modules/timetable/pages/GeneratePage'
import AiTimetableAssistantPage from './modules/timetable/pages/AiTimetableAssistantPage'
import ClassroomsPage from './modules/timetable/pages/ClassroomsPage'
import LessonLogPage from './modules/timetable/pages/LessonLogPage'
import StudentTimetablePage from './modules/timetable/pages/StudentTimetablePage'
import TimetableReportsPage from './modules/timetable/pages/ReportsPage'
import TimetableSettingsPage from './modules/timetable/pages/TimetableSettingsPage'
import DocumentDashboardPage from './modules/documentWorkflow/pages/DocumentDashboardPage'
import DocumentTemplatesPage from './modules/documentWorkflow/pages/DocumentTemplatesPage'
import DocumentTypesPage from './modules/documentWorkflow/pages/DocumentTypesPage'
import GenerateDocumentPage from './modules/documentWorkflow/pages/GenerateDocumentPage'
import DocumentDetailPage from './modules/documentWorkflow/pages/DocumentDetailPage'
import DocumentSettingsPage from './modules/documentWorkflow/pages/DocumentSettingsPage'
import {
  AllDocumentsPage,
  CompletedDocumentsPage,
  ExpiredDocumentsPage,
  PendingApprovalsPage,
  PendingSignaturesPage,
} from './modules/documentWorkflow/pages/DocumentStatusPages'
import ContractsLayout from './modules/contracts/components/ContractsLayout'
import ContractDashboardPage from './modules/contracts/pages/ContractDashboardPage'
import ContractsListPage from './modules/contracts/pages/ContractsListPage'
import ContractTemplatesPage from './modules/contracts/pages/ContractTemplatesPage'
import GenerateContractPage from './modules/contracts/pages/GenerateContractPage'
import ContractDetailPage from './modules/contracts/pages/ContractDetailPage'
import VerifyPayslipPage from './pages/VerifyPayslipPage'
import TestingPortalPage from './pages/testing/TestingPortalPage'
import TestingAdminPage from './pages/superadmin/TestingAdminPage'

export default function App(){
  return (
    <ToastProvider>
      <TimesheetI18nProvider>
      <LettersI18nProvider>
      <Routes>
        <Route path="/" element={<LandingPage />} />
        <Route element={<LandingShell />}>
          <Route path="register" element={<RegisterPage />} />
          <Route path="schools" element={<PublicInstitutionsPage />} />
          <Route path="request-institution" element={<RequestInstitutionPage />} />
          <Route path="contact" element={<ContactPage />} />
        </Route>

        <Route path="/admin" element={<LoginPage />} />
        <Route path="/setup-institution-admin/:token" element={<SetupInstitutionAdminPage />} />
        <Route path="/signup" element={<StudentSignupPage />} />
        <Route path="/login" element={<Navigate to="/admin" replace />} />
        <Route path="/forgot-password" element={<ForgotPasswordPage />} />
        <Route path="/letters/verify/:id" element={<LetterVerifyPage />} />
        <Route path="/verify/payslip/:code" element={<VerifyPayslipPage />} />
        <Route path="/task-invite/:token" element={<TaskInvitePage />} />
        <Route path="/contract-sign/:token" element={<ContractSignPage />} />
        <Route path="/document-verify/:code" element={<DocumentVerifyPage />} />
        <Route path="/testing" element={<TestingPortalPage />} />

        <Route element={<ProtectedRoute><MainLayout/></ProtectedRoute>}>
          <Route path="dashboard" element={<DashboardPage/>} />
          <Route path="help" element={<SchoolAdminHelpPage />} />
          <Route path="super-admin" element={<Navigate to="/super-admin/dashboard" replace />} />
          <Route path="super-admin/dashboard" element={<DashboardPage/>} />
          <Route path="super-admin/institutions" element={<InstitutionsPage />} />
          <Route path="super-admin/institutions/:id" element={<SchoolDetailPage />} />
          <Route path="super-admin/schools/:id" element={<SchoolDetailPage />} />
          <Route path="super-admin/users" element={<PlatformUsersPage />} />
          <Route path="admin/testing" element={<TestingAdminPage />} />
          <Route path="super-admin/testing" element={<TestingAdminPage />} />
          <Route path="super-admin/licensing" element={<LicensingOverviewPage />} />
          <Route path="super-admin/licensing/plans" element={<LicensePlansPage />} />
          <Route path="super-admin/licensing/module-pricing" element={<ModulePricingPage />} />
          <Route path="super-admin/licensing/assign" element={<AssignLicenseWizardPage />} />
          <Route path="super-admin/licensing/institution-licenses" element={<InstitutionLicensesPage />} />
          <Route path="super-admin/licensing/semester-licenses" element={<SemesterLicensesPage />} />
          <Route path="super-admin/licensing/invoices" element={<LicenseInvoicesPage />} />
          <Route path="super-admin/licensing/payments" element={<LicensePaymentsPage />} />
          <Route path="super-admin/licensing/reports" element={<LicensingReportsPage />} />
          <Route path="super-admin/ai-knowledge" element={<AiKnowledgeManagerPage />} />
          <Route path="general-settings" element={<Navigate to="/system/general-settings" replace />} />
          <Route path="system" element={<SystemLayout />}>
            <Route path="general-settings" element={<GeneralSettingsPage />} />
            <Route path="institution-settings" element={<InstitutionPlatformSettingsPage />} />
            <Route path="billing" element={<InstitutionBillingPage />} />
            <Route index element={<SystemIndexRedirect />} />
          </Route>
          <Route path="institution-requests" element={<InstitutionRequestsPage />} />
          <Route path="applications" element={<ApplicationsEntry />} />
          <Route path="super-admin/applications" element={<ApplicationsEntry />} />
          <Route path="users" element={<UsersLayout />}>
            <Route index element={<UsersIndexPage />} />
            <Route path="customers" element={<CustomersPage />} />
            <Route path="customers/add" element={<CustomersPage />} />
            <Route path="students" element={<StudentsPage />} />
            <Route path="students/add" element={<StudentsPage />} />
            <Route path="teachers" element={<TeachersPage />} />
            <Route path="teachers/add" element={<TeachersPage />} />
            <Route path="staff" element={<StaffPage />} />
            <Route path="staff/add" element={<StaffPage />} />
          </Route>
          <Route path="customers" element={<Navigate to="/users/customers" replace />} />
          <Route path="customers/add" element={<Navigate to="/users/customers/add" replace />} />
          <Route path="students" element={<Navigate to="/users/students" replace />} />
          <Route path="students/add" element={<Navigate to="/users/students/add" replace />} />
          <Route path="teachers" element={<Navigate to="/users/teachers" replace />} />
          <Route path="teachers/add" element={<Navigate to="/users/teachers/add" replace />} />
          <Route path="staff" element={<Navigate to="/users/staff" replace />} />
          <Route path="staff/add" element={<Navigate to="/users/staff/add" replace />} />
          <Route path="access/teachers" element={<Navigate to="/users/teachers" replace />} />
          <Route path="access/students" element={<Navigate to="/users/students" replace />} />

          <Route path="roles-permissions" element={<RolesAndPermissionsPage />} />
          <Route path="roles" element={<Navigate to="/roles-permissions" replace />} />
          <Route path="permissions" element={<Navigate to="/roles-permissions" replace />} />
          <Route path="modules" element={<ModulesPage />} />

          <Route element={<AcademicsHubLayout />}>
            <Route path="institutions" element={<InstitutionList />} />
            <Route path="academics/units" element={<AcademicUnitsPage />} />
            <Route path="departments" element={<DepartmentsPage />} />
            <Route path="academics" element={<AcademicsPage />} />
            <Route path="academics/programmes" element={<AcademicsPage initialTab="programmes" />} />
            <Route path="academics/semesters" element={<AcademicSemestersPage />} />
            <Route path="academics/subjects" element={<AcademicsPage initialTab="subjects" />} />
            <Route path="academics/organization" element={<AcademicOrganizationPage />} />
          </Route>

          <Route path="admissions" element={<AdmissionsLayout />}>
            <Route index element={<AdmissionsOverviewPage />} />
            <Route path="apply" element={<ApplicationPage />} />
            <Route path="my-applications" element={<MyApplicationsPage />} />
            <Route path="my-applications/:id" element={<ApplicationDetailPage />} />
            <Route path="applications" element={<AllApplicationsPage />} />
            <Route path="applications/:id" element={<ApplicationDetailPage />} />
            <Route path="my-applications/:id/edit" element={<EditApplicationPage />} />
            <Route path="registry" element={<RegistryPage />} />
            <Route path="department" element={<DepartmentPage />} />
            <Route path="registrar" element={<RegistrarAdmissionsPage />} />
            <Route path="finance" element={<FinancePage />} />
            <Route path="courses" element={<CourseRegistrationPage />} />
            <Route path="hod-courses" element={<HodCourseApprovalPage />} />
          </Route>

          <Route path="character-certificates" element={<CharacterCertificatesLayout />}>
            <Route index element={<CharacterCertificatesIndexPage />} />
            <Route path="create" element={<CharacterCertificatesStaffRoute><CreateCertificatePage /></CharacterCertificatesStaffRoute>} />
            <Route path="my" element={<MyCertificatesPage />} />
            <Route path=":id" element={<CharacterCertificatesStaffRoute><CertificateDetailPage /></CharacterCertificatesStaffRoute>} />
          </Route>

          <Route path="attendance" element={<AttendancePage />} />
          <Route path="attendance/report" element={<AttendanceReportPage />} />
          <Route path="results" element={<PlaceholderModulePage title="Results" />} />
          <Route path="fees" element={<FeesDashboardPage />} />
          <Route path="hr" element={<HrLayout />}>
            <Route index element={<HrOverviewPage />} />
            <Route path="staff" element={<HrStaffPage />} />
            <Route path="categories" element={<HrCategoriesPage />} />
            <Route path="jobs" element={<HrJobsPage />} />
            <Route path="jobs/:id" element={<HrJobDetailPage />} />
            <Route path="monthly-payroll" element={<HrMonthlyPayrollPage />} />
            <Route path="allowances" element={<HrAllowancesPage />} />
            <Route path="deductions" element={<HrDeductionsPage />} />
            <Route path="advances" element={<HrAdvancesPage />} />
            <Route path="payslips" element={<HrPayslipsPage />} />
            <Route path="approvals" element={<HrApprovalsPage />} />
            <Route path="finance" element={<HrFinancePage />} />
            <Route path="reports" element={<HrReportsPage />} />
            <Route path="letters" element={<HrLettersPage />} />
            <Route path="payroll-runs/:id" element={<HrPayrollDetailPage />} />
          </Route>
          <Route path="assets" element={<PlaceholderModulePage title="Assets" />} />
          <Route path="tasks" element={<TasksLayout />}>
            <Route index element={<TaskDashboardPage />} />
            <Route path="all" element={<TaskListPage />} />
            <Route path="create" element={<CreateTaskPage />} />
            <Route path="scheduled" element={<ScheduledTasksPage />} />
            <Route path="settings" element={<TaskSettingsPage />} />
            <Route path="my" element={<MyTasksPage />} />
            <Route path="pending" element={<PendingAcceptancesPage />} />
          </Route>

          <Route path="library" element={<LibraryLayout />}>
            <Route index element={<LibraryDashboard />} />
            <Route path="settings" element={<LibrarySettings />} />
            <Route path="categories" element={<BookCategories />} />
            <Route path="books" element={<RegisterBook />} />
            <Route path="copies" element={<BookCopies />} />
            <Route path="borrow" element={<BorrowBook />} />
            <Route path="requests" element={<BorrowRequests />} />
            <Route path="borrowed" element={<BorrowedBooks />} />
            <Route path="due" element={<DueForReturn />} />
            <Route path="overdue" element={<OverdueBooks />} />
            <Route path="fines" element={<FinesManagement />} />
            <Route path="frequently-signed" element={<FrequentlySignedBooks />} />
            <Route path="history" element={<BorrowingHistory />} />
            <Route path="pending" element={<StudentPendingBorrowPage />} />
          </Route>

          <Route path="hostel" element={<HostelLayout />}>
            <Route index element={<HostelOverviewPage />} />
            <Route path="hostels" element={<HostelsPage />} />
            <Route path="rooms" element={<RoomsPage />} />
            <Route path="registrations" element={<RegistrationsPage />} />
            <Route path="allocations" element={<AllocationsPage />} />
            <Route path="payments" element={<PaymentsPage />} />
            <Route path="clearance" element={<ClearancePage />} />
            <Route path="maintenance" element={<MaintenancePage />} />
            <Route path="my" element={<MyHostelPage />} />
          </Route>
          <Route path="canteen" element={<CanteenLayout />}>
            <Route index element={<CanteenOverviewPage />} />
            <Route path="meals" element={<MealPlansPage />} />
            <Route path="feeding-plans" element={<FeedingPlansPage />} />
            <Route path="wallets" element={<WalletsPage />} />
            <Route path="my-wallet" element={<MyWalletPage />} />
            <Route path="pos" element={<PosPage />} />
            <Route path="sales" element={<SalesPage />} />
            <Route path="verify" element={<VerifyMealPage />} />
            <Route path="attendance" element={<MealAttendancePage />} />
            <Route path="reports" element={<ReportsPage />} />
          </Route>
          <Route path="notifications" element={<PlaceholderModulePage title="Notifications" />} />
          <Route path="audit" element={<AuditLogsPage />} />

          <Route path="reports" element={<ReportsLayout />}>
            <Route index element={<Navigate to="/reports/students" replace />} />
            <Route path="students" element={<StudentReportPage />} />
          </Route>

          <Route path="contracts" element={<ContractsLayout />}>
            <Route index element={<ContractDashboardPage />} />
            <Route path="list" element={<ContractsListPage />} />
            <Route path="list/:id" element={<ContractDetailPage />} />
            <Route path="templates" element={<ContractTemplatesPage />} />
            <Route path="generate" element={<GenerateContractPage />} />
          </Route>

          <Route path="document-workflow" element={<DocumentWorkflowLayout />}>
            <Route index element={<DocumentDashboardPage />} />
            <Route path="documents" element={<AllDocumentsPage />} />
            <Route path="documents/:id" element={<DocumentDetailPage />} />
            <Route path="templates" element={<DocumentTemplatesPage />} />
            <Route path="generate" element={<GenerateDocumentPage />} />
            <Route path="pending-signatures" element={<PendingSignaturesPage />} />
            <Route path="pending-approvals" element={<PendingApprovalsPage />} />
            <Route path="completed" element={<CompletedDocumentsPage />} />
            <Route path="expired" element={<ExpiredDocumentsPage />} />
            <Route path="types" element={<DocumentTypesPage />} />
            <Route path="settings" element={<DocumentSettingsPage />} />
          </Route>

          <Route path="timetable" element={<TimetableLayout />}>
            <Route index element={<Navigate to="/timetable/courses" replace />} />
            <Route path="courses" element={<CoursesPage />} />
            <Route path="assignments" element={<CourseAssignmentsPage />} />
            <Route path="workload" element={<WorkloadPage />} />
            <Route path="availability" element={<AvailabilityPage />} />
            <Route path="schedule" element={<SchedulePage />} />
            <Route path="generate" element={<GeneratePage />} />
            <Route path="ai-assistant" element={<AiTimetableAssistantPage />} />
            <Route path="classrooms" element={<ClassroomsPage />} />
            <Route path="lessons" element={<LessonLogPage />} />
            <Route path="my" element={<StudentTimetablePage />} />
            <Route path="reports" element={<TimetableReportsPage />} />
            <Route path="settings" element={<TimetableSettingsPage />} />
          </Route>

          <Route element={<TimesheetEmployeeLayout />}>
            <Route path="timesheets/activities/create" element={<TimesheetActivitiesPage />} />
            <Route path="timesheets/fill" element={<FillTimesheetPage />} />
            <Route path="timesheets/working-week" element={<WorkingWeekPage />} />
          </Route>

          <Route element={<TimesheetAdminLayout />}>
            <Route path="timesheets/admin/categories" element={<TimesheetCategoriesPage />} />
            <Route path="timesheets/admin/manage-all" element={<TimesheetManageAllPage />} />
            <Route path="timesheets/admin/reports" element={<TimesheetReportPage />} />
            <Route path="timesheets/admin/overtime-report" element={<OvertimeReportPage />} />
          </Route>

          <Route path="letters" element={<LettersModuleLayout />}>
            <Route index element={<Navigate to="/letters/listing" replace />} />
            <Route path="listing" element={<LetterListingPage />} />
            <Route path="create" element={<CreateLetterPage />} />
            <Route path="edit/:id" element={<CreateLetterPage />} />
            <Route path="templates" element={<LetterTemplatesPage />} />
            <Route path="sent" element={<SentLettersPage />} />
            <Route path="pending" element={<PendingLettersPage />} />
            <Route path="categories" element={<LetterCategoriesPage />} />
            <Route path="settings" element={<LetterSettingsPage />} />
            <Route path="rejected" element={<RejectedLettersPage />} />
            <Route path="awaiting-editing" element={<AwaitingEditingLettersPage />} />
            <Route path="awaiting-approval" element={<AwaitingApprovalLettersPage />} />
            <Route path="awaiting-signature" element={<AwaitingSignatureLettersPage />} />
            <Route path="ready-to-send" element={<ReadyToSendLettersPage />} />
            <Route path="print" element={<PrintableLettersPage />} />
            <Route path="download" element={<DownloadableLettersPage />} />
            <Route path="announcements/create" element={<CreateAnnouncementPage />} />
            <Route path="announcements/templates" element={<AnnouncementTemplatesPage />} />
            <Route path="announcements/scheduled" element={<ScheduledAnnouncementsPage />} />
            <Route path="announcements" element={<AnnouncementListPage />} />
            <Route path="message-logs" element={<MessageLogsPage />} />
            <Route path="whatsapp-settings" element={<WhatsAppSettingsPage />} />
          </Route>
          <Route path="letters/print-view/:id" element={<LetterPrintPage />} />

          {/* People (recipients for letters) */}
          <Route path="people/users/add" element={<AddUserPage />} />
          <Route path="people/:entity/add" element={<PeopleEntityPage />} />
          <Route path="people/:entity" element={<PeopleEntityPage />} />
        </Route>

        <Route path="*" element={<Navigate to="/" replace />} />
      </Routes>
      </LettersI18nProvider>
      </TimesheetI18nProvider>
    </ToastProvider>
  )
}
