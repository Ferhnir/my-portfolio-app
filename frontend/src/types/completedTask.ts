export type PaymentStatus = 'paid' | 'partial' | 'unpaid'

export interface CompletedTask {
    id: number
    title: string
    notes: string | null
    minutes: number | null
    hourly_rate: string | null
    currency: string | null
    value: string | null
    paid: string
    status: PaymentStatus | null
    completed_on: string | null
}

export interface CustomerPayment {
    id: number
    amount: string
    currency: string
    paid_on: string
    allocations: Array<{
        completed_task_id: number
        amount: string
    }>
}

export const taskDurations = Array.from({ length: 24 }, (_, index) => (index + 1) * 30)

export function formatMoney(amount: number, currency: string) {
    try {
        return new Intl.NumberFormat('en', {
            style: 'currency',
            currency,
            currencyDisplay: 'narrowSymbol',
        }).format(amount)
    } catch {
        return `${amount.toFixed(2)} ${currency}`
    }
}

export function formatMinutes(minutes: number) {
    const hours = Math.floor(minutes / 60)
    const rest = minutes % 60

    if (hours === 0) {
        return `${rest} min`
    }

    if (rest === 0) {
        return `${hours} h`
    }

    return `${hours} h ${rest} min`
}

export interface Customer {
    id: number
    uuid: string
    name: string
    email: string | null
    hourly_rate: string | null
    currency: string | null
    access_token: string
    tasks: CompletedTask[]
    payments: CustomerPayment[]
}

export interface CalendarTask {
    key: string
    id?: number
    title: string
    notes: string | null
    minutes: number | null
    completedOn: string | null
    hourlyRate?: string | null
    currency?: string | null
    value?: string | null
    status?: PaymentStatus | null
    label?: string
}

export interface PortalBalance {
    currency: string
    open: string
}

export interface SharedCustomer {
    name: string
    balances: PortalBalance[]
    tasks: Array<{
        title: string
        notes: string | null
        minutes: number | null
        status: PaymentStatus | null
        completed_on: string | null
    }>
}
