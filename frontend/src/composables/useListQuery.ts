import { computed, onBeforeUnmount, reactive, ref, watch, type Ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import type { Sort } from '@/components/base/DataTable.vue'

const PER_PAGE = [10, 15, 20, 30, 50, 100]
const first = (value: unknown) => String((Array.isArray(value) ? value[0] : value) ?? '')

function useQuerySync(read: () => Record<string, string>) {
  const route = useRoute()
  const router = useRouter()
  const name = route.name
  const sync = () => {
    if (route.name !== name) return
    const query = Object.fromEntries(Object.entries(read()).filter(([, value]) => value !== ''))
    router.replace({ query })
  }
  return { initial: (key: string) => first(route.query[key]), sync }
}

export function useListQuery<F extends Record<string, string>>(options: {
  filters: F
  fetch: (params: Record<string, any>) => Promise<any>
  sort?: Sort
  sortable?: string[]
  perPage?: number
}) {
  const defaults = { ...options.filters }
  const defaultSort = options.sort || { key: 'created_at', dir: 'desc' }
  const defaultPerPage = options.perPage || 15

  const search = ref('')
  const query = ref('')
  const filters = reactive({ ...defaults }) as F
  const page = ref(1)
  const perPage = ref(defaultPerPage)
  const sort = ref<Sort>({ ...defaultSort })

  const { initial, sync } = useQuerySync(() => ({
    search: query.value,
    ...Object.fromEntries(Object.keys(defaults).map((key) => [key, filters[key] === defaults[key] ? '' : filters[key] || 'all'])),
    page: page.value > 1 ? String(page.value) : '',
    per_page: perPage.value !== defaultPerPage ? String(perPage.value) : '',
    sort: sort.value.key !== defaultSort.key || sort.value.dir !== defaultSort.dir ? `${sort.value.key}:${sort.value.dir}` : '',
  }))

  search.value = query.value = initial('search')
  for (const key of Object.keys(defaults) as (keyof F & string)[]) {
    const value = initial(key)
    if (value) (filters as Record<string, string>)[key] = value === 'all' && defaults[key] ? '' : value
  }
  page.value = Math.max(1, Number.parseInt(initial('page'), 10) || 1)
  const requestedPerPage = Number(initial('per_page'))
  if (PER_PAGE.includes(requestedPerPage)) perPage.value = requestedPerPage
  const [sortKey, sortDir] = initial('sort').split(':')
  if (sortKey && options.sortable?.includes(sortKey)) sort.value = { key: sortKey, dir: sortDir === 'asc' ? 'asc' : 'desc' }

  const rows = ref<any[]>([])
  const total = ref<number | null>(null)
  const lastPage = ref(1)
  const loading = ref(true)
  const error = ref(false)
  const selected = ref<number[]>([])
  const filtered = ref(false)

  let requestId = 0
  let timer: ReturnType<typeof setTimeout> | undefined

  const filterParams = () => {
    const params: Record<string, string> = {}
    if (query.value.trim()) params.search = query.value.trim()
    for (const [key, value] of Object.entries(filters)) if (value) params[key] = value
    return params
  }

  const isFiltered = () => !!query.value.trim() || Object.keys(defaults).some((key) => filters[key] !== defaults[key])

  const load = async () => {
    const id = ++requestId
    const active = isFiltered()
    loading.value = true
    error.value = false
    selected.value = []
    sync()
    try {
      const response = await options.fetch({
        ...filterParams(),
        page: page.value,
        per_page: perPage.value,
        sort_by: sort.value.key,
        sort_order: sort.value.dir,
      })
      if (id !== requestId) return
      const payload = response?.data?.data ?? response?.data
      const list = Array.isArray(payload) ? payload : payload?.data || []
      lastPage.value = Math.max(1, payload?.last_page ?? 1)
      if (!list.length && page.value > lastPage.value) {
        page.value = lastPage.value
        return
      }
      rows.value = list
      total.value = payload?.total ?? list.length
      filtered.value = active
    } catch {
      if (id !== requestId) return
      error.value = true
      rows.value = []
      total.value = null
    } finally {
      if (id === requestId) loading.value = false
    }
  }

  watch(search, (value) => {
    clearTimeout(timer)
    if (value === query.value) return
    selected.value = []
    timer = setTimeout(() => (query.value = value), value ? 300 : 0)
  })

  watch(
    [query, () => JSON.stringify(filters), perPage, () => `${sort.value.key}:${sort.value.dir}`],
    () => (page.value = 1),
    { flush: 'sync' },
  )

  watch(
    () => JSON.stringify([query.value, filters, page.value, perPage.value, sort.value]),
    load,
    { immediate: true },
  )

  const clear = () => {
    clearTimeout(timer)
    search.value = ''
    query.value = ''
    Object.assign(filters, defaults)
  }

  const removeFilter = (key: string) => {
    if (key === 'search') {
      clearTimeout(timer)
      search.value = ''
      query.value = ''
    } else if (key in defaults) {
      ;(filters as Record<string, string>)[key] = defaults[key]
    }
  }

  const selectedRows = computed(() => rows.value.filter((row) => selected.value.includes(row.id)))

  onBeforeUnmount(() => {
    clearTimeout(timer)
    requestId++
  })

  return { search, filters, page, perPage, sort, rows, total, lastPage, loading, error, selected, selectedRows, filtered, load, clear, removeFilter, filterParams }
}

export function useUrlFilters(state: Record<string, Ref<string>>) {
  const { initial, sync } = useQuerySync(() => Object.fromEntries(Object.entries(state).map(([key, value]) => [key, value.value])))
  for (const [key, value] of Object.entries(state)) {
    const stored = initial(key)
    if (stored) value.value = stored
  }
  watch(Object.values(state), sync)
}

export function filterChips(filters: Record<string, string>, definitions: Record<string, [string, { value: string | number; label: string }[]]>) {
  return Object.entries(definitions)
    .filter(([key]) => filters[key])
    .map(([key, [label, options]]) => ({
      key,
      label: `${label}: ${options.find((option) => String(option.value) === filters[key])?.label ?? filters[key]}`,
    }))
}
