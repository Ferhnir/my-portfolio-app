<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ApiError } from '@/api/client'
import { setCustomerToken } from '@/customerAuth'
import { useCompletedTasks } from '@/composables/useCompletedTasks'

const route = useRoute()
const router = useRouter()
const { redeemAccess } = useCompletedTasks()
const error = ref('')
const loading = ref(true)

onMounted(async () => {
    const uuid = String(route.params.uuid || '')
    const token = String(route.params.token || '')

    try {
        const session = await redeemAccess(uuid, token)
        setCustomerToken(session.sanctum_token)
        await router.replace({ name: 'completed-tasks' })
    } catch (reason) {
        error.value = reason instanceof ApiError && reason.status === 404
            ? 'This link is invalid or has already been used.'
            : 'Could not open your calendar.'
    } finally {
        loading.value = false
    }
})
</script>

<template>
  <div class="mx-auto max-w-7xl space-y-8 p-8">
    <header class="space-y-2 border-b border-linear-border pb-6">
      <h1 class="flex items-center gap-3 text-[22px] font-bold uppercase tracking-tight text-linear-text">
        <span class="text-linear-green">//</span>
        Opening calendar
      </h1>
    </header>

    <p v-if="loading" class="text-xs uppercase tracking-wide text-linear-secondary">
      Checking your link.
    </p>
    <p v-else-if="error" class="text-xs uppercase tracking-wide text-linear-red" role="alert">
      {{ error }}
    </p>
  </div>
</template>
