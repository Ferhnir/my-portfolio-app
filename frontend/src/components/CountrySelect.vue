<script setup lang="ts">
import { onMounted } from 'vue'
import { useCountries } from '@/composables/useCountries'

defineProps<{
    id?: string
}>()

const model = defineModel<string>({ required: true })
const { countries, load } = useCountries()

onMounted(() => {
    void load()
})
</script>

<template>
  <select
      :id="id"
      v-model="model"
      name="country_code"
      required
      class="w-full cursor-pointer rounded-md border border-linear-border bg-linear-field py-2 pl-3 pr-9 text-xs font-cyber-display text-linear-text outline-none focus:border-linear-border-hover"
  >
    <option value="" disabled>Select a country</option>
    <option v-for="country in countries" :key="country.code" :value="country.code">
      {{ country.name }}
    </option>
  </select>
</template>
