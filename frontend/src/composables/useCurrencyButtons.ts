import { ref } from 'vue'
import { api } from '@/api/client'
import type { ApiResponse } from '@/api/client'
import { isAuthenticated } from '@/auth'

const buttons = ref<string[]>(['GBP', 'USD', 'EUR'])
const open = ref(false)
const loaded = ref(false)

let request: Promise<void> | null = null

async function load() {
    if (!isAuthenticated.value || loaded.value) {
        return
    }

    if (!request) {
        request = api<ApiResponse<{ currencies: string[] }>>('/settings/currency-buttons', { toast: false })
            .then((response) => {
                if (response.data.currencies.length > 0) {
                    buttons.value = response.data.currencies
                }

                loaded.value = true
            })
            .catch(() => undefined)
            .finally(() => {
                request = null
            })
    }

    await request
}

async function openDefaults() {
    await load()
    open.value = true
}

function closeDefaults() {
    open.value = false
}

async function save(currencies: string[]) {
    const response = await api<ApiResponse<{ currencies: string[] }>>('/settings/currency-buttons', {
        method: 'PUT',
        body: { currencies },
        toast: false,
    })

    buttons.value = response.data.currencies
    loaded.value = true
    open.value = false
}

export function useCurrencyButtons() {
    return {
        buttons,
        open,
        load,
        save,
        openDefaults,
        closeDefaults,
    }
}
