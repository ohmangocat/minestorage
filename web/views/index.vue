<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import { ElMessageBox } from 'element-plus'
import { useMessage } from '@/hooks/useMessage.ts'
import type {
  StorageBucketRow,
  StorageProviderRow,
  StorageSummary,
  StorageTestConnectionResult,
  StorageTestUploadResult,
  StorageVendor,
} from '../api/minestorage'
import {
  createStorageBucket,
  createStorageProvider,
  deleteStorageBucket,
  deleteStorageProvider,
  getStorageBucketList,
  getStorageProviderDetail,
  getStorageProviderList,
  getStorageProviderOptions,
  getStorageSummary,
  testStorageBucketConnection,
  testStorageBucketUpload,
  updateStorageBucket,
  updateStorageProvider,
} from '../api/minestorage'

defineOptions({ name: 'minestorage:index' })

const message = useMessage()
const activeTab = ref('providers')
const summaryLoading = ref(false)
const providerLoading = ref(false)
const bucketLoading = ref(false)
const providerDialogVisible = ref(false)
const bucketDialogVisible = ref(false)
const providerSubmitting = ref(false)
const bucketSubmitting = ref(false)
const connectionTestingBucketId = ref<number | null>(null)
const uploadTestingBucketId = ref<number | null>(null)
const bucketUploadInputRef = ref<HTMLInputElement>()
const providerFormRef = ref<FormInstance>()
const bucketFormRef = ref<FormInstance>()
const editingProviderId = ref<number | null>(null)
const editingBucketId = ref<number | null>(null)
const summary = ref<StorageSummary | null>(null)
const providerRows = ref<StorageProviderRow[]>([])
const bucketRows = ref<StorageBucketRow[]>([])
const providerOptions = ref<Array<Record<string, any>>>([])

const vendorOptions: Array<{ label: string, value: StorageVendor }> = [
  { label: '阿里云 OSS', value: 'aliyun' },
  { label: '腾讯云 COS', value: 'cos' },
  { label: '七牛云 Kodo', value: 'qiniu' },
]

const vendorGuides: Record<StorageVendor, {
  accessKeyLabel: string
  accessKeyPlaceholder: string
  secretKeyLabel: string
  secretKeyPlaceholder: string
  regionPlaceholder: string
  endpointPlaceholder: string
  appIdPlaceholder: string
  helperText: string
}> = {
  aliyun: {
    accessKeyLabel: 'AccessKey ID',
    accessKeyPlaceholder: '请输入阿里云 AccessKey ID',
    secretKeyLabel: 'AccessKey Secret',
    secretKeyPlaceholder: '请输入阿里云 AccessKey Secret',
    regionPlaceholder: '例如：oss-cn-hangzhou',
    endpointPlaceholder: '例如：oss-cn-hangzhou.aliyuncs.com',
    appIdPlaceholder: '阿里云 OSS 通常留空',
    helperText: '阿里云按 AccessKey ID + AccessKey Secret 配置，区域和节点通常使用 OSS 标准命名。',
  },
  cos: {
    accessKeyLabel: 'SecretId',
    accessKeyPlaceholder: '请输入腾讯云 SecretId',
    secretKeyLabel: 'SecretKey',
    secretKeyPlaceholder: '请输入腾讯云 SecretKey',
    regionPlaceholder: '例如：ap-guangzhou',
    endpointPlaceholder: '例如：cos.ap-guangzhou.myqcloud.com',
    appIdPlaceholder: '可填写 COS APP ID',
    helperText: '腾讯云 COS 一般需要 SecretId、SecretKey，APP ID 可按你的账号情况补充。',
  },
  qiniu: {
    accessKeyLabel: 'AccessKey',
    accessKeyPlaceholder: '请输入七牛云 AccessKey',
    secretKeyLabel: 'SecretKey',
    secretKeyPlaceholder: '请输入七牛云 SecretKey',
    regionPlaceholder: '例如：z0 / cn-east-1',
    endpointPlaceholder: '例如：s3-cn-east-1.qiniucs.com',
    appIdPlaceholder: '七牛云通常留空',
    helperText: '七牛云按 AccessKey + SecretKey 配置，区域和节点建议按对象存储兼容域名填写。',
  },
}

const providerQuery = reactive({
  keyword: '',
  vendor: '',
  status: '',
  page: 1,
  page_size: 10,
})
const bucketQuery = reactive({
  keyword: '',
  provider_id: '',
  vendor: '',
  status: '',
  page: 1,
  page_size: 10,
})
const providerPagination = reactive({ total: 0 })
const bucketPagination = reactive({ total: 0 })

const providerForm = reactive<Required<Omit<StorageProviderRow, 'id' | 'updated_at' | 'access_key_masked' | 'secret_key_masked'>>>({
  provider_name: '',
  provider_code: '',
  vendor: 'aliyun',
  access_key: '',
  secret_key: '',
  region: '',
  endpoint: '',
  app_id: '',
  status: 1,
  is_default: 0,
  sort: 0,
  remark: '',
})

const bucketForm = reactive<Required<Omit<StorageBucketRow, 'id' | 'updated_at' | 'provider_name' | 'provider_code' | 'vendor'>>>({
  provider_id: 0,
  bucket_name: '',
  bucket_alias: '',
  domain: '',
  base_path: '',
  region: '',
  endpoint: '',
  is_https: 1,
  is_private: 0,
  status: 1,
  is_default: 0,
  sort: 0,
  remark: '',
})

const providerRules: FormRules = {
  provider_name: [{ required: true, message: '请输入账号名称', trigger: 'blur' }],
  provider_code: [{ required: true, message: '请输入账号编码', trigger: 'blur' }],
  vendor: [{ required: true, message: '请选择云厂商', trigger: 'change' }],
  access_key: [{ required: true, message: '请输入 AccessKey', trigger: 'blur' }],
  secret_key: [{ required: true, message: '请输入 SecretKey', trigger: 'blur' }],
  status: [{ required: true, message: '请选择状态', trigger: 'change' }],
}

const bucketRules: FormRules = {
  provider_id: [{ required: true, message: '请选择存储账号', trigger: 'change' }],
  bucket_name: [{ required: true, message: '请输入存储桶名称', trigger: 'blur' }],
  bucket_alias: [{ required: true, message: '请输入存储桶别名', trigger: 'blur' }],
  status: [{ required: true, message: '请选择状态', trigger: 'change' }],
}

function getVendorLabel(vendor?: StorageVendor | string) {
  return vendorOptions.find(item => item.value === vendor)?.label ?? vendor ?? '-'
}

function getStatusTagType(status: number) {
  return status === 1 ? 'success' : 'danger'
}

function getBoolText(value: number, trueText: string, falseText: string) {
  return value === 1 ? trueText : falseText
}

const currentProviderVendorGuide = computed(() => vendorGuides[providerForm.vendor] ?? vendorGuides.aliyun)

const vendorSummaryCards = computed(() => {
  return vendorOptions.map((item) => {
    const current = summary.value?.vendor_summaries?.find(summaryItem => summaryItem.vendor === item.value)
    return {
      vendor: item.value,
      label: item.label,
      provider_total: current?.provider_total ?? 0,
      provider_enabled_total: current?.provider_enabled_total ?? 0,
      bucket_total: current?.bucket_total ?? 0,
      bucket_enabled_total: current?.bucket_enabled_total ?? 0,
      default_provider_name: current?.default_provider_name ?? '',
      default_bucket_alias: current?.default_bucket_alias ?? '',
      ready: current?.ready ?? false,
    }
  })
})

function resetProviderForm() {
  editingProviderId.value = null
  Object.assign(providerForm, {
    provider_name: '',
    provider_code: '',
    vendor: 'aliyun',
    access_key: '',
    secret_key: '',
    region: '',
    endpoint: '',
    app_id: '',
    status: 1,
    is_default: 0,
    sort: 0,
    remark: '',
  })
}

function resetBucketForm() {
  editingBucketId.value = null
  Object.assign(bucketForm, {
    provider_id: Number(providerOptions.value[0]?.id ?? 0),
    bucket_name: '',
    bucket_alias: '',
    domain: '',
    base_path: '',
    region: '',
    endpoint: '',
    is_https: 1,
    is_private: 0,
    status: 1,
    is_default: 0,
    sort: 0,
    remark: '',
  })
}

async function fetchSummary() {
  summaryLoading.value = true
  try {
    const { data } = await getStorageSummary()
    summary.value = data as StorageSummary
  }
  finally {
    summaryLoading.value = false
  }
}

async function fetchProviderOptions() {
  const { data } = await getStorageProviderOptions()
  providerOptions.value = (data as Array<Record<string, any>>) ?? []
}

async function fetchProviderList() {
  providerLoading.value = true
  try {
    const { data } = await getStorageProviderList(providerQuery)
    providerRows.value = data.list ?? []
    providerPagination.total = data.total ?? 0
  }
  finally {
    providerLoading.value = false
  }
}

async function fetchBucketList() {
  bucketLoading.value = true
  try {
    const params = {
      ...bucketQuery,
      provider_id: bucketQuery.provider_id || undefined,
      vendor: bucketQuery.vendor || undefined,
    }
    const { data } = await getStorageBucketList(params)
    bucketRows.value = data.list ?? []
    bucketPagination.total = data.total ?? 0
  }
  finally {
    bucketLoading.value = false
  }
}

async function refreshAll() {
  await Promise.all([fetchSummary(), fetchProviderOptions(), fetchProviderList(), fetchBucketList()])
}

function openCreateProvider() {
  resetProviderForm()
  providerDialogVisible.value = true
  nextTick(() => providerFormRef.value?.clearValidate())
}

async function openEditProvider(row: StorageProviderRow) {
  if (!row.id) {
    return
  }

  const { data } = await getStorageProviderDetail(row.id)
  editingProviderId.value = row.id
  Object.assign(providerForm, {
    provider_name: data.provider_name,
    provider_code: data.provider_code,
    vendor: data.vendor,
    access_key: data.access_key,
    secret_key: data.secret_key,
    region: data.region ?? '',
    endpoint: data.endpoint ?? '',
    app_id: data.app_id ?? '',
    status: data.status,
    is_default: data.is_default,
    sort: data.sort,
    remark: data.remark ?? '',
  })
  providerDialogVisible.value = true
  nextTick(() => providerFormRef.value?.clearValidate())
}

function openCreateBucket() {
  resetBucketForm()
  bucketDialogVisible.value = true
  nextTick(() => bucketFormRef.value?.clearValidate())
}

function openEditBucket(row: StorageBucketRow) {
  editingBucketId.value = row.id ?? null
  Object.assign(bucketForm, {
    provider_id: row.provider_id,
    bucket_name: row.bucket_name,
    bucket_alias: row.bucket_alias,
    domain: row.domain ?? '',
    base_path: row.base_path ?? '',
    region: row.region ?? '',
    endpoint: row.endpoint ?? '',
    is_https: row.is_https,
    is_private: row.is_private,
    status: row.status,
    is_default: row.is_default,
    sort: row.sort,
    remark: row.remark ?? '',
  })
  bucketDialogVisible.value = true
  nextTick(() => bucketFormRef.value?.clearValidate())
}

async function submitProvider() {
  await providerFormRef.value?.validate()
  providerSubmitting.value = true
  try {
    const payload = {
      ...providerForm,
      region: providerForm.region || null,
      endpoint: providerForm.endpoint || null,
      app_id: providerForm.app_id || null,
      remark: providerForm.remark || null,
    }
    if (editingProviderId.value) {
      await updateStorageProvider(editingProviderId.value, payload)
      message.success('存储账号已更新')
    }
    else {
      await createStorageProvider(payload)
      message.success('存储账号已创建')
    }
    providerDialogVisible.value = false
    await refreshAll()
  }
  catch (error: any) {
    message.error(error?.message ?? '保存存储账号失败')
  }
  finally {
    providerSubmitting.value = false
  }
}

async function submitBucket() {
  await bucketFormRef.value?.validate()
  bucketSubmitting.value = true
  try {
    const payload = {
      ...bucketForm,
      domain: bucketForm.domain || null,
      base_path: bucketForm.base_path || null,
      region: bucketForm.region || null,
      endpoint: bucketForm.endpoint || null,
      remark: bucketForm.remark || null,
    }
    if (editingBucketId.value) {
      await updateStorageBucket(editingBucketId.value, payload)
      message.success('存储桶已更新')
    }
    else {
      await createStorageBucket(payload)
      message.success('存储桶已创建')
    }
    bucketDialogVisible.value = false
    await refreshAll()
  }
  catch (error: any) {
    message.error(error?.message ?? '保存存储桶失败')
  }
  finally {
    bucketSubmitting.value = false
  }
}

async function handleDeleteProvider(row: StorageProviderRow) {
  if (!row.id) {
    return
  }
  await ElMessageBox.confirm(`确认删除存储账号“${row.provider_name}”吗？`, '删除确认', { type: 'warning' })
  await deleteStorageProvider([row.id])
  message.success('存储账号已删除')
  await refreshAll()
}

async function handleDeleteBucket(row: StorageBucketRow) {
  if (!row.id) {
    return
  }
  await ElMessageBox.confirm(`确认删除存储桶“${row.bucket_alias}”吗？`, '删除确认', { type: 'warning' })
  await deleteStorageBucket([row.id])
  message.success('存储桶已删除')
  await refreshAll()
}

async function handleBucketConnectionTest(row: StorageBucketRow) {
  if (!row.id) {
    return
  }

  connectionTestingBucketId.value = row.id
  try {
    const { data } = await testStorageBucketConnection(row.id)
    const result = data as StorageTestConnectionResult
    await ElMessageBox.alert(
      [
        `存储桶：${result.bucket_alias} (${result.bucket_name})`,
        `账号：${result.provider_code}`,
        `厂商：${getVendorLabel(result.vendor)}`,
        `探针对象：${result.probe_object_key}`,
        result.message,
      ].join('\n'),
      '测试连接成功',
      { confirmButtonText: '知道了' },
    )
  }
  catch (error: any) {
    message.error(error?.message ?? '测试连接失败')
  }
  finally {
    connectionTestingBucketId.value = null
  }
}

function handleBucketUploadTest(row: StorageBucketRow) {
  if (!row.id) {
    return
  }

  uploadTestingBucketId.value = row.id
  if (bucketUploadInputRef.value) {
    bucketUploadInputRef.value.value = ''
    bucketUploadInputRef.value.click()
  }
}

async function handleBucketUploadPicked(event: Event) {
  const target = event.target as HTMLInputElement
  const file = target.files?.[0]
  const bucketId = uploadTestingBucketId.value

  if (!file || !bucketId) {
    return
  }

  try {
    const { data } = await testStorageBucketUpload(bucketId, file)
    const result = data as StorageTestUploadResult
    await ElMessageBox.alert(
      [
        `对象路径：${result.object_key}`,
        `访问地址：${result.url || '未生成公开地址，请检查域名配置或桶访问策略'}`,
        `文件类型：${result.mime_type}`,
        `大小：${result.size_byte} Byte`,
        result.message,
      ].join('\n'),
      '测试上传成功',
      { confirmButtonText: '知道了' },
    )
  }
  catch (error: any) {
    message.error(error?.message ?? '测试上传失败')
  }
  finally {
    uploadTestingBucketId.value = null
    target.value = ''
  }
}

function focusProvidersByVendor(vendor: StorageVendor) {
  activeTab.value = 'providers'
  providerQuery.vendor = vendor
  providerQuery.page = 1
  fetchProviderList()
}

function focusBucketsByVendor(vendor: StorageVendor) {
  activeTab.value = 'buckets'
  bucketQuery.vendor = vendor
  bucketQuery.provider_id = ''
  bucketQuery.page = 1
  fetchBucketList()
}

onMounted(async () => {
  await refreshAll()
})
</script>

<template>
  <div class="mine-card h-full">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-4">
      <div>
        <div class="text-lg font-medium">云存储中心</div>
        <div class="mt-1 text-sm text-[var(--el-text-color-secondary)]">
          插件负责多厂商云存储账号、存储桶和默认策略管理；现有附件模块可继续复用附件表与资源管理页。
        </div>
      </div>
      <div class="flex flex-wrap gap-2">
        <el-button :loading="summaryLoading || providerLoading || bucketLoading" @click="refreshAll">
          刷新数据
        </el-button>
        <el-button v-auth="['minestorage:provider:save']" type="primary" @click="openCreateProvider">
          新增账号
        </el-button>
        <el-button v-auth="['minestorage:bucket:save']" type="success" @click="openCreateBucket">
          新增存储桶
        </el-button>
      </div>
    </div>

    <el-row :gutter="16" class="mb-4">
      <el-col :span="6">
        <div class="rounded bg-[var(--el-fill-color-light)] p-4">
          <div class="text-xs text-[var(--el-text-color-secondary)]">已配置账号</div>
          <div class="mt-2 text-base font-medium">{{ summary?.provider_total ?? 0 }}</div>
          <div class="mt-1 text-xs text-[var(--el-text-color-secondary)]">启用 {{ summary?.provider_enabled_total ?? 0 }} 个</div>
        </div>
      </el-col>
      <el-col :span="6">
        <div class="rounded bg-[var(--el-fill-color-light)] p-4">
          <div class="text-xs text-[var(--el-text-color-secondary)]">已配置存储桶</div>
          <div class="mt-2 text-base font-medium">{{ summary?.bucket_total ?? 0 }}</div>
          <div class="mt-1 text-xs text-[var(--el-text-color-secondary)]">启用 {{ summary?.bucket_enabled_total ?? 0 }} 个</div>
        </div>
      </el-col>
      <el-col :span="6">
        <div class="rounded bg-[var(--el-fill-color-light)] p-4">
          <div class="text-xs text-[var(--el-text-color-secondary)]">默认账号</div>
          <div class="mt-2 text-base font-medium">{{ summary?.default_provider?.provider_name || '未设置' }}</div>
          <div class="mt-1 text-xs text-[var(--el-text-color-secondary)]">
            {{ getVendorLabel(summary?.default_provider?.vendor) }}
          </div>
        </div>
      </el-col>
      <el-col :span="6">
        <div class="rounded bg-[var(--el-fill-color-light)] p-4">
          <div class="text-xs text-[var(--el-text-color-secondary)]">默认存储桶</div>
          <div class="mt-2 text-base font-medium">{{ summary?.default_bucket?.bucket_alias || '未设置' }}</div>
          <div class="mt-1 text-xs text-[var(--el-text-color-secondary)]">
            {{ summary?.default_bucket?.bucket_name || '请先启用一个可用桶' }}
          </div>
        </div>
      </el-col>
    </el-row>

    <el-alert
      title="推荐至少配置 1 个默认账号和 1 个默认存储桶，再把宿主项目的上传监听器切换到对应云存储驱动。"
      type="info"
      :closable="false"
      class="mb-4"
    />
    <el-alert
      v-if="summary && !summary.ready"
      title="当前默认账号或默认存储桶尚未准备完成，现阶段更适合先作为云存储配置中心使用。"
      type="warning"
      :closable="false"
      class="mb-4"
    />
    <el-alert
      title="测试连接会写入并删除探针文件；测试上传会把文件上传到当前桶的测试目录，用于确认真实上传链路是否可用。"
      type="success"
      :closable="false"
      class="mb-4"
    />

    <div class="mb-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
      <div
        v-for="item in vendorSummaryCards"
        :key="item.vendor"
        class="rounded border border-[var(--el-border-color-lighter)] bg-[var(--el-fill-color-blank)] p-4"
      >
        <div class="flex items-start justify-between gap-3">
          <div>
            <div class="text-base font-medium">{{ item.label }}</div>
            <div class="mt-1 text-xs text-[var(--el-text-color-secondary)]">
              按厂商独立维护账号与桶，支持同厂商多套凭据。
            </div>
          </div>
          <el-tag :type="item.ready ? 'success' : 'info'">
            {{ item.ready ? '已就绪' : '待补齐' }}
          </el-tag>
        </div>
        <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
          <div class="rounded bg-[var(--el-fill-color-light)] p-3">
            <div class="text-xs text-[var(--el-text-color-secondary)]">账号</div>
            <div class="mt-1 font-medium">{{ item.provider_total }}</div>
            <div class="mt-1 text-xs text-[var(--el-text-color-secondary)]">启用 {{ item.provider_enabled_total }}</div>
          </div>
          <div class="rounded bg-[var(--el-fill-color-light)] p-3">
            <div class="text-xs text-[var(--el-text-color-secondary)]">存储桶</div>
            <div class="mt-1 font-medium">{{ item.bucket_total }}</div>
            <div class="mt-1 text-xs text-[var(--el-text-color-secondary)]">启用 {{ item.bucket_enabled_total }}</div>
          </div>
        </div>
        <div class="mt-3 text-xs text-[var(--el-text-color-secondary)]">
          默认账号：{{ item.default_provider_name || '未设置' }}
        </div>
        <div class="mt-1 text-xs text-[var(--el-text-color-secondary)]">
          默认存储桶：{{ item.default_bucket_alias || '未设置' }}
        </div>
        <div class="mt-4 flex flex-wrap gap-2">
          <el-button link type="primary" @click="focusProvidersByVendor(item.vendor)">查看该厂商账号</el-button>
          <el-button link type="success" @click="focusBucketsByVendor(item.vendor)">查看该厂商存储桶</el-button>
        </div>
      </div>
    </div>

    <el-tabs v-model="activeTab">
      <el-tab-pane label="存储账号" name="providers">
        <div class="mb-3 text-sm text-[var(--el-text-color-secondary)]">
          每新增一条账号记录，就表示为对应厂商新增了一套独立凭据；同一厂商可以配置多套账号用于不同环境或业务线。
        </div>
        <div class="mb-4 flex flex-wrap gap-2">
          <el-input v-model="providerQuery.keyword" clearable placeholder="账号名称 / 编码 / 备注" style="width: 240px" />
          <el-select v-model="providerQuery.vendor" clearable placeholder="云厂商" style="width: 160px">
            <el-option v-for="item in vendorOptions" :key="item.value" :label="item.label" :value="item.value" />
          </el-select>
          <el-select v-model="providerQuery.status" clearable placeholder="状态" style="width: 140px">
            <el-option label="启用" :value="1" />
            <el-option label="停用" :value="2" />
          </el-select>
          <el-button type="primary" @click="providerQuery.page = 1; fetchProviderList()">查询</el-button>
          <el-button
            @click="providerQuery.keyword = ''; providerQuery.vendor = ''; providerQuery.status = ''; providerQuery.page = 1; fetchProviderList()"
          >
            重置
          </el-button>
        </div>

        <el-table v-loading="providerLoading" :data="providerRows" border>
          <el-table-column prop="provider_name" label="账号名称" min-width="150" />
          <el-table-column prop="provider_code" label="账号编码" min-width="140" />
          <el-table-column label="云厂商" width="140">
            <template #default="scope">
              {{ getVendorLabel(scope.row.vendor) }}
            </template>
          </el-table-column>
          <el-table-column prop="access_key_masked" label="AccessKey" min-width="170" />
          <el-table-column prop="secret_key_masked" label="SecretKey" min-width="170" />
          <el-table-column prop="region" label="默认区域" min-width="120" />
          <el-table-column prop="endpoint" label="默认节点" min-width="180" show-overflow-tooltip />
          <el-table-column label="状态" width="100">
            <template #default="scope">
              <el-tag :type="getStatusTagType(scope.row.status)">
                {{ scope.row.status === 1 ? '启用' : '停用' }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column label="默认账号" width="100">
            <template #default="scope">
              <el-tag :type="scope.row.is_default === 1 ? 'success' : 'info'">
                {{ scope.row.is_default === 1 ? '是' : '否' }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="updated_at" label="最近更新" width="180" />
          <el-table-column label="操作" fixed="right" width="180">
            <template #default="scope">
              <div class="flex items-center gap-2">
                <el-button v-auth="['minestorage:provider:update']" type="primary" link @click="openEditProvider(scope.row)">编辑</el-button>
                <el-button v-auth="['minestorage:provider:delete']" type="danger" link @click="handleDeleteProvider(scope.row)">删除</el-button>
              </div>
            </template>
          </el-table-column>
        </el-table>

        <div class="mt-4 flex justify-end">
          <el-pagination
            v-model:current-page="providerQuery.page"
            v-model:page-size="providerQuery.page_size"
            background
            layout="total, sizes, prev, pager, next, jumper"
            :page-sizes="[10, 20, 50]"
            :total="providerPagination.total"
            @current-change="fetchProviderList"
            @size-change="() => { providerQuery.page = 1; fetchProviderList() }"
          />
        </div>
      </el-tab-pane>

      <el-tab-pane label="存储桶" name="buckets">
        <div class="mb-3 text-sm text-[var(--el-text-color-secondary)]">
          存储桶继续挂在具体厂商账号下管理；可以先按厂商筛，再定位到某个账号查看桶配置。
        </div>
        <div class="mb-4 flex flex-wrap gap-2">
          <el-input v-model="bucketQuery.keyword" clearable placeholder="桶名称 / 别名 / 账号" style="width: 240px" />
          <el-select v-model="bucketQuery.vendor" clearable placeholder="云厂商" style="width: 160px">
            <el-option v-for="item in vendorOptions" :key="item.value" :label="item.label" :value="item.value" />
          </el-select>
          <el-select v-model="bucketQuery.provider_id" clearable placeholder="所属账号" style="width: 220px">
            <el-option
              v-for="item in providerOptions"
              :key="item.id"
              :label="`${item.provider_name} (${getVendorLabel(item.vendor)})`"
              :value="item.id"
            />
          </el-select>
          <el-select v-model="bucketQuery.status" clearable placeholder="状态" style="width: 140px">
            <el-option label="启用" :value="1" />
            <el-option label="停用" :value="2" />
          </el-select>
          <el-button type="primary" @click="bucketQuery.page = 1; fetchBucketList()">查询</el-button>
          <el-button
            @click="bucketQuery.keyword = ''; bucketQuery.provider_id = ''; bucketQuery.vendor = ''; bucketQuery.status = ''; bucketQuery.page = 1; fetchBucketList()"
          >
            重置
          </el-button>
        </div>

        <el-table v-loading="bucketLoading" :data="bucketRows" border>
          <el-table-column prop="bucket_alias" label="存储桶别名" min-width="150" />
          <el-table-column prop="bucket_name" label="存储桶名称" min-width="180" />
          <el-table-column prop="provider_name" label="所属账号" min-width="140" />
          <el-table-column label="云厂商" width="140">
            <template #default="scope">
              {{ getVendorLabel(scope.row.vendor) }}
            </template>
          </el-table-column>
          <el-table-column prop="domain" label="访问域名" min-width="200" show-overflow-tooltip>
            <template #default="scope">
              {{ scope.row.domain || '-' }}
            </template>
          </el-table-column>
          <el-table-column prop="base_path" label="根目录" min-width="120">
            <template #default="scope">
              {{ scope.row.base_path || '/' }}
            </template>
          </el-table-column>
          <el-table-column label="访问策略" min-width="150">
            <template #default="scope">
              {{ getBoolText(scope.row.is_https, 'HTTPS', 'HTTP') }} / {{ getBoolText(scope.row.is_private, '私有', '公有') }}
            </template>
          </el-table-column>
          <el-table-column label="状态" width="100">
            <template #default="scope">
              <el-tag :type="getStatusTagType(scope.row.status)">
                {{ scope.row.status === 1 ? '启用' : '停用' }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column label="默认桶" width="100">
            <template #default="scope">
              <el-tag :type="scope.row.is_default === 1 ? 'success' : 'info'">
                {{ scope.row.is_default === 1 ? '是' : '否' }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="updated_at" label="最近更新" width="180" />
          <el-table-column label="操作" fixed="right" width="300">
            <template #default="scope">
              <div class="flex items-center gap-2">
                <el-button
                  type="success"
                  link
                  :loading="connectionTestingBucketId === scope.row.id"
                  @click="handleBucketConnectionTest(scope.row)"
                >
                  测试连接
                </el-button>
                <el-button
                  type="warning"
                  link
                  :loading="uploadTestingBucketId === scope.row.id"
                  @click="handleBucketUploadTest(scope.row)"
                >
                  测试上传
                </el-button>
                <el-button v-auth="['minestorage:bucket:update']" type="primary" link @click="openEditBucket(scope.row)">编辑</el-button>
                <el-button v-auth="['minestorage:bucket:delete']" type="danger" link @click="handleDeleteBucket(scope.row)">删除</el-button>
              </div>
            </template>
          </el-table-column>
        </el-table>

        <div class="mt-4 flex justify-end">
          <el-pagination
            v-model:current-page="bucketQuery.page"
            v-model:page-size="bucketQuery.page_size"
            background
            layout="total, sizes, prev, pager, next, jumper"
            :page-sizes="[10, 20, 50]"
            :total="bucketPagination.total"
            @current-change="fetchBucketList"
            @size-change="() => { bucketQuery.page = 1; fetchBucketList() }"
          />
        </div>
      </el-tab-pane>
    </el-tabs>

    <el-dialog v-model="providerDialogVisible" :title="editingProviderId ? '编辑存储账号' : '新增存储账号'" width="760px" destroy-on-close>
      <el-form ref="providerFormRef" :model="providerForm" :rules="providerRules" label-width="110px">
        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="账号名称" prop="provider_name">
              <el-input v-model="providerForm.provider_name" placeholder="例如：主站阿里云账号" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="账号编码" prop="provider_code">
              <el-input v-model="providerForm.provider_code" placeholder="例如：main_aliyun" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="云厂商" prop="vendor">
              <el-select v-model="providerForm.vendor" placeholder="请选择云厂商">
                <el-option v-for="item in vendorOptions" :key="item.value" :label="item.label" :value="item.value" />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="APP ID">
              <el-input v-model="providerForm.app_id" :placeholder="currentProviderVendorGuide.appIdPlaceholder" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item :label="currentProviderVendorGuide.accessKeyLabel" prop="access_key">
              <el-input v-model="providerForm.access_key" :placeholder="currentProviderVendorGuide.accessKeyPlaceholder" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item :label="currentProviderVendorGuide.secretKeyLabel" prop="secret_key">
              <el-input v-model="providerForm.secret_key" type="password" show-password :placeholder="currentProviderVendorGuide.secretKeyPlaceholder" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="默认区域">
              <el-input v-model="providerForm.region" :placeholder="currentProviderVendorGuide.regionPlaceholder" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="默认节点">
              <el-input v-model="providerForm.endpoint" :placeholder="currentProviderVendorGuide.endpointPlaceholder" />
            </el-form-item>
          </el-col>
          <el-col :span="24">
            <div class="mb-4 rounded bg-[var(--el-fill-color-light)] px-3 py-2 text-sm text-[var(--el-text-color-secondary)]">
              {{ currentProviderVendorGuide.helperText }}
            </div>
          </el-col>
          <el-col :span="12">
            <el-form-item label="状态" prop="status">
              <el-radio-group v-model="providerForm.status">
                <el-radio :value="1">启用</el-radio>
                <el-radio :value="2">停用</el-radio>
              </el-radio-group>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="默认账号">
              <el-radio-group v-model="providerForm.is_default">
                <el-radio :value="1">是</el-radio>
                <el-radio :value="0">否</el-radio>
              </el-radio-group>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="排序">
              <el-input-number v-model="providerForm.sort" :min="0" :max="9999" />
            </el-form-item>
          </el-col>
          <el-col :span="24">
            <el-form-item label="备注">
              <el-input v-model="providerForm.remark" type="textarea" :rows="3" placeholder="可填写该账号对应业务线、环境或迁移说明" />
            </el-form-item>
          </el-col>
        </el-row>
      </el-form>
      <template #footer>
        <el-button @click="providerDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="providerSubmitting" @click="submitProvider">保存</el-button>
      </template>
    </el-dialog>

    <el-dialog v-model="bucketDialogVisible" :title="editingBucketId ? '编辑存储桶' : '新增存储桶'" width="760px" destroy-on-close>
      <el-form ref="bucketFormRef" :model="bucketForm" :rules="bucketRules" label-width="110px">
        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="所属账号" prop="provider_id">
              <el-select v-model="bucketForm.provider_id" placeholder="请选择存储账号">
                <el-option
                  v-for="item in providerOptions"
                  :key="item.id"
                  :label="`${item.provider_name} (${getVendorLabel(item.vendor)})`"
                  :value="item.id"
                />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="存储桶名称" prop="bucket_name">
              <el-input v-model="bucketForm.bucket_name" placeholder="例如：project-assets" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="存储桶别名" prop="bucket_alias">
              <el-input v-model="bucketForm.bucket_alias" placeholder="例如：主站素材桶" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="访问域名">
              <el-input v-model="bucketForm.domain" placeholder="例如：https://cdn.example.com" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="上传根目录">
              <el-input v-model="bucketForm.base_path" placeholder="例如：images/prod" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="区域">
              <el-input v-model="bucketForm.region" placeholder="未填则优先使用账号默认区域" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="节点">
              <el-input v-model="bucketForm.endpoint" placeholder="未填则优先使用账号默认节点" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="访问协议">
              <el-radio-group v-model="bucketForm.is_https">
                <el-radio :value="1">HTTPS</el-radio>
                <el-radio :value="0">HTTP</el-radio>
              </el-radio-group>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="读写权限">
              <el-radio-group v-model="bucketForm.is_private">
                <el-radio :value="0">公有读</el-radio>
                <el-radio :value="1">私有读写</el-radio>
              </el-radio-group>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="状态" prop="status">
              <el-radio-group v-model="bucketForm.status">
                <el-radio :value="1">启用</el-radio>
                <el-radio :value="2">停用</el-radio>
              </el-radio-group>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="默认存储桶">
              <el-radio-group v-model="bucketForm.is_default">
                <el-radio :value="1">是</el-radio>
                <el-radio :value="0">否</el-radio>
              </el-radio-group>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="排序">
              <el-input-number v-model="bucketForm.sort" :min="0" :max="9999" />
            </el-form-item>
          </el-col>
          <el-col :span="24">
            <el-form-item label="备注">
              <el-input v-model="bucketForm.remark" type="textarea" :rows="3" placeholder="可填写业务用途、权限策略或迁移说明" />
            </el-form-item>
          </el-col>
        </el-row>
      </el-form>
      <template #footer>
        <el-button @click="bucketDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="bucketSubmitting" @click="submitBucket">保存</el-button>
      </template>
    </el-dialog>
    <input
      ref="bucketUploadInputRef"
      type="file"
      class="hidden"
      @change="handleBucketUploadPicked"
    >
  </div>
</template>
