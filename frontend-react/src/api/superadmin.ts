import api from './client'
import type { CurrentLicense } from './licensing'

export type LicenseInfo = CurrentLicense & {
  // Flat legacy fields still returned by the API for compatibility
  plan: string | CurrentLicense['plan']
  status: string
  started_at: string | null
  expires_at: string | null
}

export type SchoolStats = {
  total_users: number
  login_accounts: number
  students: number
  teachers: number
  staff: number
  admins: number
  modules_enabled: number
  applications_total: number
  programmes: number
  departments: number
  courses: number
  semesters: number
  subjects: number
  academic_years: number
}

export type SchoolSummary = {
  id: number
  name: string
  code: string
  type: string
  email: string | null
  phone: string | null
  city: string | null
  country: string | null
  is_active: boolean
  logo_url: string | null
  created_at: string | null
  license: LicenseInfo
  stats: SchoolStats
}

export type SchoolAdmin = {
  id: number
  name: string
  email: string
  username: string | null
  status: string | null
  roles: string[]
  can_delete?: boolean
  created_at: string | null
}

export type PlatformOverview = {
  total_schools: number
  active_schools: number
  inactive_schools: number
  expired_licenses: number
  expiring_soon: number
  total_users: number
  total_login_accounts: number
  total_students: number
  plans: Record<string, number>
}

export type SchoolDetail = {
  institution: SchoolSummary
  license: LicenseInfo
  current_license?: LicenseInfo
  stats: SchoolStats
  admins: SchoolAdmin[]
  modules: { key: string; name: string; enabled: boolean }[]
}

export type PlatformUser = {
  id: number
  name: string
  email: string
  username: string | null
  status: string | null
  account_type: 'super_admin' | 'institution_admin' | 'user'
  can_delete?: boolean
  roles: string[]
  institution_id: number | null
  institution: { id: number; name: string; code: string } | null
  created_at: string | null
}

export type InstitutionDashboard = {
  institution: SchoolSummary
  license: LicenseInfo
  stats: SchoolStats
}

export function fetchPlatformOverview() {
  return api.get<PlatformOverview>('/super-admin/overview')
}

export function fetchSchools(params?: { search?: string; status?: string }) {
  return api.get<{ data: SchoolSummary[] }>('/super-admin/schools', { params })
}

export function fetchSchool(id: number) {
  return api.get<SchoolDetail>(`/super-admin/schools/${id}`)
}

export function createSchool(payload: Record<string, unknown>) {
  return api.post('/super-admin/schools', payload)
}

export function updateSchoolLicense(id: number, payload: Record<string, unknown>) {
  return api.put(`/super-admin/schools/${id}/license`, payload)
}

export function recordSchoolLicensePayment(id: number, payload: { amount: number; note?: string }) {
  return api.post(`/super-admin/schools/${id}/license/payments`, payload)
}

export function createSchoolAdmin(id: number, payload: Record<string, unknown>) {
  return api.post(`/super-admin/schools/${id}/admins`, payload)
}

export function createSchoolStudent(id: number, payload: Record<string, unknown>) {
  return api.post(`/super-admin/schools/${id}/students`, payload)
}

export function fetchPlatformUsers(params?: { type?: string; search?: string; institution_id?: number }) {
  return api.get<{ data: PlatformUser[] }>('/super-admin/users', { params })
}

export function createPlatformUser(payload: Record<string, unknown>) {
  return api.post<{ message: string; user: PlatformUser }>('/super-admin/users', payload)
}

export function fetchInstitutionDashboard() {
  return api.get<InstitutionDashboard>('/institution-dashboard')
}

export function switchIntoInstitution(id: number) {
  return api.post(`/super-admin/switch-institution/${id}`)
}

export function returnToPlatform() {
  return api.post('/super-admin/return-to-platform')
}

export function deleteSchool(id: number, confirmation: string) {
  return api.delete(`/super-admin/schools/${id}`, { data: { confirmation } })
}

export function deletePlatformUser(id: number) {
  return api.delete(`/super-admin/users/${id}`)
}

export function deleteInstitutionRequest(id: number) {
  return api.delete(`/super-admin/institution-requests/${id}`)
}

export function deleteLicensePlan(id: number) {
  return api.delete(`/super-admin/license-plans/${id}`)
}
