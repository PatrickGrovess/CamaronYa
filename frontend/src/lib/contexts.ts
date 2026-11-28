import { createContext, useContext } from 'react'
import type { User } from './types'

export type ToastTone = 'success' | 'error'
export const ToastContext = createContext<(message: string, tone?: ToastTone) => void>(() => {})
export const AuthContext = createContext<{ user: User | null; loading: boolean }>({ user: null, loading: true })
export const useToast = () => useContext(ToastContext)
export const useAuth = () => useContext(AuthContext)
