export const isSearchIndexingEnabled = async (locale = 'ar'): Promise<boolean> => {
  const config = useRuntimeConfig()
  try {
    const response = await $fetch<{ data?: { search_indexing_enabled?: boolean } }>(
      `${config.public.apiServerBase}/settings`,
      {
        params: { locale },
        headers: {
          Accept: 'application/json',
          'Accept-Language': locale,
          'X-Content-Locale': locale,
        },
      },
    )
    // Fail closed: only an explicit true allows indexing; missing/invalid → noindex header.
    return response?.data?.search_indexing_enabled === true
  } catch {
    return false
  }
}
