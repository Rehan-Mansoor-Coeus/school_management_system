import { useCallback, useEffect, useRef, useState } from 'react'
import {
  chooseTestingOption,
  deleteTestingEvidence,
  fetchTestingCase,
  fetchTestingCases,
  fetchTestingDashboard,
  fetchTestingReport,
  getTestingToken,
  markWelcomeSeen,
  requestTestingOtp,
  saveTestingCase,
  setTestingToken,
  submitTestingReport,
  testingEvidenceUrl,
  uploadTestingEvidence,
  verifyTestingOtp,
} from '../../api/testing'
import { formatApiError } from '../../utils/apiError'

type Counts = { total: number; passed: number; failed: number; partial: number; blocked: number; not_applicable: number; not_tested: number }
type Dashboard = {
  tester: { name: string; welcome_seen: boolean; submitted_at: string | null; testing_option: string | null }
  counts: Counts
  progress: number
  resume_case: string | null
  modules: Array<{ module: string; total: number; done: number; failed: number }>
  retest: Array<{ case_code: string; title: string }>
}

const RESULTS = [
  ['passed', 'Worked successfully'],
  ['failed', 'Did not work'],
  ['partial', 'Partially worked'],
  ['blocked', 'Unable to test'],
  ['not_applicable', 'Not applicable'],
] as const

function deviceMeta() {
  const ua = navigator.userAgent
  const mobile = /Mobi|Android|iPhone|iPad/i.test(ua)
  return {
    browser: ua.slice(0, 120),
    os: navigator.platform || '',
    device_type: mobile ? 'mobile' : 'desktop',
    app_version: '2.1.19',
    page_url: window.location.href,
  }
}

export default function TestingPortalPage() {
  const [phone, setPhone] = useState('')
  const [otp, setOtp] = useState('')
  const [step, setStep] = useState<'phone' | 'otp' | 'app'>(getTestingToken() ? 'app' : 'phone')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)
  const [dash, setDash] = useState<Dashboard | null>(null)
  const [caseCode, setCaseCode] = useState<string | null>(null)
  const [payload, setPayload] = useState<any>(null)
  const [result, setResult] = useState('not_tested')
  const [comment, setComment] = useState('')
  const [saved, setSaved] = useState('')
  const [previews, setPreviews] = useState<Array<{ id: number; url: string }>>([])
  const [report, setReport] = useState<any>(null)
  const saveTimer = useRef<number | null>(null)
  const resumed = useRef(false)

  const loadDash = useCallback(async () => {
    const res = await fetchTestingDashboard()
    setDash(res.data)
    setStep('app')
  }, [])

  useEffect(() => {
    if (!getTestingToken()) return
    loadDash().catch(() => {
      setTestingToken(null)
      setStep('phone')
    })
  }, [loadDash])

  const openCase = async (code: string) => {
    setError('')
    const res = await fetchTestingCase(code)
    setPayload(res.data)
    setCaseCode(code)
    setResult(res.data.response?.result || 'not_tested')
    setComment(res.data.response?.comment || '')
    const shots = []
    for (const item of res.data.evidence || []) {
      shots.push({ id: item.id, url: await testingEvidenceUrl(item.id) })
    }
    setPreviews(shots)
    setReport(null)
  }

  const persist = async (next?: string | null, override?: { result?: string; comment?: string; draft?: boolean }) => {
    if (!caseCode) return
    const chosen = override?.result ?? result
    const note = override?.comment ?? comment
    if (!override?.draft && ['failed', 'partial', 'blocked'].includes(chosen) && !note.trim()) {
      setError('Please explain what happened before saving this result.')
      return
    }
    const body = {
      result: chosen,
      comment: note,
      next_case: next || caseCode,
      draft: Boolean(override?.draft),
      ...deviceMeta(),
    }
    try {
      const res = await saveTestingCase(caseCode, body)
      setDash(res.data.dashboard)
      setSaved('Saved')
      setError('')
      if (next) await openCase(next)
    } catch (err) {
      setError(formatApiError(err, 'Could not save this answer.'))
    }
  }

  useEffect(() => {
    if (!caseCode || step !== 'app') return
    if (saveTimer.current) window.clearTimeout(saveTimer.current)
    saveTimer.current = window.setTimeout(() => {
      if (result === 'not_tested' && !comment) return
      persist(undefined, { draft: ['failed', 'partial', 'blocked'].includes(result) && !comment.trim() })
    }, 700)
    return () => {
      if (saveTimer.current) window.clearTimeout(saveTimer.current)
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [result, comment, caseCode])

  const addFiles = async (files: FileList | File[]) => {
    if (!caseCode) return
    for (const file of Array.from(files)) {
      if (!file.type.startsWith('image/')) continue
      const res = await uploadTestingEvidence(caseCode, file)
      setPreviews((prev) => [...prev, { id: res.data.id, url: URL.createObjectURL(file) }])
    }
  }

  if (step !== 'app') {
    return (
      <div className="min-h-screen bg-slate-50 px-4 py-10">
        <div className="mx-auto max-w-md rounded-2xl bg-white p-6 shadow-sm">
          <p className="text-sm text-[#1e3a5f]">Okusoma System Testing</p>
          <h1 className="mt-1 text-2xl font-semibold text-slate-900">Sign in with your phone</h1>
          <p className="mt-2 text-sm text-slate-600">Enter your phone number. A WhatsApp code will be sent. No password is required. Your saved answers stay with this number.</p>
          {error && <p className="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{error}</p>}
          {step === 'phone' ? (
            <form className="mt-4 space-y-3" onSubmit={async (e) => {
              e.preventDefault()
              setBusy(true); setError('')
              try {
                await requestTestingOtp(phone)
                setStep('otp')
              } catch (err) { setError(formatApiError(err, 'Could not send the code.')) }
              finally { setBusy(false) }
            }}>
              <input className="w-full rounded-xl border border-slate-200 px-3 py-3" placeholder="Phone number" value={phone} onChange={(e) => setPhone(e.target.value)} />
              <button disabled={busy || !phone} className="w-full rounded-xl bg-[#1e3a5f] py-3 font-semibold text-white">Send code</button>
            </form>
          ) : (
            <form className="mt-4 space-y-3" onSubmit={async (e) => {
              e.preventDefault()
              setBusy(true); setError('')
              try {
                const res = await verifyTestingOtp(phone, otp)
                setTestingToken(res.data.token)
                setDash(res.data.dashboard)
                setStep('app')
              } catch (err) { setError(formatApiError(err, 'The code was not accepted.')) }
              finally { setBusy(false) }
            }}>
              <input className="w-full rounded-xl border border-slate-200 px-3 py-3" placeholder="6-digit code" value={otp} onChange={(e) => setOtp(e.target.value)} />
              <button disabled={busy || otp.length < 4} className="w-full rounded-xl bg-[#1e3a5f] py-3 font-semibold text-white">Open testing</button>
              <button type="button" className="w-full text-sm text-slate-600" onClick={() => setStep('phone')}>Use a different number</button>
            </form>
          )}
        </div>
      </div>
    )
  }

  useEffect(() => {
    if (!dash || !dash.tester.welcome_seen || resumed.current || caseCode) return
    if (dash.resume_case && dash.progress > 0) {
      resumed.current = true
      openCase(dash.resume_case)
    }
  }, [dash, caseCode])

  if (!dash) return <div className="p-6 text-sm text-slate-500">Loading your saved progress…</div>

  if (!dash.tester.welcome_seen) {
    return (
      <div className="min-h-screen bg-slate-50 px-4 py-8">
        <div className="mx-auto max-w-2xl rounded-2xl bg-white p-6 shadow-sm">
          <h1 className="text-2xl font-semibold text-[#1e3a5f]">Welcome to Okusoma System Testing, {dash.tester.name}!</h1>
          <p className="mt-3 text-sm leading-6 text-slate-700">Thank you for helping us ensure that Okusoma is ready for use by schools. Your assignment is to test the entire system, starting from school creation and ending with the successful generation and printing of a complete AI-assisted school timetable.</p>
          <ul className="mt-3 list-disc space-y-1 pl-5 text-sm text-slate-700">
            <li>Select Worked Successfully if everything works as expected.</li>
            <li>Select Did Not Work if the activity fails.</li>
            <li>Select Partially Worked if only part of the activity works.</li>
            <li>Select Unable to Test if another issue prevents you from proceeding.</li>
          </ul>
          <p className="mt-3 text-sm text-slate-700">Whenever something goes wrong, explain what happened and attach a screenshot. You can paste screenshots directly into the reporting box. Your progress is saved automatically, so you can take a break and return at any time.</p>
          <button className="mt-5 rounded-xl bg-[#eab308] px-4 py-2 font-semibold text-[#1e3a5f]" onClick={async () => { await markWelcomeSeen(); await loadDash() }}>Start testing</button>
        </div>
      </div>
    )
  }

  if (caseCode && payload) {
    const item = payload.case
    return (
      <div className="min-h-screen bg-slate-50 px-4 py-6" onPaste={(e) => {
        const files = Array.from(e.clipboardData?.files || [])
        if (files.length) addFiles(files)
      }}>
        <div className="mx-auto max-w-3xl space-y-4">
          <button className="text-sm text-[#1e3a5f]" onClick={() => { setCaseCode(null); setPayload(null) }}>Back to dashboard</button>
          <div className="rounded-2xl bg-white p-5 shadow-sm">
            <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">{item.code} · {item.module}</p>
            <h1 className="mt-1 text-xl font-semibold text-slate-900">{item.activity}</h1>
            <ol className="mt-3 list-decimal space-y-1 pl-5 text-sm text-slate-700">
              {item.instructions.map((line: string) => <li key={line}>{line}</li>)}
            </ol>
            <p className="mt-3 text-sm"><span className="font-semibold">Expected result: </span>{item.expected}</p>
            <a className="mt-3 inline-block text-sm font-medium text-[#1a56db]" href={item.path} target="_blank" rel="noreferrer">Open Feature</a>
            <div className="mt-4 grid gap-2">
              {RESULTS.map(([value, label]) => (
                <label key={value} className="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm">
                  <input type="radio" name="result" checked={result === value} onChange={() => setResult(value)} />
                  {label}
                </label>
              ))}
            </div>
            <label className="mt-4 block text-sm font-medium text-slate-700">What happened?
              <textarea className="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2" rows={4} value={comment} onChange={(e) => setComment(e.target.value)} placeholder="Explain what you saw. You can paste a screenshot here with Ctrl+V or Command+V." />
            </label>
            <div className="mt-3 rounded-xl border border-dashed border-slate-300 p-3" onDragOver={(e) => e.preventDefault()} onDrop={(e) => { e.preventDefault(); addFiles(e.dataTransfer.files) }}>
              <p className="text-sm text-slate-600">Paste, drop, or choose screenshots. On a phone you can use the camera.</p>
              <input key={caseCode} className="mt-2 text-sm" type="file" accept="image/*" capture="environment" multiple onChange={(e) => e.target.files && addFiles(e.target.files)} />
              <div className="mt-3 flex flex-wrap gap-2">
                {previews.map((shot) => (
                  <div key={shot.id} className="relative">
                    <img src={shot.url} alt="Screenshot" className="h-24 w-24 rounded-lg object-cover" />
                    <button type="button" className="absolute right-1 top-1 rounded bg-white px-1 text-xs" onClick={async () => { await deleteTestingEvidence(shot.id); setPreviews((prev) => prev.filter((p) => p.id !== shot.id)) }}>Remove</button>
                  </div>
                ))}
              </div>
            </div>
            {error && <p className="mt-3 text-sm text-rose-700">{error}</p>}
            {saved && <p className="mt-2 text-xs text-emerald-700">{saved}</p>}
            <div className="mt-4 flex flex-wrap gap-2">
              <button className="rounded-xl border px-3 py-2 text-sm" disabled={!payload.previous} onClick={() => persist(payload.previous)}>Previous</button>
              <button className="rounded-xl bg-[#1e3a5f] px-3 py-2 text-sm font-semibold text-white" onClick={() => persist(payload.next || caseCode)}>Save and Continue</button>
              <button className="rounded-xl border px-3 py-2 text-sm" onClick={() => persist(payload.next, { result: 'skipped', comment })}>Skip for Now</button>
              <button className="rounded-xl border px-3 py-2 text-sm" onClick={() => persist(caseCode, { draft: true })}>Report Another Issue</button>
            </div>
          </div>
        </div>
      </div>
    )
  }

  return (
    <div className="min-h-screen bg-slate-50 px-4 py-6">
      <div className="mx-auto max-w-4xl space-y-4">
        <div className="rounded-2xl bg-[#1e3a5f] p-6 text-white">
          <h1 className="text-2xl font-semibold">Welcome, {dash.tester.name}</h1>
          <p className="mt-2 text-sm text-blue-100">Follow each instruction, perform the activity, and say whether it worked. Your answers are saved as you go, so you can stop and continue later.</p>
          <div className="mt-4 h-3 overflow-hidden rounded-full bg-white/20"><div className="h-full bg-[#eab308]" style={{ width: `${dash.progress}%` }} /></div>
          <p className="mt-2 text-sm">{dash.progress}% complete</p>
          {dash.resume_case && dash.progress > 0 && <p className="mt-1 text-sm text-blue-100">Your saved answers are kept. Continue from test {dash.resume_case}.</p>}
        </div>
        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
          {[
            ['Total', dash.counts.total],
            ['Passed', dash.counts.passed],
            ['Failed', dash.counts.failed],
            ['Partial', dash.counts.partial],
            ['Blocked', dash.counts.blocked],
            ['Not tested', dash.counts.not_tested],
          ].map(([label, value]) => (
            <div key={String(label)} className="rounded-xl bg-white p-4 shadow-sm"><p className="text-xs text-slate-500">{label}</p><p className="text-xl font-semibold">{value}</p></div>
          ))}
        </div>
        <div className="flex flex-wrap gap-2">
          <button className="rounded-xl bg-[#eab308] px-4 py-2 text-sm font-semibold text-[#1e3a5f]" onClick={() => dash.resume_case && openCase(dash.resume_case)}>{dash.counts.not_tested === dash.counts.total ? 'Start Testing' : 'Continue Testing'}</button>
          <button className="rounded-xl border bg-white px-4 py-2 text-sm" onClick={async () => {
            const res = await fetchTestingCases()
            const failed = (res.data.data || []).find((item: any) => ['failed', 'partial', 'blocked'].includes(item.result))
            if (failed) openCase(failed.code)
            else setError('No failed tests are saved yet.')
          }}>View Failed Tests</button>
          <button className="rounded-xl border bg-white px-4 py-2 text-sm" onClick={() => dash.retest[0] && openCase(dash.retest[0].case_code)}>Retest Fixed Issues</button>
          <button className="rounded-xl border bg-white px-4 py-2 text-sm" onClick={() => chooseTestingOption('demo').then(() => loadDash())}>Load Demonstration School</button>
          <button className="rounded-xl border bg-white px-4 py-2 text-sm" onClick={() => chooseTestingOption('scratch').then(() => loadDash())}>Start from scratch</button>
          <a className="rounded-xl border bg-white px-4 py-2 text-sm" href="/admin" target="_blank" rel="noreferrer">Open Test School</a>
          <button className="rounded-xl border bg-white px-4 py-2 text-sm" onClick={async () => setReport((await fetchTestingReport()).data)}>View My Report</button>
          <button className="rounded-xl bg-[#1e3a5f] px-4 py-2 text-sm font-semibold text-white" onClick={async () => {
            try { setReport((await submitTestingReport()).data) } catch (err) { setError(formatApiError(err, 'Could not submit the report.')) }
          }}>Submit Final Report</button>
        </div>
        {error && <p className="text-sm text-rose-700">{error}</p>}
        <div className="grid gap-3 sm:grid-cols-2">
          {dash.modules.map((module) => (
            <div key={module.module} className="rounded-xl bg-white p-4 shadow-sm">
              <p className="font-medium text-slate-900">{module.module}</p>
              <p className="text-sm text-slate-600">{module.done}/{module.total} answered · {module.failed} need attention</p>
            </div>
          ))}
        </div>
        {report && (
          <div className="rounded-2xl bg-white p-5 shadow-sm">
            <h2 className="font-semibold">Testing report</h2>
            <p className="mt-2 text-sm text-slate-700">{report.ai_summary}</p>
            <p className="mt-2 text-sm">Readiness: {report.readiness}</p>
          </div>
        )}
      </div>
    </div>
  )
}
