// Smoke chỉ GET trên PHP + DB seed local, không bootstrap session hoặc ghi dữ liệu.
import assert from 'node:assert/strict'
import api, { ApiError } from '../src/services/api.js'

function checkEnvelope(response) {
  assert.equal(response.success, true)
  assert.equal(response.code, 200)
  assert.equal(typeof response.message, 'string')
  assert.deepEqual(response.errors, {})
}

const first = await api.get('announcement.php')
checkEnvelope(first)
assert.deepEqual(first.data.pagination, { page: 1, per_page: 5, total: 12, total_pages: 3 })
assert.equal(first.data.items.length, 5)
console.log('PASS GET announcement: HTTP 200, envelope, page=1/per_page=5, total=12, 5 items')

const last = await api.get('announcement.php', { page: 3 })
checkEnvelope(last)
assert.deepEqual(last.data.pagination, { page: 3, per_page: 5, total: 12, total_pages: 3 })
assert.equal(last.data.items.length, 2)
console.log('PASS GET page=3: per_page=5, 2 items')

const item = first.data.items[0]
assert.equal(typeof item.id, 'number')
const detail = await api.get('announcement.php', { id: item.id })
checkEnvelope(detail)
assert.deepEqual(detail.data, item)
const search = await api.get('announcement.php', { q: item.title, per_page: 5 })
checkEnvelope(search)
assert.ok(search.data.items.some((found) => found.id === item.id))
console.log('PASS GET detail + UTF-8 query')

for (const [query, status, field] of [[{ page: 0 }, 422, 'page'], [{ id: 4294967295 }, 404, null]]) {
  await assert.rejects(api.get('announcement.php', query), (error) => {
    assert.ok(error instanceof ApiError)
    assert.equal(error.status, status)
    assert.equal(error.code, status)
    assert.equal(typeof error.message, 'string')
    assert.equal(typeof error.errors, 'object')
    if (field) assert.equal(typeof error.errors[field], 'string')
    return true
  })
  console.log(`PASS GET error: HTTP ${status}, message/errors retained`)
}
