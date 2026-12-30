import axios from 'axios'

const TOKEN_KEY = 'okusoma_testing_token'

function client() {
  const api = axios.create({
    baseURL: `${window.location.origin}/api`,
    timeout: 45000,
    headers: { Accept: 'application/json' },
  })
  const token = localStorage.getItem(TOKEN_KEY)
  if (token) api.defaults.headers.common.Authorization = `Bearer ${token}`
  return api
}

export function getTestingToken() {
  return localStorage.getItem(TOKEN_KEY)
}

export function setTestingToken(token: string | null) {
  if (token) localStorage.setItem(TOKEN_KEY, token)
  else localStorage.removeItem(TOKEN_KEY)
}

export function requestTestingOtp(phone: string) {
  return client().post('/testing/otp/request', { phone })
}

export function verifyTestingOtp(phone: string, otp: string) {
  return client().post('/testing/otp/verify', { phone, otp })
}

export function fetchTestingDashboard() {
  return client().get('/testing/dashboard')
}

export function markWelcomeSeen() {
  return client().post('/testing/welcome-seen')
}

export function fetchTestingCases() {
  return client().get('/testing/cases')
}

export function fetchTestingCase(code: string) {
  return client().get(`/testing/cases/${code}`)
}

export function saveTestingCase(code: string, payload: Record<string, unknown>) {
  return client().put(`/testing/cases/${code}`, payload)
}

export function uploadTestingEvidence(code: string, file: File) {
  const body = new FormData()
  body.append('screenshot', file)
  return client().post(`/testing/cases/${code}/evidence`, body)
}

export function deleteTestingEvidence(id: number) {
  return client().delete(`/testing/evidence/${id}`)
}

export async function testingEvidenceUrl(id: number) {
  const res = await client().get(`/testing/evidence/${id}`, { responseType: 'blob' })
  return URL.createObjectURL(res.data)
}

export function chooseTestingOption(option: 'scratch' | 'demo') {
  return client().post('/testing/option', { option })
}

export function fetchTestingReport() {
  return client().get('/testing/report')
}

export function submitTestingReport() {
  return client().post('/testing/submit')
}
