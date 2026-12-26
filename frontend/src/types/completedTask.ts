export type PaymentStatus = 'paid' | 'partial' | 'unpaid'

export interface CompletedTask {
    id: number
    title: string
    description: string | null
    notes: string | null
    minutes: number | null
    hourly_rate: string | null
    currency: string | null
    is_complete: boolean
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

export interface Country {
    code: string
    name: string
}

export interface CustomerAddress {
    id: number
    label: string | null
    is_primary: boolean
    line1: string
    line2: string | null
    line3: string | null
    city: string
    region: string | null
    postcode: string
    country_code: string
}

export interface AddressDraft {
    label: string
    is_primary: boolean
    line1: string
    line2: string
    line3: string
    city: string
    region: string
    postcode: string
    country_code: string
}

export function emptyAddressDraft(isPrimary = false): AddressDraft {
    return {
        label: '',
        is_primary: isPrimary,
        line1: '',
        line2: '',
        line3: '',
        city: '',
        region: '',
        postcode: '',
        country_code: '',
    }
}

export function addressPayload(draft: AddressDraft) {
    return {
        label: draft.label.trim() || null,
        is_primary: draft.is_primary,
        line1: draft.line1.trim(),
        line2: draft.line2.trim() || null,
        line3: draft.line3.trim() || null,
        city: draft.city.trim(),
        region: draft.region.trim() || null,
        postcode: draft.postcode.trim(),
        country_code: draft.country_code,
    }
}

export function isAddressDraftComplete(draft: AddressDraft) {
    return draft.line1.trim() !== ''
        && draft.city.trim() !== ''
        && draft.postcode.trim() !== ''
        && draft.country_code !== ''
}

export interface Customer {
    id: number
    uuid: string
    name: string
    email: string | null
    phone: string | null
    hourly_rate: string | null
    currency: string | null
    addresses: CustomerAddress[]
    access_token: string
    tasks: CompletedTask[]
    payments: CustomerPayment[]
}

export interface CalendarTask {
    key: string
    id?: number
    title: string
    description: string | null
    notes: string | null
    minutes: number | null
    completedOn: string | null
    hourlyRate?: string | null
    currency?: string | null
    isComplete?: boolean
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
        description: string | null
        minutes: number | null
        is_complete: boolean
        status: PaymentStatus | null
        completed_on: string | null
    }>
}
