import { useEffect, useRef, useState } from 'react'
import { Link } from 'react-router-dom'
import { Send, Sparkles } from 'lucide-react'
import {
  askTimetableAi,
  fetchTimetableOptions,
  formatTimetableError,
  type TimetableAiGrid,
  type TimetableAiResult,
  type TimetableOptions,
} from '../../../api/timetable'
import { useToast } from '../../../components/ui/ToastProvider'
import { Field, SearchSelect } from '../components/ttui'

type ChatTurn = { role: 'user' | 'assistant'; content: string }

const SUGGESTIONS = [
  'Generate a weekly timetable from current courses and contact hours',
  'No lectures after 15:00',
  'Put laboratory and practical sessions on Thursday mornings',
  'Spread each course evenly across the week and avoid teacher clashes',
]

const DAY_ORDER = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']

export default function AiTimetableAssistantPage() {
  const { pushToast } = useToast()
  const [options, setOptions] = useState<TimetableOptions | null>(null)
  const [filters, setFilters] = useState({ department_id: '', programme_id: '', programme_semester_id: '', academic_year: '', replace: false })
  const [input, setInput] = useState('')
  const [sending, setSending] = useState(false)
  const [messages, setMessages] = useState<ChatTurn[]>([
    { role: 'assistant', content: 'I can read your courses, semester contact hours, teacher assignments and availability, then draft a formatted weekly timetable from your instructions.' },
  ])
  const [result, setResult] = useState<TimetableAiResult | null>(null)
  const scroller = useRef<HTMLDivElement | null>(null)

  useEffect(() => {
    fetchTimetableOptions()
      .then(setOptions)
      .catch((error) => pushToast(formatTimetableError(error, 'Failed to load options'), 'error'))
  }, [pushToast])

  useEffect(() => {
    scroller.current?.scrollTo({ top: scroller.current.scrollHeight, behavior: 'smooth' })
  }, [messages, sending])

  const semesters = (options?.programme_semesters || []).filter((s) => !filters.programme_id || s.programme_id === Number(filters.programme_id))

  const scope = {
    department_id: filters.department_id || null,
    programme_id: filters.programme_id || null,
    programme_semester_id: filters.programme_semester_id || null,
    academic_year: filters.academic_year || null,
  }

  const ask = async (text: string, apply = false) => {
    const message = text.trim()
    if (!message || sending) return
    setSending(true)
    if (!apply) {
      setMessages((prev) => [...prev, { role: 'user', content: message }])
      setInput('')
    }
    try {
      const data = await askTimetableAi({
        message,
        apply,
        slots: apply ? result?.slots || [] : undefined,
        history: messages.slice(-8),
        replace: filters.replace,
        ...scope,
      })
      setResult(data)
      setMessages((prev) => [...prev, { role: 'assistant', content: data.reply || data.message || 'Done.' }])
      if (apply) {
        pushToast(data.message || `${data.created || 0} slot(s) saved.`, (data.created || 0) > 0 ? 'success' : 'error')
      }
    } catch (error) {
      pushToast(formatTimetableError(error, 'AI timetable request failed'), 'error')
    } finally {
      setSending(false)
    }
  }

  const grid = result?.grid || {}
  const hasGrid = Object.values(grid).some((rows) => Array.isArray(rows) && rows.length > 0)

  return (
    <div className="grid gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(280px,360px)]">
      <div className="space-y-4">
        <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <div className="flex items-start gap-3">
            <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-[#1e3a5f] text-white">
              <Sparkles className="h-5 w-5" />
            </div>
            <div>
              <h2 className="text-sm font-semibold text-[#1e3a5f]">AI Assistant Timetable</h2>
              <p className="mt-1 text-xs text-slate-500">
                OpenAI reads courses and hours per semester, then drafts a conflict-aware weekly grid from your query. Apply saves draft slots you can publish from the Timetable tab.
              </p>
            </div>
          </div>
          <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
            <Field label="Department">
              <SearchSelect
                allowEmpty
                emptyLabel="All"
                value={filters.department_id}
                onChange={(v) => setFilters({ ...filters, department_id: v })}
                placeholder="Search department…"
                options={(options?.departments || []).map((d) => ({ value: String(d.id), label: d.name }))}
              />
            </Field>
            <Field label="Programme">
              <SearchSelect
                allowEmpty
                emptyLabel="All"
                value={filters.programme_id}
                onChange={(v) => setFilters({ ...filters, programme_id: v, programme_semester_id: '' })}
                placeholder="Search programme…"
                options={(options?.programmes || []).map((p) => ({ value: String(p.id), label: p.name }))}
              />
            </Field>
            <Field label="Semester">
              <SearchSelect
                allowEmpty
                emptyLabel="All"
                value={filters.programme_semester_id}
                onChange={(v) => setFilters({ ...filters, programme_semester_id: v })}
                placeholder="Search semester…"
                options={semesters.map((s) => ({ value: String(s.id), label: s.name }))}
              />
            </Field>
            <Field label="Academic Year">
              <input value={filters.academic_year} onChange={(e) => setFilters({ ...filters, academic_year: e.target.value })} className="ttinput" placeholder="2026/2027" />
            </Field>
          </div>
          <label className="mt-3 flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" checked={filters.replace} onChange={(e) => setFilters({ ...filters, replace: e.target.checked })} className="h-4 w-4 accent-[#1e3a5f]" />
            Replace existing slots in this scope when applying
          </label>
        </div>

        <div className="flex h-[min(62vh,560px)] flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
          <div ref={scroller} className="flex-1 space-y-3 overflow-y-auto p-4">
            {messages.map((msg, i) => (
              <div key={i} className={`flex ${msg.role === 'user' ? 'justify-end' : 'justify-start'}`}>
                <div className={`max-w-[92%] whitespace-pre-wrap rounded-2xl px-3 py-2 text-sm leading-relaxed ${msg.role === 'user' ? 'bg-[#1e3a5f] text-white' : 'bg-slate-50 text-slate-800'}`}>
                  {msg.content}
                </div>
              </div>
            ))}
            {sending && <p className="text-xs text-slate-400">Reading courses and drafting the timetable…</p>}
            {!sending && (
              <div className="flex flex-wrap gap-2 pt-1">
                {SUGGESTIONS.map((item) => (
                  <button key={item} type="button" onClick={() => ask(item)} className="rounded-full border border-slate-200 bg-white px-3 py-1 text-[11px] text-slate-600 hover:border-[#1e3a5f] hover:text-[#1e3a5f]">
                    {item}
                  </button>
                ))}
              </div>
            )}
          </div>
          <div className="border-t border-slate-100 p-3">
            <div className="flex gap-2">
              <input
                value={input}
                onChange={(e) => setInput(e.target.value)}
                onKeyDown={(e) => e.key === 'Enter' && ask(input)}
                placeholder="Describe the timetable you need…"
                className="ttinput flex-1"
              />
              <button type="button" onClick={() => ask(input)} disabled={sending} className="rounded-xl bg-[#1e3a5f] px-3 text-white disabled:opacity-60" aria-label="Send">
                <Send className="h-4 w-4" />
              </button>
            </div>
          </div>
        </div>
      </div>

      <div className="space-y-4">
        <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <div className="flex items-center justify-between gap-2">
            <h3 className="text-sm font-semibold text-[#1e3a5f]">Formatted timetable</h3>
            {result?.provider && <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] uppercase tracking-wide text-slate-500">{result.provider}</span>}
          </div>
          {!hasGrid ? (
            <p className="mt-3 text-sm text-slate-500">Ask the assistant to generate a timetable. The weekly grid will appear here.</p>
          ) : (
            <div className="mt-3 space-y-3">
              {DAY_ORDER.map((day) => {
                const rows = (grid as TimetableAiGrid)[day] || []
                if (!rows.length) return null
                return (
                  <div key={day}>
                    <p className="text-xs font-semibold uppercase tracking-wide text-[#1e3a5f]/70">{day}</p>
                    <ul className="mt-1 space-y-1">
                      {rows.map((row, i) => (
                        <li key={i} className="rounded-lg bg-slate-50 px-2.5 py-2 text-xs text-slate-700">
                          <span className="font-semibold text-[#1e3a5f]">{row.start}–{row.end}</span>
                          {' '}{row.course_code} {row.course_name}
                          {row.teacher ? ` · ${row.teacher}` : ''}
                          {row.classroom ? ` · ${row.classroom}` : ''}
                        </li>
                      ))}
                    </ul>
                  </div>
                )
              })}
            </div>
          )}
          {result?.notes && result.notes.length > 0 && (
            <ul className="mt-3 list-disc space-y-1 pl-4 text-xs text-amber-700">
              {result.notes.map((n) => <li key={n}>{n}</li>)}
            </ul>
          )}
          <div className="mt-4 flex flex-wrap gap-2">
            <button
              type="button"
              disabled={sending || !(result?.slots || []).length}
              onClick={() => ask(input.trim() || 'Apply the proposed timetable.', true)}
              className="rounded-xl bg-[#1e3a5f] px-3 py-2 text-sm font-semibold text-white disabled:opacity-50"
            >
              Apply to timetable
            </button>
            <Link to="/timetable/schedule" className="rounded-xl border border-slate-200 px-3 py-2 text-sm font-medium text-slate-600 hover:border-[#1e3a5f]/30">View schedule</Link>
          </div>
        </div>
      </div>
    </div>
  )
}
