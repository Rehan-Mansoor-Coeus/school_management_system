import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import {
  fetchTimetableFeasibility,
  fetchTimetableOptions,
  fetchTimetableVersions,
  formatTimetableError,
  generateTimetable,
  restoreTimetableVersion,
  type TimetableOptions,
} from '../../../api/timetable'
import { useToast } from '../../../components/ui/ToastProvider'
import { Field, SearchSelect } from '../components/ttui'

type GenResult = { created: number; entries: number[]; unscheduled: Array<Record<string, unknown>>; message: string }

export default function GeneratePage() {
  const { pushToast } = useToast()
  const [options, setOptions] = useState<TimetableOptions | null>(null)
  const [form, setForm] = useState({ department_id: '', programme_id: '', programme_semester_id: '', academic_year: '', replace: true, instructions: '' })
  const [running, setRunning] = useState(false)
  const [result, setResult] = useState<GenResult | null>(null)
  const [feasibility, setFeasibility] = useState<Record<string, unknown> | null>(null)
  const [versions, setVersions] = useState<Array<{ id: number; version_number: number; label: string }>>([])

  useEffect(() => {
    const run = async () => {
      try { setOptions(await fetchTimetableOptions()) } catch (error) { pushToast(formatTimetableError(error, 'Failed to load options'), 'error') }
    }
    run()
  }, [pushToast])

  const generate = async () => {
    setRunning(true); setResult(null)
    try {
      const res = await generateTimetable({
        department_id: form.department_id || null,
        programme_id: form.programme_id || null,
        programme_semester_id: form.programme_semester_id || null,
        academic_year: form.academic_year || null,
        replace: form.replace,
        instructions: form.instructions.trim() || null,
      })
      setResult(res)
      pushToast(res.message, res.created > 0 ? 'success' : 'error')
    } catch (error) { pushToast(formatTimetableError(error, 'Generation failed'), 'error') }
    finally { setRunning(false) }
  }

  const semestersForProgramme = (options?.programme_semesters || []).filter((s) => !form.programme_id || s.programme_id === Number(form.programme_id))

  return (
    <div className="space-y-5">
      <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 className="text-sm font-semibold text-[#1e3a5f]">AI-aided generation of the timetable</h2>
        <p className="mt-1 text-xs text-slate-500">
          Builds conflict-free slots from course assignments, teacher availability, classrooms and weekly load. Add optional instructions for OpenAI (for example: no lectures after 15:00, labs on Thursday). You can still adjust slots afterwards.
        </p>
        <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
          <Field label="Department">
            <SearchSelect
              allowEmpty
              emptyLabel="All"
              value={form.department_id}
              onChange={(v) => setForm({ ...form, department_id: v })}
              placeholder="Search department…"
              options={(options?.departments || []).map((d) => ({ value: String(d.id), label: d.name }))}
            />
          </Field>
          <Field label="Programme">
            <SearchSelect
              allowEmpty
              emptyLabel="All"
              value={form.programme_id}
              onChange={(v) => setForm({ ...form, programme_id: v, programme_semester_id: '' })}
              placeholder="Search programme…"
              options={(options?.programmes || []).map((p) => ({ value: String(p.id), label: p.name }))}
            />
          </Field>
          <Field label="Semester">
            <SearchSelect
              allowEmpty
              emptyLabel="All"
              value={form.programme_semester_id}
              onChange={(v) => setForm({ ...form, programme_semester_id: v })}
              placeholder="Search semester…"
              options={semestersForProgramme.map((s) => ({ value: String(s.id), label: s.name }))}
            />
          </Field>
          <Field label="Academic Year"><input value={form.academic_year} onChange={(e) => setForm({ ...form, academic_year: e.target.value })} className="ttinput" placeholder="2026/2027" /></Field>
          <div className="sm:col-span-2">
            <Field label="AI instructions (optional)">
              <textarea
                value={form.instructions}
                onChange={(e) => setForm({ ...form, instructions: e.target.value })}
                className="ttinput"
                rows={3}
                placeholder="e.g. Keep laboratory sessions on Thursday mornings. Avoid Friday after 14:00. Spread contact hours evenly across the week."
              />
            </Field>
          </div>
        </div>
        <label className="mt-4 flex items-center gap-2 text-sm text-slate-700">
          <input type="checkbox" checked={form.replace} onChange={(e) => setForm({ ...form, replace: e.target.checked })} className="h-4 w-4 accent-[#1e3a5f]" />
          Replace existing slots in this scope before generating
        </label>
        <div className="mt-5 flex flex-wrap items-center gap-3">
          <button type="button" onClick={async () => { try { setFeasibility(await fetchTimetableFeasibility()); setVersions(await fetchTimetableVersions()) } catch (error) { pushToast(formatTimetableError(error, 'Validation failed'), 'error') } }} className="rounded-xl border border-[#1e3a5f] px-4 py-2 text-sm font-semibold text-[#1e3a5f]">Validate School Data</button>
          <button onClick={generate} disabled={running} className="rounded-xl bg-[#1e3a5f] px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">{running ? 'Generating…' : 'Generate AI Timetable'}</button>
          <Link to="/timetable/ai-assistant" className="text-sm font-medium text-[#1a56db] hover:underline">Open AI Assistant Timetable →</Link>
        </div>
      </div>

      {feasibility && (
        <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm text-sm text-slate-700">
          <h3 className="font-semibold text-[#1e3a5f]">Feasibility: {String(feasibility.status)}</h3>
          <p className="mt-2">Classes {String(feasibility.classes)} · Teachers {String(feasibility.teachers)} · Subjects {String(feasibility.subjects)} · Required periods {String(feasibility.required_periods)} · Unassigned {String(feasibility.unassigned_subjects)}</p>
          {Array.isArray(feasibility.reasons) && (feasibility.reasons as string[]).map((reason) => <p key={reason} className="mt-1 text-amber-800">{reason}</p>)}
          {versions[0] && <button type="button" className="mt-3 text-sm font-medium text-[#1a56db]" onClick={async () => { const res = await restoreTimetableVersion(versions[0].id); pushToast(res.message, 'success') }}>Restore previous version</button>}
        </div>
      )}

      {result && (
        <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
          <div className="flex items-center justify-between">
            <h3 className="text-sm font-semibold text-[#1e3a5f]">Result</h3>
            <Link to="/timetable/schedule" className="text-sm font-medium text-[#1a56db] hover:underline">View timetable →</Link>
          </div>
          <p className="mt-2 text-sm text-slate-700">{result.created} slot(s) created.</p>
          {result.unscheduled.length > 0 && (
            <div className="mt-3">
              <p className="text-sm font-medium text-amber-700">Could not place {result.unscheduled.length} item(s):</p>
              <ul className="mt-2 space-y-1 text-sm text-slate-600">
                {result.unscheduled.map((u, i) => (
                  <li key={i} className="rounded-lg bg-amber-50 px-3 py-2">
                    <span className="font-medium">{String(u.course_code)} {String(u.course_name)}</span> — placed {String(u.placed_sessions)}/{String(u.requested_sessions)}. {String(u.reason)}
                  </li>
                ))}
              </ul>
            </div>
          )}
        </div>
      )}
    </div>
  )
}
