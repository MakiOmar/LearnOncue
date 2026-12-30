import fs from 'node:fs'
import path from 'node:path'
import { fileURLToPath } from 'node:url'

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..')

function flatten(obj, prefix = '') {
  const out = {}
  for (const [k, v] of Object.entries(obj)) {
    const key = prefix ? `${prefix}.${k}` : k
    if (v && typeof v === 'object' && !Array.isArray(v)) Object.assign(out, flatten(v, key))
    else out[key] = v
  }
  return out
}

const en = JSON.parse(fs.readFileSync(path.join(root, 'src/i18n/locales/en.json'), 'utf8'))
const ar = JSON.parse(fs.readFileSync(path.join(root, 'src/i18n/locales/ar.json'), 'utf8'))
const missing = Object.keys(flatten(en)).filter((key) => !(key in flatten(ar)))

if (missing.length) {
  console.error(`ar.json is missing ${missing.length} keys that exist in en.json:`)
  for (const key of missing) console.error(`  ${key}`)
  process.exit(1)
}

console.log('i18n check passed: every en.json key exists in ar.json')
