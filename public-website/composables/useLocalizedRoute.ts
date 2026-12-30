export const useLocalizedRoute = () => {
  const route = useRoute()
  const { localizedPath, pathWithoutLocalePrefix } = useContentLocale()

  const localePath = (path: string) => localizedPath(path)

  const switchLocaleTo = (code: string) => {
    const base = pathWithoutLocalePrefix(route.path)
    return {
      path: localizedPath(base, code),
      query: route.query,
    }
  }

  return {
    localePath,
    switchLocaleTo,
    pathWithoutLocalePrefix,
    localizedPath,
  }
}