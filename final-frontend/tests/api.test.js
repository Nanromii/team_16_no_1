import assert from 'node:assert/strict'
import { test } from 'node:test'
import api, { API_BASE_URL, ApiError, createApiClient } from '../src/services/api.js'
import {
  adminSession, announcement, announcementPage, envelope, guestSession, jsonResponse, userSession,
} from './fixtures/api.js'

function harness(responses, baseUrl) {
  const calls = []
  const client = createApiClient({
    baseUrl,
    fetchImpl: async (url, options) => {
      calls.push({ url, ...options })
      assert.ok(responses.length, 'Fetch ngoài dự kiến (retry/bootstrap/logout).')
      const response = responses.shift()
      if (response instanceof Error) throw response
      return response
    },
  })
  return { client, calls }
}

function checkError(error, status, kind = 'http') {
  assert.ok(error instanceof ApiError)
  assert.equal(error.success, false)
  assert.equal(error.status, status)
  assert.equal(error.kind, kind)
  assert.equal(Array.isArray(error.errors), false)
  assert.equal(typeof error.errors, 'object')
  return true
}

test('import và tạo client không fetch; GET announcement không cần session hay phân trang mặc định client', async (t) => {
  const fetchMock = t.mock.method(globalThis, 'fetch', async () => {
    throw new Error('Không được fetch lúc import.')
  })
  const fresh = await import(`../src/services/api.js?no-bootstrap=${Date.now()}`)
  assert.equal(fetchMock.mock.callCount(), 0)
  assert.equal(typeof api.get, 'function')
  assert.equal(typeof fresh.default.get, 'function')
  assert.equal(API_BASE_URL, 'http://127.0.0.1:8000/app/controller')

  const { client, calls } = harness([jsonResponse(announcementPage)])
  assert.equal(calls.length, 0)
  assert.deepEqual(await client.get('announcement.php'), envelope(announcementPage))
  assert.equal(calls.length, 1)
  assert.equal(calls[0].url, `${API_BASE_URL}/announcement.php`)
  assert.equal(calls[0].method, 'GET')
  assert.equal(calls[0].credentials, 'include')
  assert.equal(Object.hasOwn(calls[0], 'body'), false)
  assert.equal(calls[0].headers.has('X-CSRF-Token'), false)
  assert.equal(calls[0].headers.has('Content-Type'), false)
})

test('download CSV dùng credentials, kiểm content-type/attachment và không biến JSON lỗi thành file', async () => {
  const csv = new Response('\uFEFFSTT,Mã thiết bị\n', {
    status: 200,
    headers: {
      'Content-Type': 'text/csv; charset=UTF-8',
      'Content-Disposition': 'attachment; filename="borrow_history_20270101_120000.csv"',
    },
  })
  const { client, calls } = harness([csv])
  const result = await client.download('history_csv.php', {
    device_q: 'Máy & 100%',
    borrower_q: 'Người + tên',
    overdue: '1',
  })
  assert.equal(result.filename, 'borrow_history_20270101_120000.csv')
  assert.equal(await result.blob.text(), 'STT,Mã thiết bị\n')
  const url = new URL(calls[0].url)
  assert.equal(url.pathname, '/app/controller/history_csv.php')
  assert.equal(url.searchParams.get('device_q'), 'Máy & 100%')
  assert.equal(calls[0].credentials, 'include')
  assert.equal(calls[0].headers.get('Accept'), 'text/csv')

  const denied = harness([
    jsonResponse(null, 403, 'Phiên admin không còn quyền truy cập.', { session: 'Hết phiên.' }),
  ])
  await assert.rejects(denied.client.download('history_csv.php'), (error) => {
    checkError(error, 403)
    assert.equal(error.kind, 'http')
    assert.equal(error.message, 'Phiên admin không còn quyền truy cập.')
    return true
  })
})

test('CSV rejects HTML/JSON successes, missing/unsafe attachment metadata and interrupted bodies', async () => {
  for (const [contentType, disposition] of [
    ['application/json', 'attachment; filename="borrow_history_20270102_120000.csv"'],
    ['text/html', ''], ['text/csv', ''],
    ['text/csv', 'inline; filename="borrow_history_20270102_120000.csv"'],
    ['text/csv', 'attachment; filename="../secret.csv"'],
  ]) {
    const { client } = harness([new Response('body', { headers: {
      'Content-Type': contentType, 'Content-Disposition': disposition,
    } })])
    await assert.rejects(client.download('history_csv.php'), e => checkError(e, 200, 'response'))
  }
  const { client } = harness([new TypeError('network'), new Response('<html>Error</html>', { status: 500 })])
  await assert.rejects(client.download('history_csv.php'), e => checkError(e, 0, 'network'))
  await assert.rejects(client.download('history_csv.php'), e => checkError(e, 500, 'response'))
  const broken = new Response('csv', { headers: { 'Content-Type': 'text/csv',
    'Content-Disposition': 'attachment; filename="borrow_history_20270102_120000.csv"' } })
  broken.blob = async () => { throw new TypeError('interrupted') }
  await assert.rejects(harness([broken]).client.download('history_csv.php'), e => checkError(e, 0, 'network'))
})

test('CSV validates endpoint/query before fetch and omits only empty filters', async () => {
  const { client, calls } = harness([])
  for (const endpoint of ['../secret.php', 'history_csv.php?page=1']) await assert.rejects(client.download(endpoint), TypeError)
  for (const query of [null, [], { q: {} }, { overdue: true }, { q: Infinity }]) await assert.rejects(client.download('history_csv.php', query), TypeError)
  assert.equal(calls.length, 0)
})

test('base URL môi trường và query UTF-8, số, flag 0/1, mảng PHP; không tự đổi snake_case', async () => {
  const { client, calls } = harness([jsonResponse(announcementPage)], 'http://127.0.0.1:9000/app/controller/')
  await client.get('devices.php', {
    q: 'máy chiếu & 100%_!', page: 2, per_page: 20, mine: 0,
    available_flags: [1, 0], 'loan_statuses[]': ['free', 'borrowed'],
    building: '', unused: undefined, omitted: null,
  })
  const url = new URL(calls[0].url)
  assert.equal(url.origin + url.pathname, 'http://127.0.0.1:9000/app/controller/devices.php')
  assert.equal(url.searchParams.get('q'), 'máy chiếu & 100%_!')
  assert.equal(url.searchParams.get('page'), '2')
  assert.equal(url.searchParams.get('per_page'), '20')
  assert.equal(url.searchParams.get('mine'), '0')
  assert.equal(url.searchParams.get('building'), '')
  assert.deepEqual(url.searchParams.getAll('available_flags[]'), ['1', '0'])
  assert.deepEqual(url.searchParams.getAll('loan_statuses[]'), ['free', 'borrowed'])
  assert.equal(url.searchParams.has('loan_statuses[][]'), false)
  assert.equal(url.searchParams.has('unused'), false)
  assert.equal(url.searchParams.has('omitted'), false)
})

test('GET/POST/PUT/DELETE, JSON, 201 và 200/data null; credentials mọi request, CSRF chỉ ghi', async () => {
  const { client, calls } = harness([
    jsonResponse(guestSession), jsonResponse(announcement, 201),
    jsonResponse(announcement), jsonResponse(), jsonResponse(announcement),
  ])
  const body = { title: 'Tên & dấu', content: 'Nội dung', max_hours: 8 }
  assert.deepEqual(await client.post('announcement.php', body), envelope(announcement, 201))
  assert.deepEqual(await client.put('announcement.php', body, { id: 12 }), envelope(announcement))
  assert.deepEqual(await client.delete('announcement.php', { id: 12 }), envelope())
  await client.get('announcement.php', { id: 12 })
  assert.deepEqual(calls.map((call) => call.method), ['GET', 'POST', 'PUT', 'DELETE', 'GET'])
  assert.ok(calls.every((call) => call.credentials === 'include'))
  assert.equal(calls[0].url, `${API_BASE_URL}/session.php`)
  for (const call of calls.slice(1, 4)) {
    assert.equal(call.headers.get('X-CSRF-Token'), guestSession.csrf_token)
  }
  for (const call of calls.slice(1, 3)) {
    assert.equal(call.headers.get('Content-Type'), 'application/json')
    assert.deepEqual(JSON.parse(call.body), body)
  }
  assert.equal(new URL(calls[2].url).searchParams.get('id'), '12')
  assert.equal(Object.hasOwn(calls[3], 'body'), false)
  assert.equal(calls[3].headers.has('Content-Type'), false)
  assert.equal(calls[4].headers.has('X-CSRF-Token'), false)
})

test('FormData tạo/sửa dùng POST, giữ File/body và không tự đặt Content-Type/boundary', async () => {
  const { client, calls } = harness([jsonResponse(adminSession), jsonResponse({}, 201), jsonResponse({})])
  const form = new FormData()
  form.set('step', 'create')
  form.set('name', 'Phòng thử')
  form.set('avatar', new Blob(['fixture'], { type: 'image/png' }), 'fixture.png')
  await client.post('classrooms.php', form)
  form.set('step', 'update')
  await client.post('classrooms.php', form, { id: 3 })
  for (const call of calls.slice(1)) {
    assert.equal(call.method, 'POST')
    assert.equal(call.body, form)
    assert.equal(call.body.get('avatar').name, 'fixture.png')
    assert.equal(call.headers.has('Content-Type'), false)
    assert.equal(call.headers.get('X-CSRF-Token'), adminSession.csrf_token)
    assert.equal(call.credentials, 'include')
  }
  assert.equal(new URL(calls[2].url).searchParams.get('id'), '3')
  await assert.rejects(client.put('classrooms.php', form), TypeError)
  assert.equal(calls.length, 3)
})

test('session guest/admin/user đủ field; token đọc lại từ session sau login/logout, không từ login', async () => {
  const { client, calls } = harness([
    jsonResponse(guestSession),
    jsonResponse({ role: 'admin', account: adminSession.account }),
    jsonResponse(adminSession), jsonResponse(),
    jsonResponse({ ...guestSession, csrf_token: 'fixture-after-logout' }),
    jsonResponse({ role: 'user', account: userSession.account }),
    jsonResponse(userSession), jsonResponse({ valid: true }),
  ])
  assert.deepEqual((await client.refreshSession()).data, guestSession)
  await client.post('login.php', { login: 'admin001', password: 'fixture-password' })
  assert.deepEqual((await client.refreshSession()).data, adminSession)
  await client.post('logout.php')
  assert.equal((await client.refreshSession()).data.authenticated, false)
  await client.post('login.php', { login: userSession.account.email, password: 'fixture-password' })
  assert.deepEqual((await client.refreshSession()).data, userSession)
  await client.post('device_types.php', { step: 'validate' })
  assert.deepEqual(calls.filter((call) => call.method === 'POST').map((call) => call.headers.get('X-CSRF-Token')), [
    guestSession.csrf_token, adminSession.csrf_token, 'fixture-after-logout', userSession.csrf_token,
  ])
  assert.ok(calls.filter((call) => call.method === 'GET').every((call) => !call.headers.has('X-CSRF-Token')))
})

test('request ghi dùng token của lần lấy session riêng khi lần refresh khác còn chờ', async () => {
  const pending = Promise.withResolvers()
  const { client, calls } = harness([jsonResponse(guestSession), pending.promise, jsonResponse()])
  const login = client.post('login.php', {})
  const refresh = client.refreshSession()
  await login
  assert.equal(calls[2].headers.get('X-CSRF-Token'), guestSession.csrf_token)
  pending.resolve(jsonResponse(adminSession))
  await refresh
})

test('refresh cũ trả về muộn không ghi đè token của lần refresh mới nhất', async () => {
  const pending = Promise.withResolvers()
  const { client, calls } = harness([pending.promise, jsonResponse(adminSession), jsonResponse()])
  const first = client.refreshSession()
  await client.refreshSession()
  pending.resolve(jsonResponse(guestSession))
  await first
  await client.post('logout.php')
  assert.equal(calls[2].headers.get('X-CSRF-Token'), adminSession.csrf_token)
})

test('403 quyền/phiên/CSRF và lỗi login giữ message/field errors, không tự retry/logout/refresh', async () => {
  const { client, calls } = harness([
    jsonResponse(guestSession),
    ...['login', 'csrf', 'role', 'session'].map((field) => jsonResponse(null, 403, 'Thông báo công khai.', { [field]: 'Lỗi field.' })),
    jsonResponse(userSession), jsonResponse({ valid: true }),
  ])
  await client.refreshSession()
  for (const field of ['login', 'csrf', 'role', 'session']) {
    await assert.rejects(client.post(field === 'login' ? 'login.php' : 'device_types.php', {}), (error) => {
      checkError(error, 403)
      assert.equal(error.code, 403)
      assert.equal(error.message, 'Thông báo công khai.')
      assert.deepEqual(error.errors, { [field]: 'Lỗi field.' })
      return true
    })
  }
  assert.equal(calls.length, 5)
  assert.equal(calls.filter((call) => call.url.endsWith('/session.php')).length, 1)
  await client.refreshSession() // Tầng gọi chủ động làm mới, không gửi lại thao tác cũ.
  await client.post('device_types.php', { step: 'validate' })
  assert.equal(calls[6].headers.get('X-CSRF-Token'), userSession.csrf_token)
  assert.equal(calls.some((call) => call.url.endsWith('/logout.php')), false)
})

for (const status of [400, 403, 404, 405, 409, 410, 413, 415, 422, 429, 500, 502]) {
  test(`HTTP ${status} giữ nguyên envelope lỗi cho UI`, async () => {
    const fields = status === 422 ? { name: 'Hãy nhập tên.', max_hours: 'Phải từ 1–168.' } : {}
    const { client, calls } = harness([jsonResponse(null, status, 'Lỗi công khai từ server.', fields)])
    await assert.rejects(client.get('announcement.php'), (error) => {
      checkError(error, status)
      assert.equal(error.code, status)
      assert.equal(error.message, 'Lỗi công khai từ server.')
      assert.deepEqual(error.errors, fields)
      assert.equal(error.data, null)
      return true
    })
    assert.equal(calls.length, 1)
  })
}

test('field kind thừa trong envelope không đổi loại lỗi HTTP', async () => {
  const body = { ...envelope(null, 403), kind: 'network' }
  const { client } = harness([Response.json(body, { status: 403 })])
  await assert.rejects(client.get('devices.php'), (error) => checkError(error, 403))
})

test('lỗi network cả GET/ghi không giả thành công và không retry request ghi', async () => {
  const { client, calls } = harness([
    new TypeError('Network failed'), jsonResponse(guestSession), new TypeError('Network failed'),
  ])
  await assert.rejects(client.get('announcement.php'), (error) => checkError(error, 0, 'network'))
  await assert.rejects(client.post('device_types.php', {}), (error) => checkError(error, 0, 'network'))
  assert.deepEqual(calls.map((call) => call.method), ['GET', 'GET', 'POST'])
})

test('JSON hỏng, HTML, body rỗng/204 và envelope sai đều là lỗi response, errors luôn object', async () => {
  const invalid = [
    new Response('not-json'), new Response('<html>Bad gateway</html>', { status: 500 }),
    new Response(''), new Response(null, { status: 204 }),
    ...[null, [], {}, { ...envelope(), errors: [] }, { ...envelope(), errors: null },
      { ...envelope(), code: 201 }, { ...envelope(), success: false },
      { ...envelope(), message: null }, { success: true, code: 200, message: 'Thiếu data', errors: {} },
    ].map((value) => new Response(JSON.stringify(value))),
  ]
  const statuses = invalid.map((response) => response.status)
  const { client, calls } = harness(invalid)
  for (const status of statuses) {
    await assert.rejects(client.get('announcement.php'), (error) => checkError(error, status, 'response'))
  }
  assert.equal(calls.length, statuses.length)
})

test('session lỗi/thiếu token chặn request ghi; refresh lỗi xóa token cũ', async () => {
  for (const data of [null, {}, { ...guestSession, csrf_token: '' }]) {
    const { client, calls } = harness([jsonResponse(data)])
    await assert.rejects(client.post('login.php', {}), (error) => checkError(error, 200, 'response'))
    assert.equal(calls.length, 1)
    assert.equal(calls[0].method, 'GET')
  }
  const { client, calls } = harness([
    jsonResponse(adminSession), jsonResponse(null, 500), jsonResponse(guestSession), jsonResponse(),
  ])
  await client.refreshSession()
  await assert.rejects(client.refreshSession(), (error) => checkError(error, 500))
  await client.post('login.php', {})
  assert.equal(calls[3].headers.get('X-CSRF-Token'), guestSession.csrf_token)
})

test('query sai kiểu, số không hữu hạn và PUT thiếu body bị chặn trước khi fetch', async () => {
  const { client, calls } = harness([])
  await assert.rejects(client.delete('users.php', 5), TypeError)
  for (const query of ['id=1', null, [], { id: NaN }, { id: Infinity }, { ids: [1, -Infinity] }]) {
    await assert.rejects(client.get('devices.php', query), TypeError)
  }
  await assert.rejects(client.put('devices.php'), TypeError)
  assert.equal(calls.length, 0)
})

test('token chỉ lưu trong bộ nhớ từng client; không PATCH, không endpoint/query/body sai kiểu', async () => {
  const first = harness([jsonResponse(adminSession)])
  await first.client.refreshSession()
  const { client, calls } = harness([jsonResponse(guestSession), jsonResponse()])
  await client.post('login.php', {})
  assert.equal(calls[1].headers.get('X-CSRF-Token'), guestSession.csrf_token)
  for (const endpoint of ['announcement', '/announcement.php', 'announcement.php?id=1', 'https://example.invalid/login.php']) {
    await assert.rejects(client.get(endpoint), TypeError)
  }
  for (const value of [true, { nested: 1 }, [null]]) {
    await assert.rejects(client.get('announcement.php', { mine: value }), TypeError)
  }
  for (const body of [null, [], 'string']) {
    await assert.rejects(client.post('login.php', body), TypeError)
  }
  assert.equal(client.patch, undefined)
  assert.equal(calls.length, 2)
})
