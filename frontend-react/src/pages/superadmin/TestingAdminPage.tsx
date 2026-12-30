import { useEffect, useState } from 'react'
import { Navigate } from 'react-router-dom'
import api from '../../api/client'
import { useAuth } from '../../context/AuthContext'
import { formatApiError } from '../../utils/apiError'

export default function TestingAdminPage() {
  const { isPlatformSuperAdmin, isPlatformContext } = useAuth()
  const [data, setData] = useState<any>(null)
  const [error, setError] = useState('')
  const [form, setForm] = useState({ name: 'Nasrah', phone: '' })
  const [detail, setDetail] = useState<any>(null)

  const load = async () => {
    const res = await api.get('/super-admin/testing/overview')
    setData(res.data)
  }

  useEffect(() => {
    load().catch((err) => setError(formatApiError(err, 'Unable to load testing.')))
  }, [])

  if (!(isPlatformSuperAdmin && isPlatformContext)) return <Navigate to="/dashboard" replace />

  return (
    <div className="space-y-6 p-6">
      <div className="rounded-2xl bg-[#1e3a5f] p-6 text-white">
        <p className="text-sm text-blue-100">System Testing & Quality Assurance</p>
        <h1 className="mt-1 text-2xl font-semibold">Testing dashboard</h1>
        <p className="mt-2 text-sm text-blue-100">Anyone can open https://okusoma.com/testing with their phone number. Follow saved progress and review failed cases here. You can still add a tester or disable access.</p>
      </div>
      {error && <p className="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700">{error}</p>}
      <div className="rounded-2xl bg-white p-5 shadow-sm">
        <h2 className="font-semibold">Add tester</h2>
        <div className="mt-3 flex flex-wrap gap-2">
          <input className="rounded-xl border px-3 py-2 text-sm" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} placeholder="Name" />
          <input className="rounded-xl border px-3 py-2 text-sm" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} placeholder="Phone number" />
          <button className="rounded-xl bg-[#1e3a5f] px-4 py-2 text-sm font-semibold text-white" onClick={async () => {
            try {
              await api.post('/super-admin/testing/testers', form)
              setForm({ name: '', phone: '' })
              await load()
            } catch (err) { setError(formatApiError(err, 'Could not add tester.')) }
          }}>Register tester</button>
          <button className="rounded-xl border px-4 py-2 text-sm" onClick={async () => { await api.post('/super-admin/testing/demo-school'); await load() }}>Load Demonstration School</button>
          <button className="rounded-xl border px-4 py-2 text-sm" onClick={async () => { await api.post('/super-admin/testing/demo-school/reset'); await load() }}>Reset Demonstration School</button>
        </div>
      </div>
      <div className="overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table className="w-full text-left text-sm">
          <thead><tr className="border-b text-xs uppercase text-slate-500"><th className="px-4 py-3">Tester</th><th>Progress</th><th>Passed</th><th>Failed</th><th>Partial</th><th>Blocked</th><th>Status</th><th></th></tr></thead>
          <tbody>
            {(data?.testers || []).map((tester: any) => (
              <tr key={tester.id} className="border-b">
                <td className="px-4 py-3">{tester.name}<div className="text-xs text-slate-500">{tester.phone}</div></td>
                <td>{tester.progress}%</td>
                <td>{tester.counts.passed}</td>
                <td>{tester.counts.failed}</td>
                <td>{tester.counts.partial}</td>
                <td>{tester.counts.blocked}</td>
                <td>{tester.status}</td>
                <td className="space-x-2 px-2">
                  <button className="text-[#1e3a5f]" onClick={async () => {
                    const code = tester.current_case_code || '001'
                    const res = await api.get(`/super-admin/testing/testers/${tester.id}/cases/${code}`)
                    setDetail(res.data)
                  }}>Open</button>
                  <button className="text-rose-700" onClick={async () => { await api.put(`/super-admin/testing/testers/${tester.id}`, { reset: true }); await load() }}>Reset</button>
                  <button onClick={async () => { await api.put(`/super-admin/testing/testers/${tester.id}`, { enabled: !tester.enabled }); await load() }}>{tester.enabled ? 'Disable' : 'Enable'}</button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      <div className="rounded-2xl bg-white p-5 shadow-sm">
        <h2 className="font-semibold">Issues</h2>
        <div className="mt-3 space-y-2">
          {(data?.issues || []).map((issue: any) => (
            <div key={issue.id} className="rounded-xl border px-3 py-2 text-sm">
              <p className="font-medium">{issue.issue_code} · {issue.title}</p>
              <p className="text-slate-600">{issue.description}</p>
              <p className="text-xs text-slate-500">{issue.severity} · {issue.status}</p>
              {issue.status !== 'verified' && (
                <button className="mt-1 text-[#1e3a5f]" onClick={async () => { await api.put(`/super-admin/testing/issues/${issue.id}`, { status: 'awaiting_retest' }); await load() }}>Mark fixed and ask for retest</button>
              )}
            </div>
          ))}
        </div>
      </div>
      {detail && (
        <div className="rounded-2xl bg-white p-5 shadow-sm text-sm">
          <h2 className="font-semibold">{detail.case.code} · {detail.case.activity}</h2>
          <p className="mt-2">Result: {detail.response?.result || 'not tested'}</p>
          <p className="mt-1">{detail.response?.comment}</p>
          <p className="mt-2 text-slate-500">History entries: {(detail.history || []).length}</p>
        </div>
      )}
    </div>
  )
}
