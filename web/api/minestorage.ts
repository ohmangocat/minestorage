const http = useHttp()

export type StorageVendor = 'aliyun' | 'cos' | 'qiniu'

export interface StorageProviderRow {
  id?: number
  provider_name: string
  provider_code: string
  vendor: StorageVendor
  access_key?: string
  secret_key?: string
  access_key_masked?: string
  secret_key_masked?: string
  region?: string | null
  endpoint?: string | null
  app_id?: string | null
  status: number
  is_default: number
  sort: number
  remark?: string | null
  updated_at?: string
}

export interface StorageBucketRow {
  id?: number
  provider_id: number
  provider_name?: string
  provider_code?: string
  vendor?: StorageVendor
  bucket_name: string
  bucket_alias: string
  domain?: string | null
  base_path?: string | null
  region?: string | null
  endpoint?: string | null
  is_https: number
  is_private: number
  status: number
  is_default: number
  sort: number
  remark?: string | null
  updated_at?: string
}

export interface StorageSummary {
  provider_total: number
  provider_enabled_total: number
  bucket_total: number
  bucket_enabled_total: number
  default_provider: Record<string, any> | null
  default_bucket: Record<string, any> | null
  enabled_vendors: StorageVendor[]
  vendor_summaries: Array<{
    vendor: StorageVendor
    provider_total: number
    provider_enabled_total: number
    bucket_total: number
    bucket_enabled_total: number
    default_provider_name?: string | null
    default_bucket_alias?: string | null
    ready: boolean
  }>
  ready: boolean
}

export interface StorageTestConnectionResult {
  bucket_id: number
  bucket_name: string
  bucket_alias: string
  provider_code: string
  vendor: StorageVendor
  adapter: string
  probe_object_key: string
  message: string
}

export interface StorageTestUploadResult {
  bucket_id: number
  bucket_name: string
  bucket_alias: string
  provider_code: string
  vendor: StorageVendor
  adapter: string
  storage_mode: string
  object_name: string
  storage_path: string
  object_key: string
  url: string
  mime_type: string
  suffix: string
  size_byte: number
  message: string
}

export function getStorageSummary() {
  return http.get('/admin/minestorage/dashboard/summary')
}

export function getStorageProviderList(params: Record<string, any>) {
  return http.get('/admin/minestorage/provider/list', { params })
}

export function getStorageProviderOptions() {
  return http.get('/admin/minestorage/provider/enabled-options')
}

export function getStorageProviderDetail(id: number) {
  return http.get(`/admin/minestorage/provider/${id}`)
}

export function createStorageProvider(data: Partial<StorageProviderRow>) {
  return http.post('/admin/minestorage/provider', data)
}

export function updateStorageProvider(id: number, data: Partial<StorageProviderRow>) {
  return http.put(`/admin/minestorage/provider/${id}`, data)
}

export function deleteStorageProvider(ids: number[]) {
  return http.delete('/admin/minestorage/provider', { data: { ids } })
}

export function getStorageBucketList(params: Record<string, any>) {
  return http.get('/admin/minestorage/bucket/list', { params })
}

export function getStorageBucketOptions() {
  return http.get('/admin/minestorage/bucket/enabled-options')
}

export function createStorageBucket(data: Partial<StorageBucketRow>) {
  return http.post('/admin/minestorage/bucket', data)
}

export function updateStorageBucket(id: number, data: Partial<StorageBucketRow>) {
  return http.put(`/admin/minestorage/bucket/${id}`, data)
}

export function deleteStorageBucket(ids: number[]) {
  return http.delete('/admin/minestorage/bucket', { data: { ids } })
}

export function testStorageBucketConnection(id: number) {
  return http.post(`/admin/minestorage/bucket/${id}/test-connection`)
}

export function testStorageBucketUpload(id: number, file: File) {
  const formData = new FormData()
  formData.append('file', file)
  return http.post(`/admin/minestorage/bucket/${id}/test-upload`, formData)
}
