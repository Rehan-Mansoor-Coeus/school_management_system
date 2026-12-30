import { type ComponentType, useState } from 'react'
import { NavLink, useLocation, useNavigate } from 'react-router-dom'
import { useSidebarSection } from '../hooks/useSidebarSection'
import {
  Award,
  BarChart3,
  Bell,
  Building2,
  CalendarDays,
  HelpCircle,
  MessageCircle,
  CheckSquare,
  Clock,
  CreditCard,
  FileStack,
  FileText,
  GraduationCap,
  Home,
  KeyRound,
  Layers,
  LayoutDashboard,
  Library,
  Mail,
  Megaphone,
  Power,
  Package,
  Puzzle,
  ScrollText,
  Server,
  Settings,
  Shield,
  User,
  UserCog,
  Users,
  UtensilsCrossed,
  Wallet,
} from 'lucide-react'
import { useTimesheetI18n } from '../hooks/useTimesheetI18n'
import { helpT } from '../i18n/help'
import { useLettersI18n } from '../hooks/useLettersI18n'
import { useAuth } from '../context/AuthContext'
import { ACCESS_CONTROL_PERMISSIONS, MODULE_MENU_PERMISSIONS } from '../utils/accessControl'
import { publicFileUrl } from '../utils/publicFileUrl'
import api from '../api/client'
import { clearStoredSession } from '../utils/authSession'
import { useToast } from './ui/ToastProvider'
import ChangePasswordModal from './ui/ChangePasswordModal'

type SidebarItem = {
  label: string
  path: string
  icon: ComponentType<{ className?: string }>
  permissions?: string[]
}

type ModuleItem = SidebarItem & { key: string }

const navItems: SidebarItem[] = [
  { label: 'Dashboard', path: '/dashboard', icon: LayoutDashboard },
]

const systemItems: SidebarItem[] = [
  { label: 'General Settings', path: '/system/general-settings', icon: Settings, permissions: ['manage_modules', 'modules.view'] },
  { label: 'Platform Settings', path: '/system/institution-settings', icon: Settings, permissions: ['institutions.edit', 'institutions.settings', 'institutions.view'] },
  { label: 'Subscription & Billing', path: '/system/billing', icon: CreditCard, permissions: ['institutions.edit', 'institutions.settings', 'institutions.view'] },
]

const accessItems: SidebarItem[] = [
  {
    label: 'Users',
    path: '/users',
    icon: Users,
    permissions: ['users.view', 'view_users', 'manage_users', 'view_customers', 'view_students', 'view_teachers', 'view_staff'],
  },
  {
    label: 'Roles & Permissions',
    path: '/roles-permissions',
    icon: UserCog,
    permissions: ['view_roles', 'manage_roles', 'view_permissions'],
  },
  { label: 'Modules', path: '/modules', icon: Puzzle, permissions: ['modules.view', 'modules.manage', 'manage_modules'] },
  { label: 'Institution Requests', path: '/institution-requests', icon: Building2, permissions: ['institutions.view', 'institutions.create'] },
  { label: 'Roles', path: '/roles', icon: UserCog, permissions: ['roles.view', 'view_roles', 'manage_roles', 'roles.manage'] },
  { label: 'Permissions', path: '/permissions', icon: KeyRound, permissions: ['permissions.view', 'view_permissions', 'manage_roles', 'permissions.manage'] },
]

const moduleItems: ModuleItem[] = [
  { key: 'attendance', label: 'Attendance', path: '/attendance', icon: Clock },
  { key: 'results', label: 'Results', path: '/results', icon: Award },
  { key: 'fees', label: 'Fees & Payments', path: '/fees', icon: Wallet },
  { key: 'hr', label: 'HR & Payroll', path: '/hr', icon: CreditCard },
  { key: 'assets', label: 'Assets', path: '/assets', icon: Package },
  { key: 'hostel', label: 'Hostel', path: '/hostel', icon: Home },
  { key: 'canteen', label: 'Canteen', path: '/canteen', icon: UtensilsCrossed },
  { key: 'notifications', label: 'Notifications', path: '/notifications', icon: Bell },
  { key: 'audit', label: 'Audit Logs', path: '/audit', icon: ScrollText },
]

const reportItems: SidebarItem[] = [
  { label: 'Student Report', path: '/reports/students', icon: GraduationCap, permissions: ['reports.view', 'reports.students.view', 'reports.manage', 'admissions.view', 'admissions.manage'] },
]

function linkClass(isActive: boolean, nested = false) {
  return [
    'relative flex items-center gap-2.5 rounded-xl px-4 py-2.5 text-sm font-medium transition',
    nested ? 'pl-6' : '',
    isActive ? 'bg-[#eab308] text-[#1e3a5f] shadow-sm' : 'text-white hover:bg-[#2a4a73]/70',
  ].join(' ')
}

function iconClass(isActive: boolean) {
  return `h-4 w-4 shrink-0 ${isActive ? 'text-[#1e3a5f]' : 'text-[#eab308]'}`
}

function roleBadgeLabel(roles: string[], isPlatformSuperAdmin: boolean) {
  if (isPlatformSuperAdmin) return 'SUPER ADMIN'
  const first = roles[0]
  if (!first) return 'USER'
  return first.replace(/[-_]/g, ' ').toUpperCase()
}

function SidebarAccountFooter() {
  const navigate = useNavigate()
  const { pushToast } = useToast()
  const { user, userRoles, isPlatformSuperAdmin, clearAuth } = useAuth()
  const [passwordOpen, setPasswordOpen] = useState(false)

  const displayName = String(user?.name || user?.username || 'Account')
  const initial = displayName.trim().charAt(0).toUpperCase() || 'A'
  const badge = roleBadgeLabel(userRoles, isPlatformSuperAdmin)

  const signOut = async () => {
    try {
      await api.post('/auth/logout')
    } catch {
      // ignore network failure during logout
    }
    clearStoredSession()
    clearAuth()
    navigate('/admin')
    pushToast('Logged out successfully.', 'info')
  }

  return (
    <div className="mt-3 shrink-0 border-t border-[#2a4a73] pt-4">
      <div className="mb-3 flex items-center gap-3 px-2">
        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#eab308] text-sm font-bold text-[#1e3a5f]">
          {initial}
        </span>
        <div className="min-w-0">
          <p className="truncate text-sm font-medium text-white">{displayName}</p>
          <span className="mt-1 inline-flex rounded-full bg-[#eab308] px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-[#1e3a5f]">
            {badge}
          </span>
        </div>
      </div>
      <button
        type="button"
        onClick={() => setPasswordOpen(true)}
        className="flex w-full items-center gap-2.5 rounded-xl px-4 py-2.5 text-left text-sm font-medium text-white hover:bg-[#2a4a73]/70"
      >
        <User className="h-4 w-4 shrink-0 text-[#eab308]" aria-hidden="true" />
        My Profile
      </button>
      <button
        type="button"
        onClick={signOut}
        className="flex w-full items-center gap-2.5 rounded-xl px-4 py-2.5 text-left text-sm font-medium text-[#f5a3a3] hover:bg-[#2a4a73]/70"
      >
        <Power className="h-4 w-4 shrink-0" aria-hidden="true" />
        Sign Out
      </button>
      <ChangePasswordModal open={passwordOpen} onClose={() => setPasswordOpen(false)} />
    </div>
  )
}

function SidebarLink({ item, nested = false }: { item: SidebarItem; nested?: boolean }) {
  const Icon = item.icon
  return (
    <NavLink to={item.path} end={item.path === '/dashboard'} className={({ isActive }) => linkClass(isActive, nested)}>
      {({ isActive }) => (
        <>
          <Icon className={iconClass(isActive)} aria-hidden="true" />
          <span className="truncate">{item.label}</span>
        </>
      )}
    </NavLink>
  )
}

const platformNavItems: SidebarItem[] = [
  { label: 'Dashboard', path: '/super-admin/dashboard', icon: LayoutDashboard },
  { label: 'Institutions', path: '/super-admin/institutions', icon: Building2 },
  { label: 'Users', path: '/super-admin/users', icon: Users },
  { label: 'Applications', path: '/applications', icon: FileStack },
  { label: 'Licenses & Billing', path: '/super-admin/licensing', icon: CreditCard },
  { label: 'License Plans', path: '/super-admin/licensing/plans', icon: Layers },
  { label: 'Module Pricing', path: '/super-admin/licensing/module-pricing', icon: Puzzle },
  { label: 'Assign License', path: '/super-admin/licensing/assign', icon: FileText },
  { label: 'Institution Licenses', path: '/super-admin/licensing/institution-licenses', icon: FileText },
  { label: 'Semester Licenses', path: '/super-admin/licensing/semester-licenses', icon: FileText },
  { label: 'Invoices', path: '/super-admin/licensing/invoices', icon: CreditCard },
  { label: 'Payments', path: '/super-admin/licensing/payments', icon: CreditCard },
  { label: 'Licensing Reports', path: '/super-admin/licensing/reports', icon: Layers },
  { label: 'AI Knowledge Manager', path: '/super-admin/ai-knowledge', icon: MessageCircle },
  { label: 'Institution Requests', path: '/institution-requests', icon: Building2 },
  { label: 'Roles & Permissions', path: '/roles-permissions', icon: UserCog },
  { label: 'Platform Settings', path: '/system/general-settings', icon: Settings },
  { label: 'System Testing', path: '/admin/testing', icon: HelpCircle },
  { label: 'Help', path: '/help', icon: HelpCircle },
]

export default function Sidebar() {
  const { t, locale } = useTimesheetI18n()
  const { t: tLetters } = useLettersI18n()
  const {
    institution,
    enabledModules,
    canAccess,
    hasPermission,
    hasAnyPermission,
    isAdmin,
    userRoles,
    isPlatformContext,
    isPlatformSuperAdmin,
    actingAsSuperAdmin,
    activeInstitution,
  } = useAuth()
  const location = useLocation()

  // Platform operators never see school modules (Timetable, etc.) until they switch into a school.
  if (isPlatformSuperAdmin && isPlatformContext) {
    return (
      <aside className="flex h-full flex-col overflow-hidden bg-[#1e3a5f] px-4 py-6 text-white">
        <div className="mb-6 shrink-0">
          <div className="text-2xl font-bold tracking-tight text-[#eab308]">Okusoma Super Admin</div>
          <div className="text-sm text-blue-100">Platform Administration</div>
          <div className="mt-2 text-xs text-blue-200">No institution selected</div>
        </div>
        <nav className="min-h-0 flex-1 space-y-2 overflow-y-auto overscroll-contain pr-1">
          {platformNavItems.map((item) => (
            <SidebarLink key={`${item.label}-${item.path}`} item={item} />
          ))}
        </nav>
        <SidebarAccountFooter />
      </aside>
    )
  }

  const safeEnabledModules = Array.isArray(enabledModules) ? enabledModules : []

  const canUseModule = (key: string) => {
    if (!safeEnabledModules.includes(key)) return false
    const permissions = MODULE_MENU_PERMISSIONS[key]
    if (!permissions?.length) return true
    return canAccess({ permissions })
  }

  const visibleAccessItems = accessItems.filter((item) => canAccess({ permissions: item.permissions }))
  const showAccessControl = canAccess({ permissions: ACCESS_CONTROL_PERMISSIONS }) && visibleAccessItems.length > 0

  const showTimesheetEmployee = safeEnabledModules.includes('timesheets') && canAccess({
    permissions: ['create_timesheet_activity', 'fill_timesheet', 'manage_own_working_week', 'timesheets.create_entry', 'timesheets.view_own', 'timesheets.manage'],
  })
  const showTimesheetAdmin = safeEnabledModules.includes('timesheets') && canAccess({
    permissions: ['view_timesheet_reports', 'view_all_timesheets', 'manage_timesheet_categories', 'timesheets.report', 'timesheets.manage', 'timesheets.review'],
  })
  const showTaskManager = safeEnabledModules.includes('tasks') && canAccess({
    permissions: ['tasks.view', 'tasks.create', 'tasks.assign', 'tasks.manage'],
  })
  const visibleReportItems = reportItems.filter((item) => canAccess({ permissions: item.permissions }))
  const showReports = safeEnabledModules.includes('reports') && visibleReportItems.length > 0
  const showContracts = safeEnabledModules.includes('contracts') && canAccess({
    permissions: ['contracts.view', 'contracts.manage', 'contracts.generate', 'contracts.templates.manage'],
  })
  const showDocumentWorkflow = safeEnabledModules.includes('document_workflow') && canAccess({
    permissions: ['documents.view', 'documents.manage', 'documents.generate', 'documents.types.view', 'documents.templates.manage'],
  })
  const timetablePermissions = MODULE_MENU_PERMISSIONS.timetable
  // Platform SA roles must not unlock school Timetable unless acting inside an institution.
  const canViewTimetable =
    isAdmin() ||
    (actingAsSuperAdmin && (userRoles.includes('super-admin') || userRoles.includes('system-super-admin'))) ||
    (!isPlatformSuperAdmin && userRoles.includes('super-admin')) ||
    hasAnyPermission(timetablePermissions)
  const showTimetable =
    canViewTimetable &&
    (safeEnabledModules.includes('timetable')
      || (actingAsSuperAdmin && isPlatformSuperAdmin)
      || (!isPlatformSuperAdmin && (isAdmin() || userRoles.includes('super-admin'))))
  const timetableActive = location.pathname.startsWith('/timetable')
  const showOperations = showTimesheetEmployee || showTimesheetAdmin || showTaskManager

  const canViewLetters = hasPermission('view_letters_menu') || hasPermission('create_letters')
  const canViewAnnouncements = hasPermission('view_announcements') || hasPermission('create_announcements')
  const showLettersModule = safeEnabledModules.includes('letters') && (canViewLetters || canViewAnnouncements)

  const showLibrary = safeEnabledModules.includes('library') && canAccess({
    permissions: ['view_library_menu', 'view_library_reports', 'borrow_books', 'approve_borrow_requests'],
  })

  const showAcademics = ['institutions', 'departments', 'academics'].some((key) => canUseModule(key))

  const showAdmissions = canUseModule('admissions') && canAccess({
    permissions: ['admissions.view', 'admissions.apply', 'admissions.manage', 'admissions.registry.review', 'admissions.department.review', 'admissions.registrar.admit', 'admissions.finance.verify', 'admissions.courses.register', 'admissions.hod.approve'],
  })
  const showApplications = showAdmissions

  const showCertificates = canUseModule('character_certificates') && canAccess({
    permissions: ['character_certificates.view', 'character_certificates.manage', 'character_certificates.issue'],
  })

  const visibleModuleItems = moduleItems.filter((item) => canUseModule(item.key))
  const showModulesSection = visibleModuleItems.length > 0

  const visibleSystemItems = systemItems.filter((item) => {
    if (item.path === '/system/general-settings') {
      return isPlatformSuperAdmin || userRoles.includes('super-admin') || userRoles.includes('system-super-admin')
    }
    if (item.path === '/system/institution-settings' || item.path === '/system/billing') {
      if (isPlatformContext && isPlatformSuperAdmin) return false
      return canAccess({ permissions: item.permissions })
    }
    return canAccess({ permissions: item.permissions })
  })
  const showSystemSection = visibleSystemItems.length > 0

  const [accessOpen, setAccessOpen] = useSidebarSection(false, ['/users', '/roles-permissions', '/roles', '/permissions', '/modules'])
  const [systemOpen, setSystemOpen] = useSidebarSection(false, ['/system'])
  const [operationsOpen, setOperationsOpen] = useSidebarSection(false, ['/timesheets', '/tasks'])
  const [reportsOpen, setReportsOpen] = useSidebarSection(false, ['/reports'])
  const [contractsOpen, setContractsOpen] = useSidebarSection(false, ['/contracts'])
  const [documentWorkflowOpen, setDocumentWorkflowOpen] = useSidebarSection(false, ['/document-workflow'])
  const [lettersOpen, setLettersOpen] = useSidebarSection(false, ['/letters'])
  const [modulesOpen, setModulesOpen] = useSidebarSection(false, visibleModuleItems.map((item) => item.path))

  const displayInstitution = activeInstitution || institution
  const institutionName = (displayInstitution?.name as string) || 'School Management'
  const institutionSubtitle = actingAsSuperAdmin
    ? 'Managed by Super Admin'
    : ((displayInstitution?.acronym as string) || (displayInstitution?.code as string) || '')

  const employeePath = '/timesheets/fill'
  const adminPath = '/timesheets/admin/reports'
  const academicsPath = '/institutions'
  const academicsActive = ['/institutions', '/departments', '/academics'].some((p) => location.pathname.startsWith(p))
  const admissionsActive = location.pathname.startsWith('/admissions')
  const certificatesActive = location.pathname.startsWith('/character-certificates')

  return (
    <aside className="flex h-full flex-col overflow-hidden bg-[#1e3a5f] px-4 py-6 text-white">
      <div className="mb-6 shrink-0">
        {displayInstitution?.logo_url ? (
          <img src={publicFileUrl(String(displayInstitution.logo_url)) || String(displayInstitution.logo_url)} alt={institutionName} className="mb-3 h-12 w-auto max-w-full object-contain" />
        ) : null}
        <div className="text-2xl font-bold tracking-tight text-[#eab308]">{institutionName}</div>
        {institutionSubtitle ? <div className="text-sm text-blue-100">{institutionSubtitle}</div> : null}
      </div>

      <nav className="min-h-0 flex-1 space-y-2 overflow-y-auto overscroll-contain pr-1">
        {navItems.map((item) => (
          <SidebarLink key={item.path} item={item} />
        ))}

        {showTimetable && (
          <NavLink to="/timetable" className={() => linkClass(timetableActive)}>
            {() => (
              <>
                <CalendarDays className={iconClass(timetableActive)} aria-hidden="true" />
                <span className="truncate">Time Table</span>
              </>
            )}
          </NavLink>
        )}

        {showApplications && (
          <NavLink to="/applications" className={({ isActive }) => linkClass(isActive || location.pathname.startsWith('/admissions/my-applications') || location.pathname.startsWith('/admissions/applications'))}>
            {({ isActive }) => {
              const active = isActive || location.pathname.startsWith('/admissions/my-applications') || location.pathname.startsWith('/admissions/applications')
              return (
                <>
                  <FileStack className={iconClass(active)} aria-hidden="true" />
                  <span className="truncate">Applications</span>
                </>
              )
            }}
          </NavLink>
        )}

        {showAccessControl && (
          <>
            <button
              type="button"
              onClick={() => setAccessOpen((v) => !v)}
              className="flex w-full items-center justify-between rounded-xl px-4 py-3 text-left text-sm font-medium text-blue-100 hover:bg-[#2a4a73]/70"
            >
              <span className="flex items-center gap-2.5">
                <Shield className="h-4 w-4 text-[#eab308]" aria-hidden="true" />
                Access Control
              </span>
              <span className={`transition ${accessOpen ? 'rotate-180' : ''}`}>▾</span>
            </button>
            {accessOpen && visibleAccessItems.map((item) => (
              <SidebarLink key={item.path} item={item} nested />
            ))}
          </>
        )}

        {showOperations && (
          <>
            <button
              type="button"
              onClick={() => setOperationsOpen((v) => !v)}
              className="mt-2 flex w-full items-center justify-between rounded-xl px-4 py-3 text-left text-sm font-medium text-blue-100 hover:bg-[#2a4a73]/70"
            >
              <span className="flex items-center gap-2.5">
                <BarChart3 className="h-4 w-4 text-[#eab308]" aria-hidden="true" />
                {t('operations')}
              </span>
              <span className={`transition ${operationsOpen ? 'rotate-180' : ''}`}>▾</span>
            </button>
            {operationsOpen && (
              <div className="space-y-1">
                {showTimesheetEmployee && (
                  <NavLink to={employeePath} className={({ isActive }) => linkClass(isActive, true)}>
                    {({ isActive }) => (
                      <>
                        <Clock className={iconClass(isActive)} aria-hidden="true" />
                        <span className="truncate">{t('timesheetsEmployee')}</span>
                      </>
                    )}
                  </NavLink>
                )}
                {showTaskManager && (
                  <NavLink to="/tasks" className={({ isActive }) => linkClass(isActive, true)}>
                    {({ isActive }) => (
                      <>
                        <CheckSquare className={iconClass(isActive)} aria-hidden="true" />
                        <span className="truncate">Task Manager</span>
                      </>
                    )}
                  </NavLink>
                )}
                {showTimesheetAdmin && (
                  <NavLink to={adminPath} className={({ isActive }) => linkClass(isActive, true)}>
                    {({ isActive }) => (
                      <>
                        <BarChart3 className={iconClass(isActive)} aria-hidden="true" />
                        <span className="truncate">{t('timeSheetAdmin')}</span>
                      </>
                    )}
                  </NavLink>
                )}
              </div>
            )}
          </>
        )}

        {showReports && (
          <>
            <button
              type="button"
              onClick={() => setReportsOpen((v) => !v)}
              className="mt-2 flex w-full items-center justify-between rounded-xl px-4 py-3 text-left text-sm font-medium text-blue-100 hover:bg-[#2a4a73]/70"
            >
              <span className="flex items-center gap-2.5">
                <BarChart3 className="h-4 w-4 text-[#eab308]" aria-hidden="true" />
                Reports
              </span>
              <span className={`transition ${reportsOpen ? 'rotate-180' : ''}`}>▾</span>
            </button>
            {reportsOpen && (
              <div className="space-y-1">
                {visibleReportItems.map((item) => (
                  <SidebarLink key={item.path} item={item} nested />
                ))}
              </div>
            )}
          </>
        )}

        {showContracts && (
          <>
            <button
              type="button"
              onClick={() => setContractsOpen((v) => !v)}
              className="mt-2 flex w-full items-center justify-between rounded-xl px-4 py-3 text-left text-sm font-medium text-blue-100 hover:bg-[#2a4a73]/70"
            >
              <span className="flex items-center gap-2.5">
                <FileStack className="h-4 w-4 text-[#eab308]" aria-hidden="true" />
                Contract Management
              </span>
              <span className={`transition ${contractsOpen ? 'rotate-180' : ''}`}>▾</span>
            </button>
            {contractsOpen && (
              <div className="space-y-1">
                <NavLink to="/contracts" end className={({ isActive }) => linkClass(isActive, true)}>
                  {({ isActive }) => (
                    <>
                      <BarChart3 className={iconClass(isActive)} aria-hidden="true" />
                      <span className="truncate">Dashboard</span>
                    </>
                  )}
                </NavLink>
                <NavLink to="/contracts/list" className={({ isActive }) => linkClass(isActive, true)}>
                  {({ isActive }) => (
                    <>
                      <FileStack className={iconClass(isActive)} aria-hidden="true" />
                      <span className="truncate">All Contracts</span>
                    </>
                  )}
                </NavLink>
                <NavLink to="/contracts/templates" className={({ isActive }) => linkClass(isActive, true)}>
                  {({ isActive }) => (
                    <>
                      <FileText className={iconClass(isActive)} aria-hidden="true" />
                      <span className="truncate">Templates</span>
                    </>
                  )}
                </NavLink>
                <NavLink to="/contracts/generate" className={({ isActive }) => linkClass(isActive, true)}>
                  {({ isActive }) => (
                    <>
                      <FileStack className={iconClass(isActive)} aria-hidden="true" />
                      <span className="truncate">Generate</span>
                    </>
                  )}
                </NavLink>
              </div>
            )}
          </>
        )}

        {showDocumentWorkflow && (
          <>
            <button
              type="button"
              onClick={() => setDocumentWorkflowOpen((v) => !v)}
              className="mt-2 flex w-full items-center justify-between rounded-xl px-4 py-3 text-left text-sm font-medium text-blue-100 hover:bg-[#2a4a73]/70"
            >
              <span className="flex items-center gap-2.5">
                <ScrollText className="h-4 w-4 text-[#eab308]" aria-hidden="true" />
                Document Workflow
              </span>
              <span className={`transition ${documentWorkflowOpen ? 'rotate-180' : ''}`}>▾</span>
            </button>
            {documentWorkflowOpen && (
              <div className="space-y-1">
                {[
                  { to: '/document-workflow', label: 'Dashboard', icon: BarChart3, end: true },
                  { to: '/document-workflow/templates', label: 'Templates', icon: FileText },
                  { to: '/document-workflow/generate', label: 'Generate Document', icon: FileStack },
                  { to: '/document-workflow/pending-signatures', label: 'Pending Signatures', icon: FileText },
                  { to: '/document-workflow/pending-approvals', label: 'Pending Approvals', icon: FileText },
                  { to: '/document-workflow/completed', label: 'Completed Documents', icon: FileText },
                  { to: '/document-workflow/expired', label: 'Expired Documents', icon: ScrollText },
                  { to: '/document-workflow/types', label: 'Document Types', icon: Puzzle },
                  { to: '/document-workflow/settings', label: 'Settings', icon: Settings },
                ].map((item) => {
                  const Icon = item.icon
                  return (
                    <NavLink key={item.to} to={item.to} end={item.end} className={({ isActive }) => linkClass(isActive, true)}>
                      {({ isActive }) => (
                        <>
                          <Icon className={iconClass(isActive)} aria-hidden="true" />
                          <span className="truncate">{item.label}</span>
                        </>
                      )}
                    </NavLink>
                  )
                })}
              </div>
            )}
          </>
        )}

        {showLettersModule && (
          <>
            <button
              type="button"
              onClick={() => setLettersOpen((v) => !v)}
              className="mt-2 flex w-full items-center justify-between rounded-xl px-4 py-3 text-left text-sm font-medium text-blue-100 hover:bg-[#2a4a73]/70"
            >
              <span className="flex items-center gap-2.5">
                <Mail className="h-4 w-4 text-[#eab308]" aria-hidden="true" />
                {tLetters('moduleTitle')}
              </span>
              <span className={`transition ${lettersOpen ? 'rotate-180' : ''}`}>▾</span>
            </button>
            {lettersOpen && (
              <div className="space-y-1">
                {canViewAnnouncements && (
                  <NavLink to="/letters/announcements" className={({ isActive }) => linkClass(isActive, true)}>
                    {({ isActive }) => (
                      <>
                        <Megaphone className={iconClass(isActive)} aria-hidden="true" />
                        <span className="truncate">{tLetters('announcementsSection')}</span>
                      </>
                    )}
                  </NavLink>
                )}
                {canViewLetters && (
                  <NavLink to="/letters/listing" className={({ isActive }) => linkClass(isActive, true)}>
                    {({ isActive }) => (
                      <>
                        <Mail className={iconClass(isActive)} aria-hidden="true" />
                        <span className="truncate">{tLetters('lettersSection')}</span>
                      </>
                    )}
                  </NavLink>
                )}
              </div>
            )}
          </>
        )}

        {showLibrary && (
          <NavLink to="/library" className={({ isActive }) => linkClass(isActive)}>
            {({ isActive }) => (
              <>
                <Library className={iconClass(isActive)} aria-hidden="true" />
                <span className="truncate">Library</span>
              </>
            )}
          </NavLink>
        )}

        {showAcademics && (
          <NavLink to={academicsPath} className={() => linkClass(academicsActive)}>
            {() => (
              <>
                <GraduationCap className={iconClass(academicsActive)} aria-hidden="true" />
                <span className="truncate">Academics</span>
              </>
            )}
          </NavLink>
        )}

        {showAdmissions && (
          <NavLink to="/admissions" className={() => linkClass(admissionsActive)}>
            {() => (
              <>
                <GraduationCap className={iconClass(admissionsActive)} aria-hidden="true" />
                <span className="truncate">Admissions</span>
              </>
            )}
          </NavLink>
        )}

        {showCertificates && (
          <NavLink to="/character-certificates" className={() => linkClass(certificatesActive)}>
            {() => (
              <>
                <Award className={iconClass(certificatesActive)} aria-hidden="true" />
                <span className="truncate">Certificates</span>
              </>
            )}
          </NavLink>
        )}

        {showModulesSection && (
          <>
            <button
              type="button"
              onClick={() => setModulesOpen((current) => !current)}
              className="flex w-full items-center justify-between rounded-xl px-4 py-3 text-left text-sm font-medium text-blue-100 hover:bg-[#2a4a73]/70"
            >
              <span className="flex items-center gap-2.5">
                <Puzzle className="h-4 w-4 text-[#eab308]" aria-hidden="true" />
                Modules
              </span>
              <span className={`transition ${modulesOpen ? 'rotate-180' : ''}`}>▾</span>
            </button>
            {modulesOpen && visibleModuleItems.map((item) => (
              <SidebarLink key={item.path} item={item} nested />
            ))}
          </>
        )}

        {showSystemSection && (
          <>
            <button
              type="button"
              onClick={() => setSystemOpen((v) => !v)}
              className="mt-2 flex w-full items-center justify-between rounded-xl px-4 py-3 text-left text-sm font-medium text-blue-100 hover:bg-[#2a4a73]/70"
            >
              <span className="flex items-center gap-2.5">
                <Server className="h-4 w-4 text-[#eab308]" aria-hidden="true" />
                System
              </span>
              <span className={`transition ${systemOpen ? 'rotate-180' : ''}`}>▾</span>
            </button>
            {systemOpen && visibleSystemItems.map((item) => (
              <SidebarLink key={item.path} item={item} nested />
            ))}
          </>
        )}

        <NavLink to="/help" className={({ isActive }) => linkClass(isActive)}>
          {({ isActive }) => (
            <>
              <HelpCircle className={iconClass(isActive)} aria-hidden="true" />
              <span className="truncate">{helpT('menu', locale)}</span>
            </>
          )}
        </NavLink>
      </nav>
      <SidebarAccountFooter />
    </aside>
  )
}
