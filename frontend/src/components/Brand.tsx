import { Link } from 'react-router-dom'

export function Brand({ compact = false }: { compact?: boolean }) {
  return <Link to="/" className="inline-flex items-center gap-2.5" aria-label="Camarón Ya, inicio"><img src="/camaron.svg" alt="" className="h-10 w-10"/><span className="font-heading text-xl font-extrabold tracking-tight text-ink">Camarón<span className="text-brand">Ya</span>{!compact && <small className="block -mt-1 text-[9px] font-semibold tracking-wide text-slate-500">SERVICIOS A TU ALCANCE</small>}</span></Link>
}
