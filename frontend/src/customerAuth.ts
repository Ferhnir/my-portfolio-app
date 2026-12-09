import { computed, ref } from 'vue'

const TOKEN_KEY = 'customer_sanctum_token'
const token = ref(localStorage.getItem(TOKEN_KEY) || '')

export const isCustomerAuthenticated = computed(() => token.value !== '')

export function getCustomerToken() {
    return token.value
}

export function setCustomerToken(value: string) {
    if (value) {
        token.value = value
        localStorage.setItem(TOKEN_KEY, value)
        return
    }

    token.value = ''
    localStorage.removeItem(TOKEN_KEY)
}
