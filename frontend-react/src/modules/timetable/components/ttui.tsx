import React from 'react'
import { X } from 'lucide-react'
import SearchableSelect, { type SearchableSelectOption } from '../../../components/ui/SearchableSelect'

export function Field({ label, children }: { label: string; children: React.ReactNode }) {
  return (
    <label className="block">
      <span className="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-[#1e3a5f]/70">{label}</span>
      {children}
    </label>
  )
}

export function Card({ children, className = '' }: { children: React.ReactNode; className?: string }) {
  return <div className={`rounded-2xl border border-slate-200 bg-white p-5 shadow-sm ${className}`}>{children}</div>
}

export function Modal({ title, onClose, children, wide = false }: { title: string; onClose: () => void; children: React.ReactNode; wide?: boolean }) {
  return (
    <div className="fixed inset-0 z-40 flex items-center justify-center bg-[#1e3a5f]/40 p-4 backdrop-blur-[2px]">
      <div className={`w-full ${wide ? 'max-w-3xl' : 'max-w-2xl'} overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl`}>
        <div className="flex items-center justify-between bg-gradient-to-r from-[#1e3a5f] to-[#2d4a73] px-6 py-4">
          <h3 className="text-base font-semibold text-white">{title}</h3>
          <button
            type="button"
            onClick={onClose}
            className="rounded-lg p-1 text-white/80 transition hover:bg-white/15 hover:text-white"
            aria-label="Close"
          >
            <X className="h-5 w-5" />
          </button>
        </div>
        <div className="max-h-[min(72vh,640px)] overflow-y-auto p-6">{children}</div>
      </div>
    </div>
  )
}

export function PrimaryButton({
  children,
  onClick,
  disabled,
  type = 'button',
}: {
  children: React.ReactNode
  onClick?: () => void
  disabled?: boolean
  type?: 'button' | 'submit'
}) {
  return (
    <button
      type={type}
      onClick={onClick}
      disabled={disabled}
      className="rounded-xl bg-[#1e3a5f] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#162d4a] disabled:opacity-60"
    >
      {children}
    </button>
  )
}

export function GhostButton({ children, onClick }: { children: React.ReactNode; onClick?: () => void }) {
  return (
    <button
      type="button"
      onClick={onClick}
      className="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-600 transition hover:border-[#1e3a5f]/30 hover:text-[#1e3a5f]"
    >
      {children}
    </button>
  )
}

export function SearchSelect({
  value,
  onChange,
  options,
  placeholder = 'Search or select…',
  allowEmpty = false,
  emptyLabel = '—',
}: {
  value: string
  onChange: (value: string) => void
  options: SearchableSelectOption[]
  placeholder?: string
  allowEmpty?: boolean
  emptyLabel?: string
}) {
  const list = allowEmpty ? [{ value: '', label: emptyLabel }, ...options] : options

  return (
    <SearchableSelect
      compact
      value={value}
      onChange={onChange}
      options={list}
      placeholder={placeholder}
    />
  )
}

export function ModalActions({ children }: { children: React.ReactNode }) {
  return <div className="mt-6 flex justify-end gap-3 border-t border-slate-100 pt-4">{children}</div>
}
