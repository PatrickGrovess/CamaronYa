import { useState, type ReactNode } from 'react'
import { BrowserRouter, Link, Navigate, NavLink, Outlet, Route, Routes, useLocation, useNavigate } from 'react-router-dom'
import { QueryClient, QueryClientProvider, useQuery, useQueryClient } from '@tanstack/react-query'
import { api, ApiError, dataOf } from './lib/api'
import type { Role, User } from './lib/types'
import { AuthContext, ToastContext, useAuth, useToast, type ToastTone } from './lib/contexts'
import { cn } from './lib/cn'
import { Brand } from './components/Brand'
import { Button } from './components/ui'
import { AuthPage, LandingPage, DashboardPage, OfferDetailPage, OffersPage, ProfilePage, WorkersPage, WorkerDetailPage, NewOfferPage, MyOffersPage, ApplicationsPage, ContractsPage, AdminHomePage, AdminManagePage } from './pages'
import { ArrowRight, Banknote, BriefcaseBusiness, ChevronDown, LayoutDashboard, Menu, ShieldCheck, UserRound, X } from 'lucide-react'

const queryClient = new QueryClient({ defaultOptions: { queries: { staleTime: 30_000, retry: 1, refetchOnWindowFocus: false } } })
type Toast = { id: number; message: string; tone: ToastTone }

function Providers({ children }: { children: ReactNode }) {
  const [toasts, setToasts] = useState<Toast[]>([])
  const notify = (message: string, tone: ToastTone = 'success') => {
    const id = Date.now() + Math.random()
    setToasts((items) => [...items, { id, message, tone }])
    window.setTimeout(() => setToasts((items) => items.filter((item) => item.id !== id)), 3600)
  }
  const auth = useQuery({ queryKey: ['auth'], queryFn: async () => { try { return dataOf(await api<{ data: User }>('/auth/me')) } catch (error) { if (error instanceof ApiError && error.status === 401) return null; throw error } } })
  return <ToastContext.Provider value={notify}><AuthContext.Provider value={{ user: auth.data ?? null, loading: auth.isLoading }}>
    {children}
    <div className="fixed right-4 top-4 z-[70] grid w-[min(360px,calc(100%-2rem))] gap-2" aria-live="polite">{toasts.map((toast) => <div key={toast.id} className={cn('rounded-xl border px-4 py-3 text-sm font-semibold shadow-lg', toast.tone === 'success' ? 'border-green-200 bg-white text-green-800' : 'border-red-200 bg-white text-red-800')}>{toast.message}</div>)}</div>
  </AuthContext.Provider></ToastContext.Provider>
}

const homeFor = (role?: Role) => role === 'admin' ? '/admin' : '/panel'
function AuthGate({ children, roles }: { children: ReactNode; roles?: Role[] }) {
  const { user, loading } = useAuth()
  const location = useLocation()
  if (loading) return <div className="mx-auto max-w-6xl px-5 py-16"><div className="skeleton h-48" /></div>
  if (!user) return <Navigate to="/ingresar" state={{ from: location.pathname }} replace />
  if (roles && !roles.includes(user.role)) return <Navigate to={homeFor(user.role)} replace />
  return <>{children}</>
}

function PublicNav() {
  const { user } = useAuth()
  const [open, setOpen] = useState(false)
  const query = useQueryClient()
  const navigate = useNavigate()
  const notify = useToast()
  const logout = async () => { try { await api('/auth/logout', { method: 'POST' }); await query.invalidateQueries({ queryKey: ['auth'] }); navigate('/'); notify('Cerraste sesión.'); } catch { notify('No pudimos cerrar la sesión.', 'error') } }
  const links = [['Ofertas', '/ofertas'], ['Profesionales', '/trabajadores'], ['Cómo funciona', '/#como-funciona']]
  return <header className="sticky top-0 z-40 border-b border-slate-200/80 bg-white/95 backdrop-blur">
    <div className="mx-auto flex h-[76px] max-w-7xl items-center justify-between px-5 lg:px-8"><Brand />
      <nav className="hidden items-center gap-8 text-sm font-semibold text-slate-600 lg:flex">{links.map(([label, href]) => <Link key={label} className="transition hover:text-brand" to={href}>{label}</Link>)}</nav>
      <div className="hidden items-center gap-3 lg:flex">{user ? <><Button variant="ghost" onClick={() => navigate(homeFor(user.role))}><LayoutDashboard size={17} />Mi panel</Button><button className="ml-1 flex items-center gap-2 rounded-full border border-line py-1.5 pl-1.5 pr-3 text-sm font-semibold" onClick={logout}><span className="grid h-8 w-8 place-items-center rounded-full bg-orange-100 text-brand">{user.name.slice(0, 1)}</span>{user.name.split(' ')[0]}<ChevronDown size={14}/></button></> : <><Link to="/ingresar" className="px-3 py-2 text-sm font-bold text-slate-700 hover:text-brand">Iniciar sesión</Link><Link to="/registro"><Button>Publicar servicio <ArrowRight size={16}/></Button></Link></>}</div>
      <button onClick={() => setOpen(!open)} aria-label={open ? 'Cerrar menú' : 'Abrir menú'} className="rounded-lg p-2 text-slate-600 lg:hidden">{open ? <X/> : <Menu/>}</button>
    </div>
    {open && <div className="border-t border-line bg-white px-5 py-4 lg:hidden"><div className="grid gap-1">{links.map(([label, href]) => <Link key={label} onClick={() => setOpen(false)} className="rounded-lg px-3 py-3 text-sm font-semibold hover:bg-orange-50" to={href}>{label}</Link>)}{user ? <><Link onClick={() => setOpen(false)} className="rounded-lg px-3 py-3 text-sm font-semibold hover:bg-orange-50" to={homeFor(user.role)}>Mi panel</Link><button onClick={logout} className="px-3 py-3 text-left text-sm font-semibold text-red-700">Cerrar sesión</button></> : <div className="mt-2 flex gap-2"><Link className="flex-1" to="/ingresar"><Button variant="secondary" className="w-full">Entrar</Button></Link><Link className="flex-1" to="/registro"><Button className="w-full">Crear cuenta</Button></Link></div>}</div></div>}
  </header>
}

function Footer() { return <footer className="mt-20 border-t border-slate-200 bg-white"><div className="mx-auto flex max-w-7xl flex-col gap-5 px-5 py-9 sm:flex-row sm:items-center sm:justify-between lg:px-8"><div><Brand compact/><p className="mt-2 text-xs text-slate-500">Conecta con trabajadores calificados al instante.</p></div><p className="text-xs text-slate-500">Hecho para Panamá · Montos en USD · Pagos de demostración</p></div></footer> }
function PublicLayout() { return <><PublicNav/><main className="min-h-[calc(100vh-76px)]"><Outlet/></main><Footer/></> }

const navItems: Record<Role, Array<[string, string, typeof LayoutDashboard]>> = {
  admin: [['Resumen', '/admin', LayoutDashboard], ['Usuarios', '/admin/usuarios', UserRound], ['Categorías', '/admin/categorias', BriefcaseBusiness], ['Ofertas', '/admin/ofertas', BriefcaseBusiness], ['Postulaciones', '/admin/postulaciones', UserRound], ['Contratos', '/admin/contratos', ShieldCheck], ['Pagos de demostración', '/admin/pagos', Banknote]],
  client: [['Resumen', '/panel', LayoutDashboard], ['Mis ofertas', '/panel/ofertas', BriefcaseBusiness], ['Postulaciones', '/panel/postulaciones', UserRound], ['Contratos', '/panel/contratos', ShieldCheck], ['Mi perfil', '/panel/perfil', UserRound]],
  worker: [['Resumen', '/panel', LayoutDashboard], ['Explorar ofertas', '/ofertas', BriefcaseBusiness], ['Mis postulaciones', '/panel/postulaciones', UserRound], ['Mis trabajos', '/panel/contratos', ShieldCheck], ['Perfil profesional', '/panel/perfil', UserRound]],
}
function PanelLayout() {
  const { user } = useAuth()
  const [mobile, setMobile] = useState(false)
  const role = user?.role ?? 'client'
  const nav = <><div className="border-b border-slate-100 px-5 py-5"><Brand compact/></div><div className="px-3 py-5"><div className="mb-3 px-3 text-[10px] font-extrabold uppercase tracking-[.18em] text-slate-400">Espacio de trabajo</div>{navItems[role].map(([label, href, Icon]) => <NavLink end={href === '/panel' || href === '/admin'} key={href} to={href} onClick={() => setMobile(false)} className={({ isActive }) => cn('mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition', isActive ? 'bg-orange-50 text-brand-dark' : 'text-slate-600 hover:bg-slate-50')}><Icon size={17}/>{label}</NavLink>)}</div><div className="mt-auto p-4"><div className="rounded-2xl bg-orange-50 p-4"><div className="mb-2 flex items-center gap-2 font-heading font-bold text-orange-900"><ShieldCheck size={17}/> Camarón Ya</div><p className="text-xs leading-5 text-orange-800">Contrataciones más simples y transparentes en tu comunidad.</p></div><div className="mt-4 flex items-center gap-3 border-t border-slate-100 pt-4"><span className="grid h-9 w-9 place-items-center rounded-full bg-slate-100 font-bold text-slate-600">{user?.name.slice(0,1)}</span><div className="min-w-0"><div className="truncate text-sm font-bold">{user?.name}</div><div className="text-[11px] capitalize text-slate-500">{role === 'client' ? 'Cliente' : role === 'worker' ? 'Profesional' : 'Administrador'}</div></div></div></div></>
  return <div className="min-h-screen bg-paper"><aside className="fixed inset-y-0 left-0 z-40 hidden w-[250px] flex-col border-r border-line bg-white lg:flex">{nav}</aside>{mobile && <div className="fixed inset-0 z-50 flex lg:hidden"><button onClick={() => setMobile(false)} className="absolute inset-0 bg-slate-950/30" aria-label="Cerrar navegación"/><aside className="relative flex w-[270px] flex-col bg-white shadow-xl">{nav}</aside></div>}<div className="lg:pl-[250px]"><header className="sticky top-0 z-30 flex h-[68px] items-center justify-between border-b border-line bg-white/95 px-5 backdrop-blur sm:px-8"><div className="flex items-center gap-3"><button onClick={() => setMobile(true)} className="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Abrir navegación"><Menu size={20}/></button><div className="hidden text-sm text-slate-500 sm:block">Panel <span className="mx-1 text-slate-300">/</span> <span className="font-semibold text-ink">{role === 'admin' ? 'Administración' : role === 'worker' ? 'Profesional' : 'Cliente'}</span></div><div className="font-heading font-extrabold text-ink lg:hidden">Camarón<span className="text-brand">Ya</span></div></div><Link to="/" className="text-sm font-semibold text-slate-600 hover:text-brand">Ver sitio <ArrowRight size={14} className="ml-1 inline"/></Link></header><main className="mx-auto max-w-[1450px] px-5 py-7 sm:px-8 sm:py-9"><Outlet/></main></div></div>
}

function PageNotFound() { return <div className="mx-auto max-w-2xl px-5 py-24 text-center"><h1 className="font-heading text-4xl font-extrabold">No encontramos esa página</h1><p className="mt-3 text-slate-500">Puedes volver al inicio y seguir explorando.</p><Link to="/" className="mt-6 inline-block"><Button>Ir al inicio</Button></Link></div> }

function RouteTree() {
  return <Routes><Route element={<PublicLayout/>}>
    <Route index element={<LandingPage/>}/><Route path="/ofertas" element={<OffersPage/>}/><Route path="/ofertas/:id" element={<OfferDetailPage/>}/><Route path="/trabajadores" element={<WorkersPage/>}/><Route path="/trabajadores/:id" element={<WorkerDetailPage/>}/>
    <Route path="/ingresar" element={<AuthPage mode="login"/>}/><Route path="/registro" element={<AuthPage mode="register"/>}/>
    <Route path="*" element={<PageNotFound/>}/>
  </Route>
  <Route element={<AuthGate><PanelLayout/></AuthGate>}><Route path="/panel" element={<DashboardPage/>}/><Route path="/panel/perfil" element={<ProfilePage/>}/><Route path="/panel/ofertas" element={<AuthGate roles={['client']}><MyOffersPage/></AuthGate>}/><Route path="/panel/ofertas/nueva" element={<AuthGate roles={['client']}><NewOfferPage/></AuthGate>}/><Route path="/panel/postulaciones" element={<AuthGate roles={['client','worker']}><ApplicationsPage/></AuthGate>}/><Route path="/panel/contratos" element={<AuthGate roles={['client','worker']}><ContractsPage/></AuthGate>}/></Route>
  <Route element={<AuthGate roles={['admin']}><PanelLayout/></AuthGate>}><Route path="/admin" element={<AdminHomePage/>}/><Route path="/admin/:section" element={<AdminManagePage/>}/></Route>
  </Routes>
}

export default function App() { return <QueryClientProvider client={queryClient}><BrowserRouter><Providers><RouteTree/></Providers></BrowserRouter></QueryClientProvider> }
