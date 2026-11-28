export class ApiError extends Error {
  status: number
  errors?: Record<string, string[]>
  constructor(message: string, status: number, errors?: Record<string, string[]>) { super(message); this.status = status; this.errors = errors }
}

function xsrfToken() {
  const cookie = document.cookie.split('; ').find((item) => item.startsWith('XSRF-TOKEN='))
  return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : ''
}

async function csrf() {
  if (!xsrfToken()) await fetch('/sanctum/csrf-cookie', { credentials: 'include', headers: { Accept: 'application/json' } })
}

export async function api<T = unknown>(path: string, options: RequestInit = {}): Promise<T> {
  const method = (options.method ?? 'GET').toUpperCase()
  if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) await csrf()
  const headers = new Headers(options.headers)
  headers.set('Accept', 'application/json')
  if (options.body && !(options.body instanceof FormData)) headers.set('Content-Type', 'application/json')
  if (method !== 'GET' && xsrfToken()) headers.set('X-XSRF-TOKEN', xsrfToken())
  const response = await fetch(`/api${path}`, { ...options, method, headers, credentials: 'include' })
  const body = response.status === 204 ? null : await response.json().catch(() => null)
  if (!response.ok) {
    const firstError = body?.errors ? Object.values(body.errors).flat()[0] : null
    throw new ApiError(firstError ?? body?.message ?? 'Ocurrió un error al consultar el servidor.', response.status, body?.errors)
  }
  return body as T
}

export const dataOf = <T,>(result: { data: T } | T): T => (result && typeof result === 'object' && 'data' in result ? result.data : result) as T
export const json = (value: unknown): string => JSON.stringify(value)
