import assert from 'node:assert/strict'
import { test } from 'node:test'
import { paginationItems } from '../src/utils/pagination.js'

test('pagination exposes boundaries, current neighbourhood and ellipses', () => {
  assert.deepEqual(paginationItems(6, 11), [1, 2, 'gap-2', 5, 6, 7, 'gap-7', 10, 11])
  assert.deepEqual(paginationItems(1, 3), [1, 2, 3])
  assert.deepEqual(paginationItems(11, 11), [1, 2, 'gap-2', 10, 11])
  assert.deepEqual(paginationItems(4, 7), [1, 2, 3, 4, 5, 6, 7])
})
test('pagination bounds current page and never expands with a huge total', () => {
  assert.deepEqual(paginationItems(0, 1), [1])
  assert.deepEqual(paginationItems(4, 0), [])
  assert.ok(paginationItems(50000, 100000).length <= 11)
})
