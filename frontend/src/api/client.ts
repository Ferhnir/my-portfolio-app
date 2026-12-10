import { setToken } from '@/auth'
import { setCustomerToken } from '@/customerAuth'
import { toastApiError } from '@/toast'

const baseUrl = import.meta.env.VITE_API_URL || 'https://api.portfolio.test'

export interface ApiResponse<T> {
    data: T
    message?: string
}

interface ApiFailure {
    message?: string
    errors?: Record<string, string[]>
}

export interface ApiRequest {
    method?: string
    body?: unknown
    auth?: boolean | 'customer'
    toast?: boolean
}

export class ApiError extends Error {
    status: number
    errors: Record<string, string[]>

    constructor(message: string, status: number, errors: Record<string, string[]> = {}) {
        super(message)
        this.name = 'ApiError'
        this.status = status
        this.errors = errors
    }
}

export async function api<T>(path: string, { method = 'GET', body, auth = true, toast = true }: ApiRequest = {}): Promise<T> {
    const headers: Record<string, string> = {
        Accept: 'application/json',
    }

    const isForm = body instanceof FormData

    if (body !== undefined && !isForm) {
        headers['Content-Type'] = 'application/json'
    }

    let sentAdminToken = false
    let sentCustomerToken = false

    if (auth === 'customer') {
        const token = localStorage.getItem('customer_sanctum_token')

        if (token) {
            headers.Authorization = `Bearer ${token}`
            sentCustomerToken = true
        }
    } else if (auth) {
        const token = localStorage.getItem('sanctum_token')

        if (token) {
            headers.Authorization = `Bearer ${token}`
            sentAdminToken = true
        }
    }

    const response = await fetch(`${baseUrl}/api${path}`, {
        method,
        headers,
        body: body === undefined ? undefined : isForm ? body : JSON.stringify(body),
    })

    const payload = await response.json().catch(() => ({})) as ApiFailure & T

    if (!response.ok) {
        const error = new ApiError(
            payload.message || 'Request failed.',
            response.status,
            payload.errors || {},
        )

        if (response.status === 401 && sentAdminToken) {
            setToken('')
        }

        if (response.status === 401 && sentCustomerToken) {
            setCustomerToken('')
        }

        if (toast) {
            toastApiError(error)
        }

        throw error
    }

    return payload
}
