export const API_BASE_URL = import.meta.env?.VITE_API_BASE_URL
  || 'http://127.0.0.1:8000/app/controller'

const isObject = (value) => Object.prototype.toString.call(value) === '[object Object]'

export class ApiError extends Error {
  constructor(message, { status = 0, code = status, data = null, errors = {}, kind = 'http' } = {}) {
    super(message)
    this.name = 'ApiError'
    this.success = false
    this.status = status
    this.code = code
    this.data = data
    this.errors = isObject(errors) ? errors : {}
    this.kind = kind
  }
}

export function createApiClient({ baseUrl = API_BASE_URL, fetchImpl = globalThis.fetch } = {}) {
  let csrfToken = null
  let refreshSeq = 0

  async function request(method, endpoint, body, query = {}) {
    if (!/^[a-z][a-z0-9_]*\.php$/.test(endpoint)) {
      throw new TypeError('Endpoint phải là tên tệp .php; truyền query riêng.')
    }
    if (!isObject(query)) throw new TypeError('Query phải là object.')
    const url = new URL(`${baseUrl.replace(/\/+$/, '')}/${endpoint}`)
    for (const [key, value] of Object.entries(query)) {
      if (value === undefined || value === null) continue
      const name = Array.isArray(value) && !key.endsWith('[]') ? `${key}[]` : key
      for (const item of Array.isArray(value) ? value : [value]) {
        if (typeof item !== 'string' && !Number.isFinite(item)) {
          throw new TypeError('Query chỉ nhận chuỗi, số hữu hạn hoặc mảng các giá trị này; flag dùng 0/1.')
        }
        url.searchParams.append(name, String(item))
      }
    }

    const headers = new Headers({ Accept: 'application/json' })
    const options = { method, credentials: 'include', headers }
    if (body instanceof FormData) {
      if (method !== 'POST') throw new TypeError('FormData chỉ dùng POST theo hợp đồng.')
      options.body = body // Browser tự đặt Content-Type và multipart boundary.
    } else if (method === 'PUT' || body !== undefined) {
      if (!isObject(body)) throw new TypeError('Body JSON phải là object.')
      headers.set('Content-Type', 'application/json')
      options.body = JSON.stringify(body)
    }
    if (method !== 'GET') {
      const token = csrfToken ?? (await refreshSession()).data.csrf_token
      headers.set('X-CSRF-Token', token)
    }

    let response
    try {
      response = await fetchImpl(url.toString(), options)
    } catch {
      throw new ApiError('Không thể kết nối tới API.', { kind: 'network' })
    }

    let envelope
    try {
      envelope = await response.json()
    } catch {
      throw new ApiError('API trả JSON không hợp lệ hoặc response rỗng.', {
        status: response.status, kind: 'response',
      })
    }
    if (response.status === 204 || !isObject(envelope)
      || typeof envelope.success !== 'boolean' || envelope.code !== response.status
      || typeof envelope.message !== 'string' || !Object.hasOwn(envelope, 'data')
      || !isObject(envelope.errors) || envelope.success !== response.ok) {
      throw new ApiError('Response API không đúng hợp đồng.', {
        status: response.status, kind: 'response',
      })
    }
    if (!response.ok || !envelope.success) {
      throw new ApiError(envelope.message, {
        status: response.status, code: envelope.code, data: envelope.data,
        errors: envelope.errors, kind: 'http',
      })
    }
    return envelope
  }

  async function refreshSession() {
    const seq = ++refreshSeq
    csrfToken = null // Không giữ token cũ nếu lần làm mới thất bại.
    const envelope = await request('GET', 'session.php')
    if (!isObject(envelope.data) || typeof envelope.data.csrf_token !== 'string'
      || !envelope.data.csrf_token.trim()) {
      throw new ApiError('Session API thiếu CSRF token hợp lệ.', {
        status: envelope.code, kind: 'response',
      })
    }
    if (seq === refreshSeq) csrfToken = envelope.data.csrf_token
    return envelope
  }

  async function download(endpoint, query = {}) {
    if (!/^[a-z][a-z0-9_]*\.php$/.test(endpoint)) {
      throw new TypeError('Endpoint phải là tên tệp .php; truyền query riêng.')
    }
    if (!isObject(query)) throw new TypeError('Query phải là object.')
    const url = new URL(`${baseUrl.replace(/\/+$/, '')}/${endpoint}`)
    for (const [key, value] of Object.entries(query)) {
      if (value === undefined || value === null || value === '') continue
      if (typeof value !== 'string' && (typeof value !== 'number' || !Number.isFinite(value))) {
        throw new TypeError('Query chỉ nhận chuỗi, số hữu hạn hoặc flag dùng 0/1.')
      }
      url.searchParams.append(key, String(value))
    }

    let response
    try {
      response = await fetchImpl(url.toString(), {
        method: 'GET',
        credentials: 'include',
        headers: new Headers({ Accept: 'text/csv' }),
      })
    } catch {
      throw new ApiError('Không thể kết nối tới API.', { kind: 'network' })
    }

    const contentType = response.headers.get('content-type') || ''
    if (!response.ok) {
      let envelope
      try {
        envelope = await response.json()
      } catch {
        throw new ApiError('Không thể tải tệp CSV.', {
          status: response.status, kind: 'response',
        })
      }
      throw new ApiError(typeof envelope?.message === 'string'
        ? envelope.message
        : 'Không thể tải tệp CSV.', {
        status: response.status,
        code: typeof envelope?.code === 'number' ? envelope.code : response.status,
        data: envelope?.data ?? null,
        errors: isObject(envelope?.errors) ? envelope.errors : {},
        kind: 'http',
      })
    }
    if (!/^text\/csv(?:;|$)/i.test(contentType.trim())) {
      throw new ApiError('Máy chủ không trả tệp CSV hợp lệ.', {
        status: response.status, kind: 'response',
      })
    }

    const disposition = response.headers.get('content-disposition') || ''
    const match = /^attachment;\s*filename="(borrow_history_\d{8}_\d{6}\.csv)"$/i.exec(disposition.trim())
    if (!match) {
      throw new ApiError('Máy chủ thiếu tên tệp CSV hợp lệ.', {
        status: response.status, kind: 'response',
      })
    }
    let blob
    try {
      blob = await response.blob()
    } catch {
      throw new ApiError('Kết nối bị gián đoạn khi tải CSV.', { kind: 'network' })
    }
    return { blob, filename: match[1] }
  }

  return {
    get: (endpoint, query) => request('GET', endpoint, undefined, query),
    post: (endpoint, body = {}, query) => request('POST', endpoint, body, query),
    put: (endpoint, body, query) => request('PUT', endpoint, body, query),
    delete: (endpoint, query) => request('DELETE', endpoint, undefined, query),
    download,
    refreshSession,
  }
}

// Không gọi mạng lúc import; GET độc lập với session.php.
export default createApiClient()
