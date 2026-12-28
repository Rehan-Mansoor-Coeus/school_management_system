import { useEffect, useState, type FormEvent } from 'react'
import { createPortal } from 'react-dom'
import { useDeletionText } from '../../i18n/platformDeletion'
import { formatApiError } from '../../utils/apiError'

type Props = {
  title: string
  body: string
  confirmValue?: string
  onConfirm: (confirmation: string) => Promise<void>
  onClose: () => void
}

export default function ConfirmDeleteDialog({ title, body, confirmValue, onConfirm, onClose }: Props) {
  const dt = useDeletionText()
  const [typed, setTyped] = useState('')
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')

  const ready = !confirmValue || typed.trim().toLowerCase() === confirmValue.trim().toLowerCase()

  useEffect(() => {
    const onKey = (event: KeyboardEvent) => {
      if (event.key === 'Escape' && !busy) onClose()
    }
    window.addEventListener('keydown', onKey)
    return () => window.removeEventListener('keydown', onKey)
  }, [busy, onClose])

  const submit = async (event: FormEvent) => {
    event.preventDefault()
    if (!ready || busy) return
    setBusy(true)
    setError('')
    try {
      await onConfirm(typed.trim())
    } catch (err) {
      setError(formatApiError(err, dt('failed')))
      setBusy(false)
    }
  }

  return createPortal(
    <div
      className="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/50 p-4"
      onMouseDown={(event) => {
        if (event.target === event.currentTarget && !busy) onClose()
      }}
    >
      <form
        role="dialog"
        aria-modal="true"
        aria-labelledby="confirm-delete-title"
        onSubmit={submit}
        className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"
      >
        <h2 id="confirm-delete-title" className="text-lg font-semibold text-slate-900">
          {title}
        </h2>
        <p className="mt-2 text-sm text-slate-600">{body}</p>
        {confirmValue ? (
          <label className="mt-4 block text-sm font-medium text-slate-700">
            {dt('typeToConfirm', { value: confirmValue })}
            <input
              autoFocus
              value={typed}
              onChange={(event) => setTyped(event.target.value)}
              placeholder={confirmValue}
              className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-rose-500 focus:outline-none"
            />
          </label>
        ) : null}
        {error ? (
          <p role="alert" className="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">
            {error}
          </p>
        ) : null}
        <div className="mt-6 flex justify-end gap-2">
          <button
            type="button"
            disabled={busy}
            onClick={onClose}
            className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
          >
            {dt('cancel')}
          </button>
          <button
            type="submit"
            disabled={!ready || busy}
            className="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-50"
          >
            {busy ? dt('deleting') : dt('delete')}
          </button>
        </div>
      </form>
    </div>,
    document.body
  )
}
