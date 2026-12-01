import list from '@/data/currencies.json'

export interface CurrencyOption {
    code: string
    name: string
}

export const currencies = list as CurrencyOption[]

const majorCodes = [
    'GBP',
    'USD',
    'EUR',
    'AUD',
    'BRL',
    'CAD',
    'CHF',
    'CNY',
    'CZK',
    'DKK',
    'HKD',
    'INR',
    'JPY',
    'KRW',
    'MXN',
    'NOK',
    'NZD',
    'PLN',
    'SAR',
    'SEK',
    'SGD',
    'THB',
    'TRY',
    'AED',
    'ZAR',
]

export const majorCurrencies = majorCodes.flatMap((code) => {
    const currency = currencies.find((item) => item.code === code)

    return currency ? [currency] : []
})
