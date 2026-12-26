import { ref } from 'vue'
import { api } from '@/api/client'
import type { ApiResponse } from '@/api/client'
import { addressPayload } from '@/types/completedTask'
import type { AddressDraft, CompletedTask, Customer, CustomerAddress, SharedCustomer } from '@/types/completedTask'

export function useCompletedTasks() {
    const customers = ref<Customer[]>([])
    const loading = ref(false)
    const saving = ref(false)
    const error = ref('')

    async function load(quiet = false) {
        if (!quiet) {
            loading.value = true
        }

        error.value = ''

        try {
            const response = await api<ApiResponse<Customer[]>>('/customers', { toast: false })
            customers.value = response.data
        } catch (reason) {
            error.value = reason instanceof Error ? reason.message : 'Could not load customers.'
        } finally {
            loading.value = false
        }
    }

    async function createCustomer(details: {
        name: string
        email: string
        phone?: string | null
        hourlyRate: string
        currency: string
        addresses: AddressDraft[]
    }) {
        saving.value = true

        try {
            const response = await api<ApiResponse<Customer>>('/customers', {
                method: 'POST',
                body: {
                    name: details.name,
                    email: details.email,
                    phone: details.phone?.trim() || null,
                    hourly_rate: details.hourlyRate,
                    currency: details.currency,
                    addresses: details.addresses.map(addressPayload),
                },
                toast: false,
            })
            await load(true)

            return response.data
        } finally {
            saving.value = false
        }
    }

    async function addAddress(customer: Customer, draft: AddressDraft) {
        saving.value = true

        try {
            const response = await api<ApiResponse<CustomerAddress>>(`/customers/${customer.id}/addresses`, {
                method: 'POST',
                body: addressPayload(draft),
                toast: false,
            })
            await load(true)

            return response.data
        } finally {
            saving.value = false
        }
    }

    async function updateAddress(customer: Customer, addressId: number, draft: AddressDraft) {
        saving.value = true

        try {
            const response = await api<ApiResponse<CustomerAddress>>(`/customers/${customer.id}/addresses/${addressId}`, {
                method: 'PATCH',
                body: addressPayload(draft),
                toast: false,
            })
            await load(true)

            return response.data
        } finally {
            saving.value = false
        }
    }

    async function removeAddress(customer: Customer, addressId: number) {
        saving.value = true

        try {
            await api(`/customers/${customer.id}/addresses/${addressId}`, {
                method: 'DELETE',
                toast: false,
            })
            await load(true)
        } finally {
            saving.value = false
        }
    }

    async function updateRate(customer: Customer, details: {
        name: string
        email: string
        phone?: string | null
        hourlyRate: string
        currency: string
    }) {
        saving.value = true

        try {
            const response = await api<ApiResponse<Customer>>(`/customers/${customer.id}`, {
                method: 'PATCH',
                body: {
                    name: details.name,
                    email: details.email,
                    phone: details.phone?.trim() || null,
                    hourly_rate: details.hourlyRate,
                    currency: details.currency,
                },
                toast: false,
            })
            const index = customers.value.findIndex((item) => item.id === customer.id)

            if (index >= 0) {
                customers.value[index] = {
                    ...customers.value[index],
                    name: response.data.name,
                    email: response.data.email,
                    phone: response.data.phone,
                    hourly_rate: response.data.hourly_rate,
                    currency: response.data.currency,
                }
            }

            await load(true)
        } finally {
            saving.value = false
        }
    }

    async function removeCustomer(customer: Customer) {
        saving.value = true

        try {
            await api(`/customers/${customer.id}`, { method: 'DELETE', toast: false })
            await load()
        } finally {
            saving.value = false
        }
    }

    async function sendLink(customer: Customer) {
        saving.value = true

        try {
            const response = await api<ApiResponse<null>>(`/customers/${customer.id}/access-link`, {
                method: 'POST',
                toast: false,
            })

            return response.message || 'The link was sent.'
        } finally {
            saving.value = false
        }
    }

    async function rotateAccess(customer: Customer) {
        saving.value = true

        try {
            await api(`/customers/${customer.id}/access-token`, { method: 'POST', toast: false })
            await load()
        } finally {
            saving.value = false
        }
    }

    async function addTask(customer: Customer, task: { title: string, description: string, notes: string, minutes: number, hourlyRate: string, currency: string, isComplete?: boolean, completedOn: string }) {
        saving.value = true

        try {
            await api(`/customers/${customer.id}/completed-tasks`, {
                method: 'POST',
                toast: false,
                body: {
                    title: task.title,
                    description: task.description || null,
                    notes: task.notes || null,
                    minutes: task.minutes,
                    hourly_rate: task.hourlyRate,
                    currency: task.currency,
                    is_complete: Boolean(task.isComplete),
                    completed_on: task.completedOn || null,
                },
            })
            await load()
        } finally {
            saving.value = false
        }
    }

    async function updateTask(customer: Customer, taskId: number, task: { title: string, description: string, notes: string, minutes: number, hourlyRate: string, currency: string, isComplete?: boolean, completedOn: string }) {
        saving.value = true

        try {
            await api(`/customers/${customer.id}/completed-tasks/${taskId}`, {
                method: 'PATCH',
                toast: false,
                body: {
                    title: task.title,
                    description: task.description || null,
                    notes: task.notes || null,
                    minutes: task.minutes,
                    hourly_rate: task.hourlyRate,
                    currency: task.currency,
                    is_complete: Boolean(task.isComplete),
                    completed_on: task.completedOn || null,
                },
            })
            await load()
        } finally {
            saving.value = false
        }
    }

    async function recordPayment(customer: Customer, payment: { amount: string, currency: string, paidOn: string, taskIds: number[] }) {
        saving.value = true

        try {
            await api(`/customers/${customer.id}/payments`, {
                method: 'POST',
                toast: false,
                body: {
                    amount: payment.amount,
                    currency: payment.currency,
                    paid_on: payment.paidOn,
                    completed_task_ids: payment.taskIds,
                },
            })
            await load(true)
        } finally {
            saving.value = false
        }
    }

    async function removeTask(customer: Customer, task: CompletedTask) {
        saving.value = true

        try {
            await api(`/customers/${customer.id}/completed-tasks/${task.id}`, { method: 'DELETE', toast: false })
            await load()
        } finally {
            saving.value = false
        }
    }

    async function requestAccessLink(email: string) {
        const response = await api<ApiResponse<Record<string, never>>>('/customer-access/request', {
            method: 'POST',
            body: { email },
            auth: false,
            toast: false,
        })

        return response.message || 'If that email is on file, a sign-in link is on the way.'
    }

    async function redeemAccess(uuid: string, token: string) {
        const response = await api<ApiResponse<{
            sanctum_token: string
            expires_at: string | null
            customer: { name: string }
        }>>('/customer-access/redeem', {
            method: 'POST',
            body: { uuid, token },
            auth: false,
            toast: false,
        })

        return response.data
    }

    async function openPortal() {
        const response = await api<ApiResponse<SharedCustomer>>('/customer/portal', {
            auth: 'customer',
            toast: false,
        })

        return response.data
    }

    async function logoutPortal() {
        await api('/customer/logout', {
            method: 'POST',
            auth: 'customer',
            toast: false,
        })
    }

    async function openShare(token: string) {
        const response = await api<ApiResponse<SharedCustomer>>(`/customer-access/${token}`, {
            auth: false,
            toast: false,
        })

        return response.data
    }

    return {
        customers,
        loading,
        saving,
        error,
        load,
        createCustomer,
        addAddress,
        updateAddress,
        removeAddress,
        updateRate,
        removeCustomer,
        sendLink,
        rotateAccess,
        addTask,
        updateTask,
        recordPayment,
        removeTask,
        requestAccessLink,
        redeemAccess,
        openPortal,
        logoutPortal,
        openShare,
    }
}
