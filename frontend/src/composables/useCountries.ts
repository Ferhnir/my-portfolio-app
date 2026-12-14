import { ref } from 'vue'
import { api } from '@/api/client'
import type { ApiResponse } from '@/api/client'
import { isAuthenticated } from '@/auth'
import type { Country } from '@/types/completedTask'

const countries = ref<Country[]>([])
const loaded = ref(false)

let request: Promise<void> | null = null

async function load() {
    if (!isAuthenticated.value || loaded.value) {
        return
    }

    if (!request) {
        request = api<ApiResponse<Country[]>>('/countries', { toast: false })
            .then((response) => {
                countries.value = response.data
                loaded.value = true
            })
            .catch(() => undefined)
            .finally(() => {
                request = null
            })
    }

    await request
}

export function useCountries() {
    return {
        countries,
        load,
    }
}
