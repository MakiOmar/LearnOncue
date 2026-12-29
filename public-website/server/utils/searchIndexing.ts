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
    return response?.data?.search_indexing_enabled !== false
  } catch {
    return false
  }
}
