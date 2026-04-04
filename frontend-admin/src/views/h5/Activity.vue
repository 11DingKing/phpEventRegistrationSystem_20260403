<template>
  <div class="h5-activity" v-loading="loading">
    <!-- 加载失败 -->
    <div v-if="error" class="error-page">
      <el-icon :size="60" color="#909399"><WarningFilled /></el-icon>
      <h2>{{ error }}</h2>
      <p>请检查活动链接是否正确</p>
    </div>

    <!-- 活动内容 -->
    <template v-else-if="activity">
      <!-- 预览模式提示 -->
      <div v-if="isPreview" class="preview-banner">
        <el-icon><Warning /></el-icon>
        <span>预览模式 - 此活动尚未发布</span>
      </div>
      <!-- 轮播图 -->
      <div v-if="activity.banners?.length" class="banner-section">
        <el-carousel height="200px" :autoplay="true" :interval="4000">
          <el-carousel-item v-for="banner in activity.banners" :key="banner.id">
            <img
              :src="banner.image_url"
              :alt="activity.title"
              class="banner-img"
            />
          </el-carousel-item>
        </el-carousel>
      </div>

      <!-- 封面图（无轮播时显示） -->
      <div v-else-if="activity.cover_image" class="cover-section">
        <img
          :src="activity.cover_image"
          :alt="activity.title"
          class="cover-img"
        />
      </div>

      <!-- 活动信息 -->
      <div class="activity-info">
        <h1 class="activity-title">{{ activity.title }}</h1>
        <p v-if="activity.description" class="activity-desc">
          {{ activity.description }}
        </p>

        <div class="activity-meta">
          <div v-if="activity.start_time" class="meta-item">
            <el-icon><Calendar /></el-icon>
            <span>{{ formatDate(activity.start_time) }}</span>
            <span v-if="activity.end_time">
              - {{ formatDate(activity.end_time) }}</span
            >
          </div>
          <div class="meta-item">
            <el-icon><View /></el-icon>
            <span>{{ activity.view_count || 0 }} 次浏览</span>
          </div>
        </div>

        <!-- 报名统计信息 -->
        <div v-if="registrationStats" class="registration-stats">
          <div class="stat-item">
            <div class="stat-value">
              {{ registrationStats.registration_count }}
            </div>
            <div class="stat-label">已报名</div>
          </div>
          <div class="stat-item">
            <div class="stat-value">
              {{ registrationStats.cancelled_count }}
            </div>
            <div class="stat-label">已取消</div>
          </div>
          <div class="stat-item">
            <div class="stat-value">
              <template v-if="registrationStats.has_unlimited">不限</template>
              <template v-else>{{ registrationStats.remaining }}</template>
            </div>
            <div class="stat-label">剩余名额</div>
          </div>
        </div>
      </div>

      <!-- 活动详情 -->
      <div class="activity-content" v-html="activity.content"></div>

      <!-- 套餐选择（多套餐时显示，单套餐时隐藏直接使用） -->
      <div
        v-if="activity.packages?.length && activity.packages.length > 1"
        class="packages-section"
      >
        <h3 class="section-title">选择套餐</h3>
        <div class="package-list">
          <div
            v-for="pkg in activity.packages"
            :key="pkg.id"
            class="package-card"
            :class="{
              selected: selectedPackage?.id === pkg.id,
              'sold-out': pkg.stock >= 0 && pkg.stock - pkg.sold_count <= 0,
            }"
            @click="selectPackage(pkg)"
          >
            <div class="package-name">{{ pkg.name }}</div>
            <div class="package-price">
              <template v-if="pkg.payment_type === 'free'">免费</template>
              <template v-else-if="pkg.payment_type === 'custom'">
                ¥{{ pkg.min_amount }} - ¥{{ pkg.max_amount }}
              </template>
              <template v-else>¥{{ pkg.fixed_amount }}</template>
            </div>
            <div v-if="pkg.description" class="package-desc">
              {{ pkg.description }}
            </div>
            <div v-if="pkg.stock >= 0" class="package-stock">
              <span v-if="pkg.stock - pkg.sold_count <= 0" class="sold-out-tag"
                >已售罄</span
              >
              <span v-else>剩余 {{ pkg.stock - pkg.sold_count }} 个</span>
            </div>
          </div>
        </div>
      </div>

      <!-- 报名弹窗 -->
      <el-dialog
        v-model="showRegisterDialog"
        :title="
          activity.packages?.length > 1
            ? `填写报名信息 - ${selectedPackage?.name || ''}`
            : '填写报名信息'
        "
        width="90%"
        :close-on-click-modal="false"
        class="register-dialog"
        @close="resetForm"
      >
        <el-form
          ref="registerFormRef"
          :model="formData"
          :rules="formRules"
          label-position="top"
        >
          <p v-if="currentFields.length === 0" class="no-fields-tip">
            当前套餐无需填写额外信息，可直接提交报名。
          </p>
          <template v-for="f in currentFields" :key="f.field_name">
            <el-form-item
              :label="f.field_label"
              :prop="f.field_name"
              :required="!!f.is_required"
            >
              <el-input
                v-if="
                  f.field_type === 'text' ||
                  f.field_type === 'email' ||
                  f.field_type === 'phone'
                "
                v-model="formData[f.field_name]"
                :placeholder="f.placeholder || `请输入${f.field_label}`"
                :type="
                  f.field_type === 'email'
                    ? 'email'
                    : f.field_type === 'phone'
                      ? 'tel'
                      : 'text'
                "
              />
              <el-input
                v-else-if="f.field_type === 'textarea'"
                v-model="formData[f.field_name]"
                type="textarea"
                :rows="3"
                :placeholder="f.placeholder || `请输入${f.field_label}`"
              />
              <el-input-number
                v-else-if="f.field_type === 'number'"
                v-model="formData[f.field_name]"
                :placeholder="f.placeholder"
                style="width: 100%"
              />
              <el-select
                v-else-if="f.field_type === 'select'"
                v-model="formData[f.field_name]"
                :placeholder="`请选择${f.field_label}`"
                style="width: 100%"
              >
                <el-option
                  v-for="opt in f.field_options || []"
                  :key="opt"
                  :label="opt"
                  :value="opt"
                />
              </el-select>
              <el-radio-group
                v-else-if="f.field_type === 'radio'"
                v-model="formData[f.field_name]"
              >
                <el-radio
                  v-for="opt in f.field_options || []"
                  :key="opt"
                  :label="opt"
                >
                  {{ opt }}
                </el-radio>
              </el-radio-group>
              <el-checkbox-group
                v-else-if="f.field_type === 'checkbox'"
                v-model="formData[f.field_name]"
              >
                <el-checkbox
                  v-for="opt in f.field_options || []"
                  :key="opt"
                  :label="opt"
                  :value="opt"
                >
                  {{ opt }}
                </el-checkbox>
              </el-checkbox-group>
              <el-date-picker
                v-else-if="f.field_type === 'date'"
                v-model="formData[f.field_name]"
                type="date"
                value-format="YYYY-MM-DD"
                :placeholder="`请选择${f.field_label}`"
                style="width: 100%"
              />
              <div
                v-else-if="f.field_type === 'file'"
                class="file-upload-field"
              >
                <el-upload
                  :action="'/api/public/upload'"
                  :limit="1"
                  :on-success="
                    (res: any) => {
                      if (res.code === 200)
                        formData[f.field_name] = res.data.url;
                    }
                  "
                  :on-remove="
                    () => {
                      formData[f.field_name] = '';
                    }
                  "
                  :accept="
                    f.validation_rules?.allowedTypes
                      ? f.validation_rules.allowedTypes
                          .split(',')
                          .map((t: string) => '.' + t.trim())
                          .join(',')
                      : undefined
                  "
                >
                  <el-button type="primary" size="small">点击上传</el-button>
                  <template #tip>
                    <div class="el-upload__tip">
                      {{
                        f.validation_rules?.allowedTypes
                          ? `支持格式: ${f.validation_rules.allowedTypes}`
                          : "支持常见文件格式"
                      }}
                    </div>
                  </template>
                </el-upload>
              </div>
              <div
                v-else-if="f.field_type === 'location'"
                class="location-field"
              >
                <el-row :gutter="8">
                  <el-col :span="12">
                    <el-input
                      v-model="formData[f.field_name + '_province']"
                      :placeholder="`省份`"
                      @change="syncLocation(f.field_name)"
                    />
                  </el-col>
                  <el-col :span="12">
                    <el-input
                      v-model="formData[f.field_name + '_city']"
                      :placeholder="`城市`"
                      @change="syncLocation(f.field_name)"
                    />
                  </el-col>
                </el-row>
                <el-input
                  v-model="formData[f.field_name + '_detail']"
                  :placeholder="`详细地址`"
                  style="margin-top: 8px"
                  @change="syncLocation(f.field_name)"
                />
              </div>
              <el-input
                v-else
                v-model="formData[f.field_name]"
                :placeholder="f.placeholder || `请输入${f.field_label}`"
              />
            </el-form-item>
          </template>
          <el-form-item
            v-if="selectedPackage?.payment_type === 'custom'"
            label="支付金额"
            required
          >
            <el-input-number
              v-model="customAmount"
              :min="customAmountMin"
              :max="customAmountMax"
              :precision="2"
              placeholder="请输入金额"
              style="width: 100%"
            />
            <div class="amount-tip">
              ¥{{ customAmountMin }} - ¥{{ customAmountMax }}
            </div>
          </el-form-item>
        </el-form>
        <template #footer>
          <el-button @click="showRegisterDialog = false">取消</el-button>
          <el-button
            type="primary"
            :loading="submitting"
            @click="submitRegister"
          >
            提交报名
          </el-button>
        </template>
      </el-dialog>

      <!-- 底部按钮 -->
      <div class="bottom-bar">
        <el-button
          type="primary"
          size="large"
          class="register-btn"
          :disabled="!selectedPackage || !canRegister"
          @click="handleRegister"
        >
          {{ registerButtonText }}
        </el-button>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from "vue";
import { useRoute, useRouter } from "vue-router";
import { ElMessage } from "element-plus";
import type { FormInstance } from "element-plus";
import axios from "axios";
import dayjs from "dayjs";

interface FormField {
  field_name: string;
  field_label: string;
  field_type: string;
  field_options?: string[] | string;
  validation_rules?: Record<string, any>;
  is_required?: number;
  placeholder?: string;
}

interface Activity {
  id: number;
  title: string;
  description: string;
  content: string;
  cover_image: string;
  status: number;
  start_time: string;
  end_time: string;
  view_count: number;
  banners: Array<{ id: number; image_url: string }>;
  packages: Array<{
    id: number;
    name: string;
    description: string;
    payment_type: string;
    fixed_amount: number;
    min_amount: number;
    max_amount: number;
    stock: number;
    sold_count: number;
    fields?: FormField[];
  }>;
}

interface RegistrationStats {
  registration_count: number;
  paid_count: number;
  pending_count: number;
  cancelled_count: number;
  remaining: number;
  total_stock: number;
  total_sold: number;
  has_unlimited: boolean;
}

const route = useRoute();
const router = useRouter();
const slug = route.params.slug as string;
const isPreview = route.query.preview === "1";

const loading = ref(true);
const error = ref("");
const activity = ref<Activity | null>(null);
const selectedPackage = ref<Activity["packages"][0] | null>(null);
const registrationStats = ref<RegistrationStats | null>(null);

const showRegisterDialog = ref(false);
const formData = ref<Record<string, any>>({});
const customAmount = ref<number>(0);
const submitting = ref(false);
const registerFormRef = ref<FormInstance>();

const formRules = computed(() => {
  const rules: Record<string, any[]> = {};
  for (const f of currentFields.value) {
    const fieldRules: any[] = [];
    if (f.is_required) {
      const isSelection = [
        "select",
        "radio",
        "checkbox",
        "date",
        "file",
      ].includes(f.field_type);
      fieldRules.push({
        required: true,
        message: `${f.field_label}不能为空`,
        trigger: isSelection ? "change" : "blur",
        type: f.field_type === "checkbox" ? "array" : undefined,
      });
    }
    if (f.field_type === "email") {
      fieldRules.push({
        type: "email",
        message: `${f.field_label}格式不正确`,
        trigger: "blur",
      });
    }
    if (f.field_type === "phone") {
      fieldRules.push({
        pattern: /^1[3-9]\d{9}$/,
        message: `${f.field_label}格式不正确`,
        trigger: "blur",
      });
    }
    if (f.validation_rules?.minLength) {
      fieldRules.push({
        min: f.validation_rules.minLength,
        message: `${f.field_label}长度不能少于${f.validation_rules.minLength}个字符`,
        trigger: "blur",
      });
    }
    if (f.validation_rules?.maxLength) {
      fieldRules.push({
        max: f.validation_rules.maxLength,
        message: `${f.field_label}长度不能超过${f.validation_rules.maxLength}个字符`,
        trigger: "blur",
      });
    }
    if (f.validation_rules?.pattern) {
      try {
        const pat = f.validation_rules.pattern.replace(/^\/|\/$/g, "");
        fieldRules.push({
          pattern: new RegExp(pat),
          message: `${f.field_label}格式不正确`,
          trigger: "blur",
        });
      } catch (_) {}
    }
    if (fieldRules.length) {
      rules[f.field_name] = fieldRules;
    }
  }
  return rules;
});

const currentFields = computed<FormField[]>(() => {
  const pkg = selectedPackage.value;
  if (!pkg || !("fields" in pkg)) return [];
  const raw = (pkg as any).fields || [];
  return raw.map((f: any) => {
    let opts: string[] = [];
    if (Array.isArray(f.field_options)) {
      opts = f.field_options;
    } else if (typeof f.field_options === "string") {
      try {
        const parsed = JSON.parse(f.field_options);
        opts = Array.isArray(parsed) ? parsed : [];
      } catch (_) {}
    }
    return {
      ...f,
      field_options: opts,
      validation_rules:
        f.validation_rules && typeof f.validation_rules === "object"
          ? f.validation_rules
          : {},
    };
  });
});

// 自定义金额区间（保证 min <= max，避免 InputNumber 报错）
const customAmountMin = computed(() => {
  const pkg = selectedPackage.value;
  if (!pkg || pkg.payment_type !== "custom") return 0;
  const min = Number(pkg.min_amount) || 0;
  const max = Number(pkg.max_amount) || 99999;
  return Math.min(min, max);
});
const customAmountMax = computed(() => {
  const pkg = selectedPackage.value;
  if (!pkg || pkg.payment_type !== "custom") return 99999;
  const min = Number(pkg.min_amount) || 0;
  const max = Number(pkg.max_amount) || 99999;
  return Math.max(min, max);
});

// 是否已过报名截止（仅按结束时间判断，开始前也允许报名）
const isActivityEnded = computed(() => {
  const act = activity.value;
  if (!act || !act.end_time) return false;
  return dayjs().isAfter(dayjs(act.end_time));
});

// 是否可报名：预览/已发布 + 未结束 + 已选套餐（status 可能为数字或字符串）
const canRegister = computed(() => {
  const act = activity.value;
  if (!act || !selectedPackage.value) return false;
  const isPublished = Number(act.status) === 1;
  const statusOk = isPreview || isPublished;
  return statusOk && !isActivityEnded.value;
});

// 按钮文案
const registerButtonText = computed(() => {
  const act = activity.value;
  if (!act) return "立即报名";
  if (act.end_time && dayjs().isAfter(dayjs(act.end_time))) return "活动已结束";
  if (!isPreview && Number(act.status) !== 1) return "活动未开始";
  return "立即报名";
});

onMounted(async () => {
  await fetchActivity();
  initWechatShare();
});

/** 微信内分享：加载 JS-SDK 并设置自定义分享 */
function initWechatShare() {
  const act = activity.value;
  if (!act || isPreview || !/MicroMessenger/i.test(navigator.userAgent)) return;
  const share = act.share || {};
  if (!share.title && !share.desc) return;
  const script = document.createElement("script");
  script.src = "https://res.wx.qq.com/open/js/jweixin-1.6.0.js";
  script.async = true;
  script.onload = async () => {
    try {
      const url = location.href.split("#")[0];
      const res = await axios.post("/api/public/wechat/config", { url });
      if (res.data.code !== 200 || !res.data.data) return;
      const cfg = res.data.data;
      (window as any).wx?.config({
        debug: false,
        appId: cfg.appId,
        timestamp: cfg.timestamp,
        nonceStr: cfg.nonceStr,
        signature: cfg.signature,
        jsApiList: ["updateAppMessageShareData", "updateTimelineShareData"],
      });
      (window as any).wx?.ready(() => {
        const title = share.title || act.title;
        const desc = share.desc || act.description || "";
        const imgUrl = share.imgUrl || act.cover_image || "";
        const link = location.href;
        (window as any).wx?.updateAppMessageShareData?.({
          title,
          desc,
          link,
          imgUrl: imgUrl ? new URL(imgUrl, location.origin).href : "",
        });
        (window as any).wx?.updateTimelineShareData?.({
          title,
          link,
          imgUrl: imgUrl ? new URL(imgUrl, location.origin).href : "",
        });
      });
    } catch (_) {}
  };
  document.head.appendChild(script);
}

async function fetchActivity() {
  loading.value = true;
  error.value = "";

  try {
    // 如果是预览模式，添加 preview 参数
    const url = isPreview
      ? `/api/public/activity/${slug}?preview=1`
      : `/api/public/activity/${slug}`;
    const res = await axios.get(url);
    if (res.data.code === 200) {
      activity.value = res.data.data;
      // 自动选择第一个可用套餐
      if (activity.value?.packages?.length) {
        const available = activity.value.packages.find(
          (p) => p.stock < 0 || p.stock - p.sold_count > 0,
        );
        if (available) {
          selectedPackage.value = available;
        }
      }

      // 获取报名统计数据
      if (activity.value && !isPreview) {
        try {
          const statsRes = await axios.get(
            `/api/registrations/activity/${activity.value.id}/stats`,
          );
          if (statsRes.data.code === 200) {
            registrationStats.value = statsRes.data.data;
          }
        } catch (statsErr) {
          console.error("获取统计数据失败:", statsErr);
        }
      }
    } else {
      error.value = res.data.message || "获取活动信息失败";
    }
  } catch (e: any) {
    if (e.response?.status === 404) {
      error.value = "活动不存在";
    } else {
      error.value = "获取活动信息失败";
    }
  } finally {
    loading.value = false;
  }
}

function formatDate(date: string) {
  return dayjs(date).format("YYYY-MM-DD HH:mm");
}

function selectPackage(pkg: Activity["packages"][0]) {
  if (pkg.stock >= 0 && pkg.stock - pkg.sold_count <= 0) {
    ElMessage.warning("该套餐已售罄");
    return;
  }
  selectedPackage.value = pkg;
}

function syncLocation(fieldName: string) {
  const province = formData.value[fieldName + "_province"] || "";
  const city = formData.value[fieldName + "_city"] || "";
  const detail = formData.value[fieldName + "_detail"] || "";
  formData.value[fieldName] = [province, city, detail]
    .filter(Boolean)
    .join(" ");
}

function handleRegister() {
  if (!selectedPackage.value) {
    ElMessage.warning("请先选择套餐");
    return;
  }
  if (isPreview) {
    ElMessage.warning("预览模式下无法提交报名，请发布活动后再试");
    return;
  }
  customAmount.value =
    selectedPackage.value.payment_type === "custom" ? customAmountMin.value : 0;
  formData.value = buildInitialFormData();
  showRegisterDialog.value = true;
}

function resetForm() {
  formData.value = {};
  customAmount.value = 0;
  registerFormRef.value?.resetFields();
}

function buildInitialFormData() {
  const initial: Record<string, any> = {};
  for (const f of currentFields.value) {
    if (f.field_type === "checkbox") {
      initial[f.field_name] = [];
    } else if (f.field_type === "location") {
      initial[f.field_name] = "";
      initial[f.field_name + "_province"] = "";
      initial[f.field_name + "_city"] = "";
      initial[f.field_name + "_detail"] = "";
    } else if (
      f.default_value !== undefined &&
      f.default_value !== null &&
      f.default_value !== ""
    ) {
      initial[f.field_name] = f.default_value;
    }
  }
  return initial;
}

async function submitRegister() {
  const act = activity.value;
  const pkg = selectedPackage.value;
  if (!act || !pkg) return;

  // Element Plus 表单校验（中文消息）
  if (registerFormRef.value) {
    try {
      await registerFormRef.value.validate();
    } catch (_) {
      return;
    }
  }

  const data: Record<string, any> = { ...formData.value };
  for (const f of currentFields.value) {
    if (f.field_type === "location") {
      delete data[f.field_name + "_province"];
      delete data[f.field_name + "_city"];
      delete data[f.field_name + "_detail"];
    }
  }
  if (pkg.payment_type === "custom") {
    const amt = Number(customAmount.value);
    if (
      amt < (pkg.min_amount || 0) ||
      ((pkg.max_amount || 0) > 0 && amt > (pkg.max_amount || 0))
    ) {
      ElMessage.warning(
        `金额需在 ¥${pkg.min_amount} - ¥${pkg.max_amount} 之间`,
      );
      return;
    }
  }

  submitting.value = true;
  try {
    const payload: any = {
      activity_id: act.id,
      package_id: pkg.id,
      form_data: data,
    };
    if (pkg.payment_type === "custom") {
      payload.amount = Number(customAmount.value);
    }
    const res = await axios.post("/api/public/register", payload);
    if (res.data.code !== 200) {
      const d = res.data;
      let errMsg = "报名失败";
      if (d?.errors && typeof d.errors === "object") {
        const list = Object.values(d.errors).flat();
        errMsg = list.filter(Boolean).join("；") || d?.message || errMsg;
      } else if (d?.message) {
        errMsg = d.message;
      }
      ElMessage.error(errMsg);
      return;
    }
    const { order_no, amount, need_pay } = res.data.data;
    ElMessage.success(res.data.message || "报名成功");
    showRegisterDialog.value = false;
    resetForm();
    router.push(`/h5/order/${order_no}`);
  } catch (e: any) {
    const data = e.response?.data;
    let msg = "报名失败";
    if (data?.errors && typeof data.errors === "object") {
      const errList = Object.values(data.errors).flat();
      msg = errList.filter(Boolean).join("；") || data?.message || msg;
    } else if (data?.message) {
      msg = data.message;
    }
    ElMessage.error(msg);
  } finally {
    submitting.value = false;
  }
}
</script>

<style scoped lang="scss">
.h5-activity {
  min-height: 100vh;
  background: #f5f5f5;
  padding-bottom: 80px;
}

.preview-banner {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  background: #e6a23c;
  color: #fff;
  padding: 8px 16px;
  font-size: 13px;
  font-weight: 500;
}

.error-page {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  min-height: 60vh;
  padding: 40px 20px;
  text-align: center;

  h2 {
    margin-top: 20px;
    font-size: 18px;
    color: #303133;
  }

  p {
    margin-top: 10px;
    color: #909399;
  }
}

.banner-section {
  .banner-img {
    width: 100%;
    height: 200px;
    object-fit: cover;
  }
}

.cover-section {
  .cover-img {
    width: 100%;
    height: 200px;
    object-fit: cover;
  }
}

.activity-info {
  background: #fff;
  padding: 16px;
  margin-bottom: 10px;

  .activity-title {
    font-size: 20px;
    font-weight: 600;
    color: #303133;
    margin-bottom: 8px;
    line-height: 1.4;
  }

  .activity-desc {
    font-size: 14px;
    color: #606266;
    margin-bottom: 12px;
    line-height: 1.6;
  }

  .activity-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;

    .meta-item {
      display: flex;
      align-items: center;
      gap: 4px;
      font-size: 13px;
      color: #909399;
    }
  }

  .registration-stats {
    display: flex;
    justify-content: space-around;
    margin-top: 16px;
    padding-top: 16px;
    border-top: 1px solid #ebeef5;

    .stat-item {
      text-align: center;

      .stat-value {
        font-size: 24px;
        font-weight: 600;
        color: #409eff;
      }

      .stat-label {
        font-size: 12px;
        color: #909399;
        margin-top: 4px;
      }
    }
  }
}

.activity-content {
  background: #fff;
  padding: 16px;
  margin-bottom: 10px;

  :deep(img) {
    max-width: 100%;
    height: auto;
  }

  :deep(p) {
    margin: 0 0 10px;
    line-height: 1.8;
  }
}

.packages-section {
  background: #fff;
  padding: 16px;

  .section-title {
    font-size: 16px;
    font-weight: 600;
    color: #303133;
    margin-bottom: 12px;
  }

  .package-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
  }

  .package-card {
    border: 2px solid #e4e7ed;
    border-radius: 8px;
    padding: 12px;
    cursor: pointer;
    transition: all 0.2s;

    &:hover {
      border-color: #409eff;
    }

    &.selected {
      border-color: #409eff;
      background: #ecf5ff;
    }

    &.sold-out {
      opacity: 0.6;
      cursor: not-allowed;

      &:hover {
        border-color: #e4e7ed;
      }
    }

    .package-name {
      font-size: 15px;
      font-weight: 500;
      color: #303133;
    }

    .package-price {
      font-size: 18px;
      font-weight: 600;
      color: #f56c6c;
      margin-top: 4px;
    }

    .package-desc {
      font-size: 13px;
      color: #909399;
      margin-top: 6px;
    }

    .package-stock {
      font-size: 12px;
      color: #909399;
      margin-top: 6px;

      .sold-out-tag {
        color: #f56c6c;
        font-weight: 500;
      }
    }
  }
}

.no-fields-tip {
  color: #909399;
  font-size: 14px;
  margin-bottom: 16px;
  padding: 12px;
  background: #f5f7fa;
  border-radius: 8px;
}

.amount-tip {
  font-size: 12px;
  color: #909399;
  margin-top: 4px;
}

:deep(.register-dialog) {
  max-width: 400px;
  margin: 0 auto;
}

.bottom-bar {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  background: #fff;
  padding: 12px 16px;
  box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.1);

  .register-btn {
    width: 100%;
    height: 44px;
    font-size: 16px;
    font-weight: 500;
    border-radius: 22px;
  }
}
</style>
