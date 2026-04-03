# 项目设计文档 - 单页活动报名登记管理系统

## 1. 系统架构

```mermaid
flowchart TD
    subgraph Frontend["前端 (Vue 3 + Element Plus)"]
        A[管理后台 SPA]
        B[活动单页 H5]
    end
    
    subgraph Backend["后端 (PHP 7.4+ MVC)"]
        C[API Router]
        D[Controllers]
        E[Services]
        F[Models]
        G[Middleware]
    end
    
    subgraph Storage["存储层"]
        H[(SQLite DB)]
        I[文件存储]
    end
    
    subgraph External["外部服务"]
        J[微信支付]
        K[微信JS-SDK]
    end
    
    A --> C
    B --> C
    C --> G --> D --> E --> F --> H
    E --> I
    E --> J
    B --> K
```

## 2. 数据模型

```mermaid
erDiagram
    admins {
        int id PK
        string username UK
        string password
        string email
        string role
        int status
        datetime last_login_at
        datetime created_at
        datetime updated_at
    }
    
    login_logs {
        int id PK
        int admin_id FK
        string ip_address
        string user_agent
        string device_info
        int login_status
        datetime created_at
    }
    
    activities {
        int id PK
        string title
        string slug UK
        text description
        text content
        string cover_image
        string share_title
        string share_desc
        string share_image
        int status
        datetime start_time
        datetime end_time
        int view_count
        datetime created_at
        datetime updated_at
    }
    
    activity_banners {
        int id PK
        int activity_id FK
        string image_url
        string link_url
        int sort_order
        int status
    }
    
    packages {
        int id PK
        int activity_id FK
        string name
        text description
        string payment_type
        decimal fixed_amount
        decimal min_amount
        decimal max_amount
        int stock
        int sold_count
        int sort_order
        int status
        datetime created_at
    }
    
    form_fields {
        int id PK
        int package_id FK
        string field_name
        string field_label
        string field_type
        text field_options
        text validation_rules
        int is_required
        int sort_order
    }
    
    registrations {
        int id PK
        int activity_id FK
        int package_id FK
        string order_no UK
        text form_data
        decimal amount
        string payment_status
        string wechat_transaction_id
        datetime paid_at
        string ip_address
        datetime created_at
        datetime updated_at
    }
    
    wechat_config {
        int id PK
        string app_id
        string app_secret
        string mch_id
        string api_key
        string api_v3_key
        text cert_pem
        text key_pem
        string notify_url
        int status
        datetime updated_at
    }
    
    admins ||--o{ login_logs : "has"
    activities ||--o{ activity_banners : "has"
    activities ||--o{ packages : "has"
    packages ||--o{ form_fields : "has"
    activities ||--o{ registrations : "has"
    packages ||--o{ registrations : "has"
```

## 3. 接口清单

### 认证模块 (AuthController)
- `POST /api/auth/login` - 管理员登录
- `POST /api/auth/logout` - 退出登录
- `GET /api/auth/profile` - 获取当前用户信息
- `PUT /api/auth/password` - 修改密码
- `POST /api/auth/reset-password` - 重置密码请求
- `POST /api/auth/reset-password/confirm` - 确认重置密码

### 管理员模块 (AdminController)
- `GET /api/admins` - 管理员列表
- `POST /api/admins` - 创建管理员
- `GET /api/admins/{id}` - 管理员详情
- `PUT /api/admins/{id}` - 更新管理员
- `DELETE /api/admins/{id}` - 删除管理员
- `GET /api/admins/{id}/logs` - 登录日志

### 活动模块 (ActivityController)
- `GET /api/activities` - 活动列表（支持筛选：状态、时间）
- `POST /api/activities` - 创建活动
- `GET /api/activities/{id}` - 活动详情
- `PUT /api/activities/{id}` - 更新活动
- `DELETE /api/activities/{id}` - 删除活动
- `POST /api/activities/{id}/publish` - 发布活动
- `POST /api/activities/{id}/offline` - 下架活动
- `POST /api/activities/{id}/copy` - 复制活动
- `GET /api/activities/{id}/stats` - 活动统计

### 轮播图模块 (BannerController)
- `GET /api/activities/{id}/banners` - 轮播图列表
- `POST /api/activities/{id}/banners` - 添加轮播图
- `PUT /api/banners/{id}` - 更新轮播图
- `DELETE /api/banners/{id}` - 删除轮播图
- `PUT /api/activities/{id}/banners/sort` - 排序轮播图

### 套餐模块 (PackageController)
- `GET /api/activities/{id}/packages` - 套餐列表
- `POST /api/activities/{id}/packages` - 创建套餐
- `GET /api/packages/{id}` - 套餐详情
- `PUT /api/packages/{id}` - 更新套餐
- `DELETE /api/packages/{id}` - 删除套餐

### 表单字段模块 (FormFieldController)
- `GET /api/packages/{id}/fields` - 字段列表
- `POST /api/packages/{id}/fields` - 批量保存字段
- `PUT /api/packages/{id}/fields/sort` - 排序字段

### 报名模块 (RegistrationController)
- `GET /api/registrations` - 报名列表（支持筛选）
- `GET /api/registrations/{id}` - 报名详情
- `PUT /api/registrations/{id}/status` - 更新状态
- `POST /api/registrations/export` - 导出数据
- `GET /api/registrations/stats` - 统计数据

### 微信支付配置 (WechatConfigController)
- `GET /api/wechat/config` - 获取配置
- `PUT /api/wechat/config` - 更新配置
- `POST /api/wechat/config/test` - 测试配置
- `POST /api/wechat/config/cert` - 上传证书

### 前台接口 (PublicController)
- `GET /api/public/activity/{slug}` - 活动页面数据
- `POST /api/public/register` - 提交报名
- `GET /api/public/order/{order_no}` - 订单状态
- `POST /api/public/pay/{order_no}` - 发起支付
- `GET /api/public/wechat/config` - 微信JS-SDK配置

### 微信支付回调 (WechatPayController)
- `POST /api/wechat/notify` - 支付结果通知

### 文件上传 (UploadController)
- `POST /api/upload/image` - 上传图片
- `POST /api/upload/file` - 上传文件

## 4. 页面清单

### 管理后台页面
| 路由 | 页面 | 功能描述 |
|------|------|---------|
| /login | 登录页 | 管理员登录 |
| /dashboard | 仪表盘 | 数据概览、快捷入口 |
| /activities | 活动列表 | 活动管理、筛选、搜索 |
| /activities/create | 创建活动 | 多步骤活动创建向导 |
| /activities/:id/edit | 编辑活动 | 活动信息编辑 |
| /activities/:id/packages | 套餐管理 | 套餐配置、表单设计 |
| /activities/:id/preview | 活动预览 | H5页面预览 |
| /registrations | 报名管理 | 报名列表、筛选、导出 |
| /registrations/:id | 报名详情 | 报名信息、订单详情 |
| /settings/wechat | 微信配置 | 微信支付参数配置 |
| /settings/admins | 管理员 | 管理员账号管理 |
| /settings/profile | 个人设置 | 密码修改、个人信息 |

### 活动单页（H5）
| 路由 | 页面 | 功能描述 |
|------|------|---------|
| /h5/:slug | 活动主页 | 轮播图、活动详情、套餐选择 |
| /h5/:slug/register | 报名表单 | 动态表单、支付 |
| /h5/:slug/success | 报名成功 | 成功提示、订单信息 |

## 5. 示例数据规划

### 核心实体示例数据
| 实体 | 条数 | 说明 |
|------|------|------|
| 管理员 (admins) | 3 | 超级管理员、普通管理员、运营人员 |
| 活动 (activities) | 5 | 不同状态的活动示例 |
| 轮播图 (activity_banners) | 10 | 每活动2张轮播 |
| 套餐 (packages) | 8 | 含三种支付类型 |
| 表单字段 (form_fields) | 20 | 各种字段类型 |
| 报名记录 (registrations) | 15 | 不同状态订单 |
| 登录日志 (login_logs) | 10 | 登录记录 |

### 仪表盘统计示例
- 时间维度：覆盖近7天数据
- 报名趋势：每天2-5条报名
- 收入统计：含已支付、待支付、已退款

## 6. 前端设计规范（遵循 frontend-master 标准）

### 6.1 设计方向
- **美学风格**：现代简约 + 毛玻璃层叠（Glassmorphism）
- **设计关键词**：专业、高效、清晰、精致、科技感
- **情绪参考**：专业后台管理系统，注重数据可视化与操作效率

### 6.2 色彩体系
```css
:root {
  /* 主色 - 科技蓝 */
  --color-primary: #3B82F6;
  --color-primary-light: #60A5FA;
  --color-primary-dark: #2563EB;
  
  /* 辅色 - 深空紫 */
  --color-secondary: #8B5CF6;
  --color-secondary-light: #A78BFA;
  --color-secondary-dark: #7C3AED;
  
  /* 强调色 - 活力橙 */
  --color-accent: #F97316;
  --color-accent-light: #FB923C;
  --color-accent-dark: #EA580C;
  
  /* 中性色阶梯 */
  --color-gray-50: #F8FAFC;
  --color-gray-100: #F1F5F9;
  --color-gray-200: #E2E8F0;
  --color-gray-300: #CBD5E1;
  --color-gray-400: #94A3B8;
  --color-gray-500: #64748B;
  --color-gray-600: #475569;
  --color-gray-700: #334155;
  --color-gray-800: #1E293B;
  --color-gray-900: #0F172A;
  --color-gray-950: #020617;
  
  /* 语义色 */
  --color-success: #10B981;
  --color-warning: #F59E0B;
  --color-error: #EF4444;
  --color-info: #06B6D4;
  
  /* 60-30-10 法则 */
  /* 60% 底色: gray-50/gray-100 */
  /* 30% 辅色: white + gray-200 */
  /* 10% 强调色: primary */
}
```

### 6.3 字体体系
```css
:root {
  /* 标题字体 - 思源黑体 */
  --font-heading: 'Noto Sans SC', 'PingFang SC', sans-serif;
  
  /* 正文字体 */
  --font-body: 'Noto Sans SC', 'PingFang SC', -apple-system, sans-serif;
  
  /* 代码字体 */
  --font-mono: 'JetBrains Mono', 'Fira Code', monospace;
  
  /* 字号阶梯 */
  --text-xs: 12px;
  --text-sm: 14px;
  --text-base: 16px;
  --text-lg: 18px;
  --text-xl: 20px;
  --text-2xl: 24px;
  --text-3xl: 30px;
  --text-4xl: 36px;
  
  /* 行高 */
  --leading-tight: 1.25;
  --leading-normal: 1.5;
  --leading-relaxed: 1.75;
  
  /* 字重 */
  --font-normal: 400;
  --font-medium: 500;
  --font-semibold: 600;
  --font-bold: 700;
}
```

### 6.4 间距与布局
```css
:root {
  /* 4px 基准间距阶梯 */
  --spacing-1: 4px;
  --spacing-2: 8px;
  --spacing-3: 12px;
  --spacing-4: 16px;
  --spacing-5: 20px;
  --spacing-6: 24px;
  --spacing-8: 32px;
  --spacing-10: 40px;
  --spacing-12: 48px;
  --spacing-16: 64px;
  
  /* 布局 */
  --sidebar-width: 240px;
  --sidebar-collapsed-width: 64px;
  --header-height: 64px;
  --content-max-width: 1400px;
  
  /* 响应式断点 */
  --breakpoint-sm: 640px;
  --breakpoint-md: 768px;
  --breakpoint-lg: 1024px;
  --breakpoint-xl: 1280px;
  --breakpoint-2xl: 1536px;
}
```

### 6.5 组件规范
```css
:root {
  /* 圆角 */
  --radius-sm: 4px;
  --radius-md: 8px;
  --radius-lg: 12px;
  --radius-xl: 16px;
  --radius-2xl: 24px;
  --radius-full: 9999px;
  
  /* 阴影层级 */
  --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
  --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1);
  --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -4px rgba(0, 0, 0, 0.1);
  --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
  
  /* 毛玻璃效果 */
  --glass-bg: rgba(255, 255, 255, 0.8);
  --glass-blur: blur(12px);
  --glass-border: 1px solid rgba(255, 255, 255, 0.3);
  
  /* 卡片样式 */
  --card-bg: #FFFFFF;
  --card-border: 1px solid var(--color-gray-200);
  --card-shadow: var(--shadow-sm);
  --card-radius: var(--radius-lg);
  --card-hover-shadow: var(--shadow-md);
}
```

### 6.6 动效规范
```css
:root {
  /* 过渡时长 */
  --duration-fast: 150ms;
  --duration-normal: 250ms;
  --duration-slow: 400ms;
  
  /* 缓动函数 */
  --ease-in-out: cubic-bezier(0.4, 0, 0.2, 1);
  --ease-out: cubic-bezier(0, 0, 0.2, 1);
  --ease-in: cubic-bezier(0.4, 0, 1, 1);
  --ease-bounce: cubic-bezier(0.68, -0.55, 0.265, 1.55);
}
```

**三层动效体系：**
- **页面级**：路由切换 fade + slide（300ms）、首屏卡片交错入场（stagger 80ms）
- **区块级**：卡片 hover 上浮 + 阴影加深、列表项交错入场
- **元素级**：按钮 hover scale(1.02) + 颜色过渡、输入框 focus 边框高亮

### 6.7 平台适配说明
- **目标平台**：Web（桌面端管理后台）+ H5（移动端活动页）
- **管理后台**：最小宽度 1024px，支持 1280px/1440px/1920px
- **活动H5页**：移动优先，375px 基准，rem 适配
- **微信环境**：H5页面需适配微信内置浏览器，集成 JS-SDK

### 6.8 图片与媒体资源清单
| 页面/模块 | 图片类型 | 数量 | 关键词 |
|-----------|---------|------|--------|
| 登录页背景 | 抽象几何 | 1 | 科技、蓝紫渐变、几何线条 |
| 仪表盘空状态 | 插画 | 3 | 数据、图表、空状态 |
| 活动默认封面 | 通用 | 5 | 活动、会议、报名、聚会 |
| 轮播图示例 | 横幅 | 6 | 活动宣传、Banner、推广 |
| 用户头像占位 | 头像 | 5 | 商务、头像、人物 |

---

## 核心业务流程图

### 活动发布流程
```mermaid
flowchart TD
    A[创建活动] --> B[编辑基本信息]
    B --> C[上传轮播图]
    C --> D[编辑富文本内容]
    D --> E[配置套餐]
    E --> F[设计报名表单]
    F --> G[预览活动]
    G --> H{确认发布?}
    H -->|是| I[发布活动]
    H -->|否| B
    I --> J[生成活动链接]
    J --> K[活动上线]
    K --> L{需要下架?}
    L -->|是| M[下架活动]
    L -->|否| K
```

### 用户报名流程
```mermaid
flowchart TD
    A[访问活动页] --> B[浏览活动详情]
    B --> C[选择套餐]
    C --> D[填写报名表单]
    D --> E{表单验证}
    E -->|失败| D
    E -->|成功| F{支付类型}
    F -->|免费| G[直接报名成功]
    F -->|固定金额/自定义| H[创建订单]
    H --> I[调起微信支付]
    I --> J{支付结果}
    J -->|成功| K[更新订单状态]
    J -->|失败| L[显示失败原因]
    J -->|取消| M[订单待支付]
    K --> N[报名成功页]
    L --> I
    M --> O[可重新支付]
    O --> I
```

### 订单状态流转
```mermaid
stateDiagram-v2
    [*] --> 待支付: 创建订单
    待支付 --> 已支付: 支付成功
    待支付 --> 已取消: 超时/手动取消
    待支付 --> 已关闭: 活动下架
    已支付 --> 已退款: 申请退款
    已支付 --> [*]: 正常完成
    已取消 --> [*]
    已关闭 --> [*]
    已退款 --> [*]
```
