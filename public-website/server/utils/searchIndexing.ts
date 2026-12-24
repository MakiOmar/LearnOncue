export const isSearchIndexingEnabled = async (): Promise<boolean> => {
  const config = useRuntimeConfig()
  try {
    const response = await $fetch<{ data?: { search_indexing_enabled?: boolean } }>(
      `${config.public.apiServerBase}/settings`
    )
    return response?.data?.search_indexing_enabled !== false
  } catch {
    return true
  }
}
