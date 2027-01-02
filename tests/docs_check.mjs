// Validate tracked Markdown local targets and fragments; no network or dependencies.
import { execFileSync } from 'node:child_process'
import { readFileSync, existsSync, statSync } from 'node:fs'
import { dirname, resolve, relative } from 'node:path'
const root = resolve(import.meta.dirname, '..')
const files = [...new Set(execFileSync('git', ['-c', 'core.quotePath=false', 'ls-files', '-z', '--cached', '--others', '--exclude-standard', '*.md'], { cwd: root, encoding: 'utf8' })
  .split('\0').filter(Boolean))]
let targets = 0, fragments = 0
const errors = []
function headings(file) {
  const counts = new Map(), ids = new Set()
  let fence = false
  for (const line of readFileSync(file, 'utf8').split(/\r?\n/)) {
    if (/^\s*```/.test(line)) fence = !fence
    if (fence) continue
    const match = /^#{1,6}\s+(.+?)(?:\s+#+)?$/.exec(line)
    if (!match) continue
    const id = match[1].replace(/<[^>]*>/g, '').replace(/!?(\[[^\]]*\])\([^)]*\)/g, '$1')
      .replace(/[\[\]`*_~]/g, '').toLowerCase().replace(/[^\p{L}\p{M}\p{N}_\-\s]/gu, '').replace(/\s/g, '-')
    const n = counts.get(id) || 0
    ids.add(n ? `${id}-${n}` : id)
    counts.set(id, n + 1)
  }
  for (const match of readFileSync(file, 'utf8').matchAll(/<a\s+(?:id|name)=["']([^"']+)["']/g)) ids.add(match[1])
  return ids
}
const cache = new Map()
for (const file of files) {
  const text = readFileSync(resolve(root, file), 'utf8')
  // Fenced command examples are not Markdown navigation targets.
  const prose = text.replace(/^```[^\n]*\n[\s\S]*?^```/gm, '')
  for (const match of prose.matchAll(/\]\((?:<([^>]+)>|([^\s)]+))(?:\s+"[^"]*")?\)/g)) {
    const target = match[1] || match[2]
    if (/^(?:https?:|mailto:|data:)/i.test(target)) continue
    const [raw, fragment = ''] = target.split('#', 2)
    let decoded, decodedFragment
    try { decoded = decodeURIComponent(raw); decodedFragment = decodeURIComponent(fragment) } catch { errors.push(`${file}: invalid URL ${target}`); continue }
    const dest = raw ? resolve(root, dirname(file), decoded) : resolve(root, file)
    targets++
    if (!existsSync(dest)) { errors.push(`${file}: missing ${target}`); continue }
    if (!fragment || statSync(dest).isDirectory()) continue
    fragments++
    if (/^L\d+(?:-L?\d+)?$/.test(fragment)) {
      const range = fragment.match(/\d+/g).map(Number), first = range[0], last = range.at(-1)
      if (first < 1 || first > last || last > readFileSync(dest, 'utf8').split(/\r?\n/).length) errors.push(`${file}: line range ${target}`)
    } else if (/\.md$/i.test(dest)) {
      if (!cache.has(dest)) cache.set(dest, headings(dest))
      if (!cache.get(dest).has(decodedFragment)) errors.push(`${file}: missing heading ${target} (${relative(root, dest)})`)
    }
  }
}
console.log(`${files.length} Markdown files; ${targets} local targets; ${fragments} fragments; ${errors.length} errors`)
for (const error of errors) console.error(error)
process.exitCode = errors.length ? 1 : 0
