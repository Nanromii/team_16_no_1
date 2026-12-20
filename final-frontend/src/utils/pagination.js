// Always expose the first two, current neighbourhood and last two pages.
export function paginationItems(current, total) {
  if (!Number.isInteger(total) || total < 1) return []
  const page = Math.min(total, Math.max(1, current))
  const selected = new Set([1, 2, page - 1, page, page + 1, total - 1, total])
  const numbers = [...selected].filter(value => value >= 1 && value <= total).sort((a, b) => a - b)
  const result = []
  for (const value of numbers) {
    const previous = result.at(-1)
    if (typeof previous === 'number' && value - previous === 2) result.push(previous + 1)
    else if (typeof previous === 'number' && value - previous > 2) result.push(`gap-${previous}`)
    result.push(value)
  }
  return result
}
