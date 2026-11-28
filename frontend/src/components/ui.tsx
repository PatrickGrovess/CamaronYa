import { cva, type VariantProps } from 'class-variance-authority'
import { X } from 'lucide-react'
import type { ButtonHTMLAttributes, HTMLAttributes, ReactNode } from 'react'
import { cn } from '../lib/cn'

const buttonStyles = cva('inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold transition focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-orange-100 disabled:pointer-events-none disabled:opacity-50', {
  variants: { variant: { primary: 'bg-brand text-white shadow-sm hover:bg-brand-dark', secondary: 'border border-line bg-white text-ink hover:bg-slate-50', ghost: 'text-slate-600 hover:bg-orange-50 hover:text-brand', danger: 'bg-red-600 text-white hover:bg-red-700', soft: 'bg-brand-soft text-brand-dark hover:bg-orange-100' }, size: { sm: 'px-3 py-2 text-xs', md: '', lg: 'px-5 py-3 text-base' } }, defaultVariants: { variant: 'primary', size: 'md' },
})
type ButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & VariantProps<typeof buttonStyles>
export function Button({ className, variant, size, ...props }: ButtonProps) { return <button className={cn(buttonStyles({ variant, size }), className)} {...props} /> }
export function Card({ className, ...props }: HTMLAttributes<HTMLDivElement>) { return <div className={cn('surface', className)} {...props} /> }
export function Badge({ children, tone = 'slate' }: { children: ReactNode; tone?: 'orange' | 'green' | 'yellow' | 'red' | 'blue' | 'slate' }) {
  const tones = { orange: 'bg-orange-50 text-orange-800', green: 'bg-green-50 text-green-700', yellow: 'bg-yellow-50 text-yellow-800', red: 'bg-red-50 text-red-700', blue: 'bg-blue-50 text-blue-700', slate: 'bg-slate-100 text-slate-600' }
  return <span className={cn('inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-bold', tones[tone])}>{children}</span>
}
export function Modal({ open, title, onClose, children, footer }: { open: boolean; title: string; onClose: () => void; children: ReactNode; footer?: ReactNode }) {
  if (!open) return null
  return <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/45 p-4" onMouseDown={(e) => { if (e.target === e.currentTarget) onClose() }}>
    <section className="w-full max-w-xl rounded-2xl bg-white shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="modal-heading">
      <header className="flex items-center justify-between border-b border-line px-6 py-4"><h2 id="modal-heading" className="font-heading text-lg font-bold">{title}</h2><button className="rounded-lg p-2 text-slate-500 hover:bg-slate-100" onClick={onClose} aria-label="Cerrar"><X size={18} /></button></header>
      <div className="max-h-[70vh] overflow-auto p-6">{children}</div>{footer && <footer className="flex justify-end gap-2 border-t border-line px-6 py-4">{footer}</footer>}
    </section>
  </div>
}
export function PageTitle({ eyebrow, title, description, action }: { eyebrow?: string; title: string; description?: string; action?: ReactNode }) {
  return <div className="mb-7 flex flex-wrap items-end justify-between gap-4"><div>{eyebrow && <div className="mb-2 text-xs font-extrabold uppercase tracking-[.17em] text-brand">{eyebrow}</div>}<h1 className="font-heading text-3xl font-bold tracking-tight text-ink sm:text-4xl">{title}</h1>{description && <p className="mt-2 max-w-2xl text-sm leading-6 text-slate-500">{description}</p>}</div>{action}</div>
}
export function EmptyState({ title, body, action }: { title: string; body: string; action?: ReactNode }) {
  return <div className="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center"><div className="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-2xl bg-orange-50 text-brand">✦</div><h3 className="font-heading text-lg font-bold">{title}</h3><p className="mx-auto mt-2 max-w-sm text-sm text-slate-500">{body}</p>{action && <div className="mt-5">{action}</div>}</div>
}
export function ErrorState({ message, retry }: { message: string; retry?: () => void }) { return <div className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"><p>{message}</p>{retry && <button className="mt-2 font-bold underline" onClick={retry}>Intentar de nuevo</button>}</div> }
export function Skeleton({ className = 'h-24' }: { className?: string }) { return <div className={cn('skeleton', className)} aria-hidden="true" /> }
