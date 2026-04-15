# 接案模板庫規格（技術棧無關）

這份文件是你「接案可組裝模板庫」的唯一指導文件（Agent-Ready）。內容只保留：固定決策、規格、交付物、驗收；移除討論式問答。

<aside>
❗

**本規格書為「技術棧無關」設計。** 所有 REST Contract、狀態機、事件流、權限矩陣、UI 骨架、模組規格均為通用標準，可套用於任何技術棧。實作層細節（如框架、套件、工具選擇）均標註為 `🛠️ 實作註解`，可依實際技術棧替換。

</aside>

---

## 0. 目標（一句話）

任何案子丟進來（不溝通也能做），AI 先判斷 → 選 UI template / backend starter / modules →（必要時）做 adapter → 你用固定驗收點交付。

---

## 1. v0 最終定案

### 1.1 技術棧（可替換）

以下為 v0 預設實作，但本規格書的所有模組規格、REST Contract、狀態機、事件流等均為技術棧無關，可被任何組合實現。

**v0 預設實作：**

- Backend：Laravel 13（PHP 8.3+，2026 baseline；舊版 11/12 不再支援）
- Frontend：Inertia 3 + React 19
- Styling：Tailwind 4（CSS-first config，透過 @tailwindcss/vite plugin）
- Build：Vite 8 + laravel-vite-plugin 3
- DB：MySQL（預設）
- Queue/Cache：Redis（僅 ops 版預設）
- Deploy：Docker Compose（預設）

**常見替代組合（本規格同樣適用）：**

- Next.js + tRPC / REST + PostgreSQL
- Nuxt 3 + Nitro + PostgreSQL
- Django + DRF + React / Vue
- Rails + Hotwire / React + PostgreSQL
- Spring Boot + React / Vue + PostgreSQL
- Go (Fiber/Echo) + React / Vue + PostgreSQL
- Remix / SvelteKit + 任意後端

替換技術棧時，只需調整各模組中標註 `🛠️` 的實作細節；其餘規格全部不變。

### 1.2 模板判斷門檻（用頁面比例，不用問客戶）

- Admin Ratio 門檻：60%
    - 後台頁占比 ≥ 60% → `Admin CRUD`
    - 後台頁占比 < 60% 且前台頁多 → `Marketing`
    - 出現「會員登入/註冊/個人資料/訂單查詢」→ 加上 `Member Portal`（可混合）
    - 出現「表單配置、通知重送、處理狀態」→ 加上 `Automation`（可混合）
    - 出現「商品、購物車、付款、訂單」→ 加上 `E-commerce`（可混合）
    - 出現「預約、時段選擇、服務日曆、班表」→ 加上 `Booking`（可混合）

### 1.3 固定可選清單（你必須先把這些做出來）

UI templates（5 套，必備）：

- marketing-landing
- marketing-corporate
- admin-sidebar-classic（預設後台）
- admin-minimal-topnav
- member-portal（會員中心前台）

Backend starters（2 套，必備）：

- laravel-starter-core（預設）
- laravel-starter-core+ops（有通知/排程/重送就用）

Modules（完整涵蓋清單，無須分階，全由 Agent 視需求產出）：

- module-auth（含前台會員登入/註冊）
- module-crud-pages
- module-file-upload
- module-export-csv
- module-form
- module-notification-email
- module-seo-basic
- module-tracking-slots
- module-rbac-basic
- module-message-log
- module-notification-line
- module-workflow-basic
- module-form-builder
- module-i18n
- module-content（文章/最新消息/部落格）
- module-commerce（商品/購物車/結帳/金物流）
- module-booking（預約排程/服務日曆）
- module-invoice（電子發票，串接綠界/藍新）
- module-import-csv（批次匯入 CSV/Excel）
- module-dashboard（後台儀表板/統計卡片）
- module-settings（系統設定：網站名稱/Logo/聯絡資訊/社群連結）
- module-audit-log（操作紀錄：誰改了什麼）
- module-notification-inapp（站內通知/鈴鐺）
- module-faq（常見問題/手風琴 UI）

---

## 2. Agent 指令（接案判斷 → 組裝輸出）

把案子資料丟給 agent（需求文字/截圖/Figma/API 文件/repo 都可），然後貼下面指令。

請依序輸出 Step 0～6；缺資料標「未知」不要停。

<aside>
🛑

**人工確認點規則**：Agent 在 Step 1 輸出後、Step 4 輸出後、Step 6 輸出後，必須暫停並標示 `⏸️ 等待確認`。你確認後 Agent 才繼續。若你修改了 Step 1 的判斷，Agent 必須從 Step 2 開始重新推導，不得沿用舊結論。

</aside>

### Step 0｜輸入摘要

- 你收到的資料類型（需求/設計/技術/對接）各 3 行摘要。

### Step 1｜選模板（頁面比例）⏸️ 等待確認

輸出 5 行：

1) 頁面統計：前台 X / 後台 Y / 會員 Z / 總計 N

2) Admin Ratio：Y/N = ?%

3) 初判：Admin CRUD / Marketing / Member Portal / Automation / E-commerce / Booking / 混合

4) 依據：3 點（引用頁面或功能證據）

5) 不確定點：最多 2 點（需要人拍板）

### Step 2｜主流程（只選 1 條先跑通）

- 6～10 步（每步一句）+ 角色（訪客/會員/管理員）
- resources 清單
- 狀態（若有）

### Step 3｜藍圖（頁面→資料→API）

- Page List（前台/後台/會員分組）
- Data Model List（每個物件 5～10 個欄位）
- API Map（list/get/create/update/delete + 特殊動作）

### Step 4｜模組勾選 ⏸️ 等待確認

- 本案必要 modules（跑通主流程）
- 本案延伸 modules（提升體驗/營運效率）

### Step 5｜後端策略

輸出其一：

- 自建：選 starter（core 或 core+ops）+ DB schema 草稿 + API 端點草稿 + 權限草稿
- 對接：列 Adapter 任務清單（Auth/分頁+total/錯誤/欄位 mapping/狀態 mapping/檔案）
- 混合：指出哪些自建、哪些對接

### Step 6｜施工順序（10～15 條）⏸️ 等待確認

- 以主流程最短路徑
- 每條附驗收點（做完能看到什麼）

### 常見誤判案例庫（Few-Shot）

Agent 在判斷時必須參考以下案例避免常見錯誤：

**誤判 1：把「有後台」直接判為 Admin CRUD**

- ❌ 錯誤：客戶要「品牌官網 + 後台改文案」→ 判 Admin CRUD
- ✅ 正確：前台頁 8 個、後台頁 3 個 → Admin Ratio 27% → Marketing Site + module-content + module-settings

**誤判 2：看到「會員」就選 Member Portal**

- ❌ 錯誤：客戶說「希望有會員功能」→ 直接選 Member Portal 交付包
- ✅ 正確：會員只用於結帳登入 → E-commerce Site 已含 module-auth，不需獨立 Member Portal

**誤判 3：commerce + booking 同時出現時選錯交付包**

- ❌ 錯誤：美容院要「賣產品 + 預約服務」→ 只選 E-commerce
- ✅ 正確：混合型，以 Booking 為主流程 + 加掛 module-commerce，兩者共用 module-auth

**誤判 4：把「通知」誤判為需要 Automation**

- ❌ 錯誤：客戶說「訂單成立要寄 email」→ 判為 Automation 交付包
- ✅ 正確：這是 module-notification-email 的基本功能，E-commerce 交付包已涵蓋

**誤判 5：忽略台灣在地需求**

- ❌ 錯誤：電商案沒有勾 module-invoice
- ✅ 正確：台灣電商依法需開電子發票，必須加 module-invoice

---

## 3. 交付包（Delivery Packages）＝可直接套用的組合

### 3.1 Marketing Site（官網/活動頁）

- UI：marketing-landing 或 marketing-corporate
- starter：laravel-starter-core
- 核心 modules：module-form + module-notification-email + module-seo-basic + module-tracking-slots
- 延伸 modules：module-file-upload, module-export-csv, module-content, module-settings, module-faq

### 3.2 Admin CRUD（小型後台/內部工具）

- UI：admin-sidebar-classic 或 admin-minimal-topnav
- starter：laravel-starter-core
- 核心 modules：module-auth + module-crud-pages + module-file-upload + module-export-csv
- 延伸 modules：module-rbac-basic, module-dashboard, module-import-csv, module-audit-log, module-notification-inapp

### 3.3 Automation（表單配置 + 通知 + LINE）

- UI：通常用 admin-sidebar-classic
- starter：laravel-starter-core+ops
- 核心 modules：module-form-builder + module-notification-email + module-notification-line + module-message-log + module-workflow-basic
- 延伸 modules：module-notification-inapp, module-audit-log, module-dashboard

### 3.4 Member Portal（會員前台 + 後台管理）

- UI：member-portal + admin-sidebar-classic
- starter：laravel-starter-core
- 核心 modules：module-auth（含前台）+ module-crud-pages + module-file-upload
- 延伸 modules：module-rbac-basic, module-notification-email, module-export-csv, module-notification-inapp, module-settings

### 3.5 E-commerce Site（品牌電商）

- UI：marketing-landing + member-portal + admin-sidebar-classic
- starter：laravel-starter-core
- 核心 modules：module-commerce + module-auth + module-crud-pages + module-file-upload + module-seo-basic
- 延伸 modules：module-invoice, module-settings, module-notification-inapp, module-audit-log

### 3.6 Booking Site（預約服務網站）

- UI：marketing-landing + member-portal + admin-sidebar-classic
- starter：laravel-starter-core+ops
- 核心 modules：module-booking + module-auth + module-crud-pages + module-notification-email + module-notification-line
- 延伸 modules：module-notification-inapp, module-audit-log, module-dashboard

---

## 4. REST Contract（你的 modules 永遠只吃這個）

任何自建後端或 adapter，都必須輸出同樣格式，避免每案重寫前端。

### 4.1 List（必備）

- Request：`GET /api/:resourceKey?page=&per_page=&sort=&q=&filter[field]=value`
- Response：`{ items: [], page: number, per_page: number, total: number }`

### 4.2 Error（必備）

- Validation：HTTP 422 + `{ errors: { field: [messages] } }`
- General：HTTP 4xx/5xx + `{ code: string, message: string, request_id: string }`

### 4.3 Auth（必備）

- `POST /auth/login`
- `POST /auth/logout`
- `GET /auth/me`

### 4.4 File（必備）

- `POST /files` → `{ id, url, mime, size, original_name, meta }`

### 4.5 Cart & Checkout（電商模組必備）

- `GET /api/cart` → `{ items: [{ product_id, variant_id, qty, price, subtotal }], total, discount, shipping_fee }`
- `POST /api/cart` body: `{ product_id, variant_id?, qty }` → 更新後的 cart object
- `DELETE /api/cart/:itemId` → 更新後的 cart object
- `POST /api/checkout` body: `{ shipping_info, promo_code?, invoice_type?, carrier_id? }` → `{ order_id, payment_url }`
- `POST /api/payments/callback` → 金流 webhook（綠界/藍新/LINE Pay 回呼）

### 4.6 Booking & Availability（預約模組必備）

- `GET /api/services` → `{ items: [{ id, name, duration, price, provider_ids }], total }`
- `GET /api/availability?service_id=&provider_id?=&date=` → `{ slots: [{ start, end, available: boolean }] }`
- `POST /api/bookings` body: `{ service_id, provider_id?, slot_start, slot_end, contact_info }` → `{ booking_id, status }`
- `DELETE /api/bookings/:id` → 取消預約（需符合取消政策）

### 4.7 Settings（系統設定必備）

- `GET /api/settings` → `{ [key: string]: string | boolean | number }`
- `PUT /api/settings` body: `{ [key: string]: value }` → 更新後的 settings object

---

## 5. Adapter 規格（對接客戶既有 API 時）

### 5.1 Adapter 只做三件事

1) payload mapping（資料形狀轉換）

2) error mapping（尤其欄位驗證錯誤）

3) auth handling（token/cookie/header/refresh）

### 5.2 A 路線（模組不降級）強制要求

- total 必須存在：若客戶 API 不給 total，adapter 必須用 header 或額外 count endpoint 補 total。

### 5.3 Adapter 任務清單（agent 輸出格式）

- Auth：token/cookie 來源、refresh、headers
- Pagination：page/size 或 offset/limit？total 來源？
- Errors：validation/general 長相
- Fields：snake/camel、id、時間格式
- Status：外部狀態 → 內部狀態字典

---

## 6. 模組規格（Module Spec）固定格式

每個模組都必須附一份 `module.spec.md`，照下面欄位填：

1) 代號：module-xxx

2) 目的（一句話）

3) 適用交付包（可多選）

4) 依賴（modules/starter）

5) 前端提供（routes/pages/components/行為）

6) 後端提供（tables/endpoints/權限/錯誤）

7) 設定（env/config）

8) 事件（會發出哪些 event / 會監聽哪些 event）

9) 紀錄（log/message_log/audit）

10) 驗收清單（DoD）

---

## 7. v0 模組最小規格（只保留 agent 需要的要點）

### 7.1 module-auth（含前台會員）

- UI（後台）：`GET /admin/login`
- UI（前台會員）：
    - `GET /login`（會員登入）
    - `GET /register`（會員註冊）
    - `GET /forgot-password`（忘記密碼）
    - `GET /reset-password`（重設密碼）
    - `GET /member`（會員中心首頁）
    - `GET /member/profile`（個人資料編輯）
    - `GET /member/password`（修改密碼）
- API：
    - `POST /auth/login`（後台/前台共用或分離皆可）
    - `POST /auth/register`
    - `POST /auth/logout`
    - `GET /auth/me`
    - `POST /auth/forgot-password`
    - `POST /auth/reset-password`
    - `PUT /auth/profile`（更新個人資料）
    - `PUT /auth/password`（修改密碼）
- Social Login（OAuth）：
    - 支援 provider：Google / Facebook / LINE Login
    - 🛠️ 實作註解：Laravel 用 Socialite；Next.js 用 NextAuth；Django 用 django-allauth
    - API：`GET /auth/redirect/{provider}` → `GET /auth/callback/{provider}`
    - 後台設定：`/admin/settings/oauth`（啟用/停用 provider + client ID/secret）
    - 帳號綁定：同 email 自動合併；會員中心可解除綁定
- DoD：
    - 後台：登入後可進 `/admin/*`
    - 前台：註冊 → 登入 → 進會員中心 → 可改資料/密碼 → 忘記密碼可重設
    - Social Login：點擊 Google/FB/LINE 登入 → 自動建立或綁定帳號 → 進入會員中心
- 依賴：無（core kernel 提供 auth guard）
- 事件：
    - emits：`user.registered`、`user.logged_in`、`user.password_reset`、`user.profile_updated`
    - listens：無
- DB Tables：
    - `users`：id, name, email, password_hash, phone_raw, phone_e164, avatar_file_id, email_verified_at, is_active, last_login_at, created_at, updated_at, deleted_at
    - `social_accounts`：id, user_id, provider (google/facebook/line), provider_user_id, provider_email, access_token, refresh_token, created_at, updated_at
    - `password_reset_tokens`：email, token, created_at

### 7.2 module-crud-pages

- UI：
    - `GET /admin/resources/:resourceKey`
    - `GET /admin/resources/:resourceKey/new`
    - `GET /admin/resources/:resourceKey/:id`
    - `GET /admin/resources/:resourceKey/:id/edit`
- API（每個 resourceKey）：
    - `GET /api/:resourceKey`（list，需 total）
    - `GET /api/:resourceKey/:id`
    - `POST /api/:resourceKey`
    - `PUT/PATCH /api/:resourceKey/:id`
    - `DELETE /api/:resourceKey/:id`
- DoD：新增一個 resource manifest 即可生成大多 CRUD
- 依賴：module-auth
- 事件：
    - emits：`resource.created`、`resource.updated`、`resource.deleted`（通用，帶 resource_type + resource_id）
    - listens：無
- DB Tables：由各專案的 resource manifest 定義，模組本身不預設建表。manifest 格式：
    - `resourceKey`：資源代碼（例如 `customers`）
    - `label`：顯示名稱
    - `fields`：欄位清單（name, type, required, filterable, sortable, searchable）
    - `defaultSort`：預設排序
    - `perPage`：預設每頁筆數
    - `permissions`：自動產生 `resourceKey:view/create/update/delete`

### 7.3 module-file-upload

- API：`POST /files`（multipart）→ file object
- DoD：表單可上傳並保存
- 依賴：無（core kernel 提供 storage interface）
- 事件：
    - emits：`file.uploaded`、`file.deleted`
    - listens：無
- DB Tables：
    - `files`：id, original_name, path, url, mime, size, meta (JSON), uploaded_by (user_id, nullable), created_at

### 7.4 module-export-csv

- UI：ListPage 的 Export 按鈕
- API：`GET /admin/:resourceKey/export`（尊重 filter/sort/q）
- DoD：可下載 CSV
- 依賴：module-crud-pages
- 事件：無
- DB Tables：無（直接查詢資源表匯出）

### 7.5 module-form（固定表單）

- API：`POST /forms/:formKey/submit`
- 後台（可選）：`GET /admin/forms/:formKey/submissions`
- DoD：可送出 + 可寄信
- 依賴：module-notification-email（可選）
- 事件：
    - emits：`form.submitted`
    - listens：無
- DB Tables：
    - `form_submissions`：id, form_key, data (JSON), ip, user_agent, submitted_by (user_id, nullable), created_at

### 7.6 module-notification-email

- 功能：透過 SMTP / API 發送 email，支援模板、佇列、失敗追蹤
- 🛠️ 實作註解：Laravel 用 Mail + Queue；Next.js 用 Resend / Nodemailer；Django 用 django.core.mail
- API：
    - `POST /api/emails/send`（內部呼叫，非公開）
- 設定：SMTP host / port / user / password 或 API key（透過 env）
- DoD：寄送成功/失敗可追
- 依賴：無
- 事件：
    - emits：`email.sent`、`email.failed`
    - listens：任何需要發信的事件（`form.submitted`、`order.paid`、`booking.created` 等，依專案配置）
- DB Tables：無（發送紀錄由 module-message-log 負責）
- 信件模板：每封信必須有 `template_key`，模板放 `templates/email/{template_key}.html`，支援變數替換

### 7.7 module-message-log

- UI：`GET /admin/message-log`
- API：`GET /admin/message-log`、`POST /admin/message-log/:id/retry`
- 依賴：無
- 事件：
    - emits：`message_log.retried`
    - listens：`email.sent`、`email.failed`、`line.sent`、`line.failed`、`notification_inapp.sent`
- DB Tables：
    - `message_logs`：id, channel (email/line/inapp), recipient, subject, body_preview, template_key, status (sent/failed/retried), error_message, retry_count, related_type, related_id, sent_at, created_at

### 7.8 module-notification-line

- 功能：透過 LINE Messaging API 發送通知（push message）
- 設定：LINE Channel Access Token + Channel Secret（透過 env）
- API：`POST /api/line/send`（內部呼叫，非公開）
- DoD：可發送 + 失敗可追/重送
- 依賴：無
- 事件：
    - emits：`line.sent`、`line.failed`
    - listens：任何需要發 LINE 的事件（依專案配置）
- DB Tables：無（發送紀錄由 module-message-log 負責）
- LINE 使用者綁定：透過 users 表的 `line_user_id` 欄位（由 module-auth 在 OAuth 流程中寫入）

### 7.9 module-workflow-basic

- 功能：為任何 resource 提供可配置的狀態機轉換、轉換歷史、守門條件、操作紀錄與 side effects hook
- UI：
    - Resource Detail 頁右側或底部必須有 `Workflow Timeline` 區塊
    - 每個可執行 transition 顯示為按鈕或 actions menu item
    - 若 transition 設定 `requires_confirm=true`，前端必須先顯示 confirm dialog
    - 若 transition 設定 `requires_comment=true`，dialog 內必須要求輸入 comment
    - `GET /admin/:resourceKey/:id/history`（可獨立頁或 detail 頁內嵌區塊）
- API：
    - `POST /admin/:resourceKey/:id/transition` body: `{ to_status, comment?, meta? }` → `{ item, transition }`
    - `GET /api/:resourceKey/:id/transitions` → `{ available_transitions: [{ to_status, label, requires_confirm, requires_comment, permission }] }`
    - `GET /api/:resourceKey/:id/transition-history` → `{ items: [{ from_status, to_status, label, comment, transitioned_by, transition_at }] }`
- 狀態機定義：在 resource manifest 中宣告（符合第 23 章標準）
- resource manifest 必填欄位：
    - `workflow.enabled`：boolean
    - `workflow.state_field`：預設 `status`
    - `workflow.initial_state`
    - `workflow.transitions`：
        - `from`
        - `to`
        - `label`
        - `permission`
        - `requires_confirm`
        - `requires_comment`
        - `guards`（可選，陣列；例如 `has_stock`, `is_paid`, `within_booking_policy`）
        - `side_effects`（可選，陣列；例如 `dispatch_email`, `dispatch_line`, `create_invoice`）
- 權限：每個 transition 可綁定權限點（例如 `orders:ship` 只有倉管可執行）
- 錯誤規則：
    - 沒權限：HTTP 403 + general error contract
    - 非法 transition：HTTP 409 + `{ code: "invalid_transition", message, request_id }`
    - guard 不通過：HTTP 409 + `{ code: "transition_guard_failed", message, request_id }`
    - comment 缺漏：HTTP 422 + validation error contract
- Side effects：
    - transition 成功後，必須先寫入 transition history，再更新 resource 狀態，再發出事件
    - side effects 不可直接寫死在 controller；必須透過 events 或 hook handlers 執行
- DoD：狀態可變更，且只能走合法 transition；每次轉換都留下歷史紀錄、操作者、時間、comment；guard 與權限錯誤格式符合 contract
- 依賴：module-auth
- 可選依賴：module-audit-log、module-notification-inapp、module-notification-email、module-notification-line
- 事件：
    - emits：`workflow.transitioned`、`resource.status_changed`
    - listens：無
- DB Tables：
    - `workflow_transition_histories`：id, resource_type, resource_id, state_field, from_status, to_status, transition_label, comment, meta (JSON), transitioned_by (user_id), transition_at, created_at

### 7.10 module-form-builder

- UI：`GET /admin/forms`、`GET /admin/forms/:formKey/submissions`
- API：`CRUD /admin/forms` + `POST /forms/:formKey/submit`
- DoD：只用配置新增表單（不改碼）
- 依賴：module-form
- 事件：
    - emits：`form.submitted`、`form.created`、`form.updated`
    - listens：無
- DB Tables：
    - `forms`：id, form_key (unique), name, description, is_active, redirect_url, notification_emails, created_by, created_at, updated_at
    - `form_fields`：id, form_id, field_key, label, type (text/email/phone/textarea/select/checkbox/radio/file/date/number), options (JSON, 用於 select/radio/checkbox), is_required, sort, validation_rules (JSON), created_at, updated_at
    - `form_submissions`：id, form_id, data (JSON), ip, user_agent, submitted_by (nullable), created_at

### 7.11 module-rbac-basic

- UI：
    - `GET /admin/roles`（角色列表）
    - `GET /admin/roles/:id`（角色編輯 + 權限勾選）
    - 使用者編輯頁增加「角色」欄位
- API：
    - `GET /api/roles`（list）
    - `POST /api/roles`（create）
    - `PUT /api/roles/:id`（update，含權限點）
    - `DELETE /api/roles/:id`
    - `GET /api/permissions`（全部可用權限點）
- 權限點格式：`resource:action`（例如 `customers:create`、`customers:delete`、`orders:export`）
- Middleware：`can:permission_key` 或自訂 Gate
- DoD：建立角色 → 勾選權限 → 指派使用者 → 該使用者只能看到/操作被授權的功能
- 依賴：module-auth
- 事件：
    - emits：`role.created`、`role.updated`、`role.deleted`、`user.role_assigned`
    - listens：無
- DB Tables：
    - `roles`：id, name, slug (unique), description, is_system (boolean, 系統角色不可刪), created_at, updated_at
    - `role_permissions`：id, role_id, permission_key
    - `user_roles`：id, user_id, role_id

### 7.12 module-seo-basic

- 功能：為每個前台頁面提供 SEO meta 管理（title / description / og:image / canonical）
- UI（後台）：頁面編輯時出現 SEO 區塊（可展開）
- API：
    - `GET /api/seo/:routeKey`
    - `PUT /api/seo/:routeKey`
- 前端提供：`<SeoHead />` component，自動從全域 shared data 注入 meta tags
- DoD：後台設定 SEO → 前台 `<head>` 正確輸出 meta tags + og tags
- 依賴：無
- 事件：無
- DB Tables：
    - `seo_meta`：id, route_key (unique), title, description, og_image_file_id, canonical_url, locale (nullable, 用於 i18n), created_at, updated_at

### 7.13 module-tracking-slots

- 功能：讓客戶自行貼入追蹤碼（GA4 / Meta Pixel / GTM / 自訂 script），不需改程式碼
- UI（後台）：`GET /admin/settings/tracking`（新增/編輯/刪除追蹤碼片段）
- 插入位置（slot）：`head-top` / `head-bottom` / `body-top` / `body-bottom`
- 前端提供：layout 內建 4 個 slot，從全域 shared data 注入
- DoD：後台貼入 GA4 measurement ID → 前台 `<head>` 出現對應 gtag script
- 依賴：無
- 事件：無
- DB Tables：
    - `tracking_slots`：id, name, slot (head-top/head-bottom/body-top/body-bottom), code (TEXT), is_active, sort, created_at, updated_at

### 7.14 module-i18n

- 功能：前後台多語系支援（v0 支援繁中 + 英文，可擴充）
- 前端：使用 i18n 方案，語系檔放 `lang/{locale}/*.json`
- 🛠️ 實作註解：React 用 react-intl / next-intl；Vue 用 vue-i18n；Svelte 用 svelte-i18n
- 後端：使用框架內建的 i18n 機制 + JSON 語系檔
- 🛠️ 實作註解：Laravel 用內建 lang；Django 用 gettext；Next.js 用 next-intl
- 切換機制：URL prefix（`/en/about`）或 cookie/session（後台建議用 session）
- 資料層（可選）：資料表欄位支援 JSON 多語（例如 `{ "zh-TW": "標題", "en": "Title" }`）
- DoD：切換語系 → 前台/後台 UI 文字切換 → 資料可依語系顯示
- 依賴：無
- 事件：無
- DB Tables：
    - `translations`（可選，用於 DB 層多語）：id, translatable_type, translatable_id, locale, field, value (TEXT), created_at, updated_at

### 7.15 module-content（文章/最新消息）

- UI：`GET /admin/posts`、`GET /admin/categories`
- API：CRUD posts/categories，支援草稿/發布狀態（status）、發布時間（published_at）、Rich Text Editor
- 🛠️ 實作註解：編輯器可選 Tiptap / Quill / Lexical / ProseMirror 等
- DoD：後台新增圖文並茂的文章 → 前台可看列表與內容頁
- 依賴：module-auth、module-file-upload
- 事件：
    - emits：`post.published`、`post.unpublished`
    - listens：無
- DB Tables：
    - `posts`：id, title, slug (unique), excerpt, body (LONGTEXT, Rich Text HTML/JSON), cover_image_file_id, category_id, status (draft/published/archived), published_at, author_id (user_id), is_featured, sort, created_at, updated_at, deleted_at
    - `categories`：id, name, slug (unique), description, parent_id (nullable, 支援巢狀分類), sort, is_active, created_at, updated_at

### 7.16 module-commerce（購物車與結帳）

- UI：前台商品列表/內頁、購物車、結帳頁面、訂單查詢；後台商品/規格管理、訂單管理
- API：
    - 商品 CRUD（含規格 variants、價格、庫存）
    - 購物車 `POST /api/cart`
    - 結帳 `POST /api/checkout`
    - 金流 webhook（支援綠界/藍新/LINE Pay）
    - 訂單狀態 transition
- 折扣碼（Promo Code）：
    - CRUD `/api/promo-codes`
    - 支援：全單折扣、滿額折、固定折扣、百分比折扣
    - 限制：使用次數上限、有效期限、每人限用次數
    - 結帳時 `POST /api/checkout` 帶入 promo_code 欄位
- 物流運費：
    - 預設：固定運費 / 滿 X 元免運
    - 選配：超商取貨地圖串接（綠界超商地圖 API）
    - 不做：溫層分流、離島加價計算
- DoD：前台選規格加購物車 → 填寫地址 → 套用折扣碼 → 串接測試環境金流付款成功 → 後台看到訂單並可出貨
- 依賴：module-auth、module-crud-pages、module-file-upload
- 可選依賴：module-invoice、module-notification-email、module-notification-line
- 事件：
    - emits：`order.created`、`order.paid`、`order.shipped`、`order.completed`、`order.cancelled`、`order.refunded`、`payment.succeeded`、`payment.failed`
    - listens：`payment.succeeded`（更新訂單狀態）
- DB Tables：
    - `products`：id, name, slug, description (TEXT), cover_image_file_id, is_active, sort, created_at, updated_at, deleted_at
    - `product_variants`：id, product_id, sku (unique), name (例如 "黑色/L"), price (integer), stock (integer), is_active, sort, created_at, updated_at
    - `product_images`：id, product_id, file_id, sort
    - `carts`：id, user_id (nullable), session_id (nullable), created_at, updated_at
    - `cart_items`：id, cart_id, product_id, variant_id, qty, created_at, updated_at
    - `orders`：id, code (unique, 訂單編號), user_id, status, subtotal, discount, shipping_fee, total, promo_code_id (nullable), recipient_name, recipient_phone, postal_code, city, district, address_line, note, paid_at, shipped_at, completed_at, cancelled_at, created_at, updated_at
    - `order_items`：id, order_id, product_id, variant_id, product_name, variant_name, price, qty, subtotal
    - `promo_codes`：id, code (unique), type (fixed/percent), value, min_order_amount, max_uses, used_count, max_uses_per_user, start_at, end_at, is_active, created_at, updated_at
    - `promo_code_usages`：id, promo_code_id, user_id, order_id, created_at
    - `payment_logs`：id, order_id, provider (ecpay/newebpay/linepay), transaction_id, amount, status, raw_request (JSON), raw_response (JSON), created_at

### 7.17 module-booking（預約排程）

- UI：前台選擇服務與時段（日曆 UI）、填寫預約資料；後台服務項目管理、訂單/時段管理
- API：
    - `GET /api/services`（服務項目）
    - `GET /api/availability`（計算可用時段，防衝堂）
    - `POST /api/bookings`（送出預約）
- 防衝堂規則：
    - 每個服務可設定：服務時長、前後緩衝時間（buffer）
    - 同一服務提供者的重疊時段自動排除
    - 可設定每時段最大接單數（例如教室可同時 10 人）
- 服務提供者（Staff）：
    - 後台可管理多位服務提供者（例如設計師、講師）
    - 每位可設定營業時間、休假日、可提供的服務項目
    - 前台可選擇指定服務提供者（可選）
- 取消與改期：
    - 後台可設定取消政策（例如：前 24hr 可免費取消）
    - 會員可在前台取消或改期（符合政策時）
- DoD：後台設定服務/提供者/營業時間 → 前台選可用時段預約 → 收到預約成功通知（防重複預約）
- 依賴：module-auth、module-crud-pages
- 可選依賴：module-notification-email、module-notification-line
- 事件：
    - emits：`booking.created`、`booking.confirmed`、`booking.cancelled`、`booking.completed`、`booking.no_show`
    - listens：無
- DB Tables：
    - `services`：id, name, slug, description, duration_minutes, buffer_before_minutes, buffer_after_minutes, price (integer), max_capacity (integer, 預設 1), is_active, sort, created_at, updated_at
    - `providers`：id, user_id (nullable), name, avatar_file_id, bio, is_active, created_at, updated_at
    - `provider_services`：id, provider_id, service_id
    - `provider_schedules`：id, provider_id, day_of_week (0-6), start_time, end_time, is_available, created_at, updated_at
    - `provider_holidays`：id, provider_id, date, reason, created_at
    - `bookings`：id, code (unique), service_id, provider_id, user_id (nullable), status, slot_start (datetime), slot_end (datetime), contact_name, contact_phone, contact_email, note, cancelled_at, cancellation_reason, created_at, updated_at
    - `booking_policies`：id, name, cancel_before_hours, cancel_fee_percent, is_default, created_at, updated_at

### 7.18 module-invoice（電子發票）

- 功能：台灣電子發票自動開立，串接綠界或藍新電子發票 API
- UI（後台）：`GET /admin/invoices`（發票列表/查詢/作廢/折讓）
- UI（前台結帳）：結帳時可選擇：個人載具、手機條碼、統一編號、捐贈
- API：
    - 付款成功後自動開立發票
    - `POST /api/invoices/:id/void`（作廢）
    - `POST /api/invoices/:id/allowance`（折讓）
- DoD：結帳付款後自動開立電子發票 → 後台可查詢/作廢/折讓
- 依賴：module-commerce
- 事件：
    - emits：`invoice.issued`、`invoice.voided`、`invoice.allowance_created`
    - listens：`order.paid`（自動開立發票）
- DB Tables：
    - `invoices`：id, order_id, invoice_number, status (pending_issue/issued/voided/allowance_created), provider (ecpay/newebpay), invoice_type (personal/company/donate), carrier_type (phone_barcode/natural_person/none), carrier_id, tax_id, company_name, donate_code, amount (integer), provider_invoice_id, raw_response (JSON), issued_at, voided_at, created_at, updated_at
    - `invoice_allowances`：id, invoice_id, amount, reason, provider_allowance_id, raw_response (JSON), created_at

### 7.19 module-import-csv（批次匯入）

- UI：ListPage 的 Import 按鈕，上傳 CSV/Excel 後預覽欄位對應
- API：
    - `POST /admin/:resourceKey/import/preview`（上傳檔案 → 回傳欄位 mapping 預覽 + 錯誤提示）
    - `POST /admin/:resourceKey/import/confirm`（確認匯入）
- 支援格式：CSV、Excel（.xlsx）
- 錯誤處理：逐行驗證，回傳失敗行 + 原因，成功行照常寫入
- DoD：上傳 CSV → 預覽欄位對應 → 確認匯入 → 資料出現在列表；錯誤行有明確提示
- 依賴：module-crud-pages
- 事件：
    - emits：`import.completed`、`import.failed`
    - listens：無
- DB Tables：
    - `import_jobs`：id, resource_key, file_id, status (pending/processing/completed/failed), total_rows, success_count, error_count, error_details (JSON, 失敗行 + 原因), imported_by (user_id), created_at, completed_at

### 7.20 module-dashboard（後台儀表板）

- UI：`GET /admin`（後台首頁）
- 元件：
    - 統計卡片（Stat Card）：單一數字 + 標題 + icon + 趨勢箭頭
    - 圖表（Chart）：折線圖 / 長條圖 / 圓餅圖（用 Chart.js 或 Recharts）
    - 最近活動列表（Recent Activity）
- 配置方式：每個交付包在配置檔中定義要顯示的卡片與圖表，數據來源為 API endpoint
- 🛠️ 實作註解：圖表可選 Chart.js / Recharts / ECharts / D3 等
- API：`GET /api/dashboard/stats`（回傳所有卡片數據）、`GET /api/dashboard/charts/:chartKey`（回傳圖表數據）
- DoD：登入後台即看到儀表板，卡片與圖表顯示正確數據
- 依賴：module-auth
- 事件：無
- DB Tables：無（數據來源為其他模組的 API，dashboard 只做聚合顯示）

### 7.21 module-settings（系統設定）

- UI：`GET /admin/settings`（分頁籤：一般 / 外觀 / 社群 / 金流 / 通知）
- API：
    - `GET /api/settings`（取得所有設定）
    - `PUT /api/settings`（批次更新）
- 預設設定項：
    - 一般：網站名稱、副標題、Logo、Favicon、聯絡 email/電話/地址
    - 社群：Facebook / Instagram / LINE / YouTube 連結
    - 外觀：主色、深色模式開關（可選）
- 前端注入：透過全域 shared data 機制，所有前台頁面可直接取用 site name / logo / social links
- 🛠️ 實作註解：Inertia 用 shared data；Next.js 用 context/provider；Nuxt 用 useState/plugin
- DoD：後台改網站名稱與 Logo → 前台立即反映
- 依賴：module-auth
- 事件：
    - emits：`settings.updated`
    - listens：無
- DB Tables：
    - `settings`：id, group (general/social/appearance/payment/notification), key (unique), value (TEXT), type (string/boolean/number/json), created_at, updated_at

### 7.22 module-audit-log（操作紀錄）

- UI：`GET /admin/audit-log`（可依使用者/資源/動作/時間範圍篩選）
- API：`GET /api/audit-log`
- 自動記錄：透過 ORM 生命週期勾子自動記錄所有 CRUD 操作
- 🛠️ 實作註解：Laravel 用 Model Observer；Django 用 signals；Rails 用 callbacks
- 紀錄欄位：who（user）、action（create/update/delete）、resource_type、resource_id、changes（before/after JSON）、ip、timestamp
- DoD：後台編輯任何資料 → audit log 自動出現一筆紀錄（含變更前後對比）
- 依賴：無
- 事件：
    - emits：無
    - listens：`resource.created`、`resource.updated`、`resource.deleted` + 所有模組的狀態變更事件
- DB Tables：
    - `audit_logs`：id, user_id, action (create/update/delete/transition), resource_type, resource_id, changes (JSON, { before: {}, after: {} }), ip, user_agent, created_at

### 7.23 module-notification-inapp（站內通知）

- UI：後台/前台右上角鈴鐺 icon + 未讀數 badge + 下拉通知列表
- API：
    - `GET /api/notifications`（list，含未讀/已讀篩選）
    - `PUT /api/notifications/:id/read`（標記已讀）
    - `PUT /api/notifications/read-all`（全部已讀）
- 觸發機制：其他模組透過內部 event dispatch 發送站內通知（例如：新訂單、新預約、工作流狀態變更）
- DoD：觸發事件 → 鈴鐺出現未讀數 → 點開看到通知 → 標記已讀後 badge 歸零
- 依賴：module-auth
- 事件：
    - emits：`notification_inapp.sent`
    - listens：`order.paid`、`booking.created`、`form.submitted`、`resource.created` 等（依專案配置）
- DB Tables：
    - `notifications`：id, user_id, type (info/success/warning/error), title, body, link (nullable, 點擊後導向的頁面), is_read, related_type (nullable), related_id (nullable), created_at

### 7.24 module-faq（常見問題）

- 功能：管理常見問題，前台以手風琴（Accordion）形式呈現，支援分類與排序
- UI：
    - 後台：`GET /admin/faqs`（列表與拖曳排序）、`GET /admin/faq-categories`
    - 前台：`GET /faq` 或將 `<FaqAccordion />` 元件內嵌於首頁/活動頁
- API：
    - `GET /api/faqs`（前台讀取，依分類與 sort 排序）
    - CRUD `/admin/api/faqs`
- DoD：後台新增 FAQ 並排序 → 前台手風琴 UI 依序顯示，點擊可平滑展開/收合
- 依賴：module-crud-pages
- 事件：無
- DB Tables：
    - `faqs`：id, category_id (nullable), question, answer (TEXT/HTML), is_active, sort, created_at, updated_at
    - `faq_categories`：id, name, is_active, sort, created_at, updated_at

---

## 8. v0 必做 8 個 Demo（讓你真的能挑、能拼、能交付）

### Demo A：Admin CRUD Demo

- UI：admin-sidebar-classic
- starter：laravel-starter-core
- modules：auth + crud-pages + file-upload + export-csv
- 固定資源：customers（name/phone/email/note/status/avatar）
- DoD：能登入 → CRUD → 上傳 → 匯出

### Demo B：Marketing + Form Demo

- UI：marketing-corporate
- starter：laravel-starter-core
- modules：form + notification-email + seo-basic + tracking-slots + settings
- 固定表單：contact（name/email/phone/message）
- DoD：可瀏覽 → 可送出 → 收件信可收到 → 後台修改網站名稱/Logo 後前台立即反映

### Demo C：Automation Demo

- UI：admin-sidebar-classic
- starter：laravel-starter-core+ops
- modules：form-builder + email + line + message-log + workflow-basic
- 固定流程：lead-intake（received→processing→done）
- DoD：可配置 → 可提交 → 通知可追/重送 → 狀態可變更

### Demo D：Member Portal Demo

- UI：member-portal + admin-sidebar-classic
- starter：laravel-starter-core
- modules：auth（含前台）+ crud-pages + file-upload
- 固定資源：users（name/email/phone/avatar）+ orders（模擬訂單查詢）
- DoD：可註冊 → 可登入 → 可看個人資料 → 可改密碼 → 可查訂單 → 後台可管理會員

### Demo E：E-commerce Demo

- UI：marketing-landing + member-portal + admin-sidebar-classic
- starter：laravel-starter-core
- modules：commerce + auth + crud-pages + invoice
- 固定流程：加購物車 → 結帳付款 → 訂單成立 → 自動開立發票 → 後台出貨
- DoD：金流測試環境付款成功，訂單狀態正確轉換，且電子發票自動建立

### Demo F：Booking Demo

- UI：marketing-landing + admin-sidebar-classic
- starter：laravel-starter-core+ops
- modules：booking + auth + notification-email
- 固定流程：選時段 → 預約成功 → 發送通知
- DoD：時段被預約後，下一個人無法再選該時段

### Demo G：Content Publishing Demo

- UI：marketing-corporate + admin-sidebar-classic
- starter：laravel-starter-core
- modules：content + seo-basic + settings
- 固定流程：後台建立文章 → 設定分類/slug/SEO → 前台文章列表/內頁可讀
- DoD：文章可發布/下架，且 SEO meta 正確輸出

### Demo H：Admin Ops Demo

- UI：admin-sidebar-classic
- starter：laravel-starter-core+ops
- modules：dashboard + settings + audit-log + notification-inapp + import-csv
- 固定流程：匯入資料 → dashboard 顯示統計 → 更新設定 → 產生 audit log / 站內通知
- DoD：匯入成功、儀表板數據正確、操作紀錄可追、鈴鐺通知正常

---

## 9. Contract Tests（starter/adapter host 必須通過）

- Auth：login/logout/me
- List：items/page/per_page/total
- Error：422 errors、general error（含 request_id）
- File：POST /files 回傳 file object
- Cart / Checkout：cart object、checkout response、payment callback
- Booking：services / availability / create / cancel
- Settings：get / put
- Invoice：issue / void / allowance

---

## 10. 下游交付格式（你丟給 agents 的唯一驗收方式）

每次交付必須是一個可合併單位（UI template / starter / module 擇一），且包含：

1) README：啟動方式 + env + 驗收點

2) 最小可跑 demo：能看到畫面/能打 API

3) tests：starter 要有 contract tests；module 要有 smoke test

4) 你只按 README 的驗收點逐條確認即可

---

## 11. 系統性測試方法（讓你知道模組“可用且沒壞”）

你這份文件是規格沒錯；要讓模板庫真的能接案，必須配一套可自動化的測試金字塔。v0 直接定案如下。

### 11.1 測試金字塔（固定分四層）

1) Contract Tests（後端/adapter host 必備）

- 目的：保證所有模組依賴的 REST contract 永遠不變形。
- 失敗代表：整個模板庫會拼不起來（優先級最高）。

2) Module Smoke Tests（每個 module 必備）

- 目的：模組裝上去後，最小路徑能跑通（不求全覆蓋）。
- 失敗代表：這顆積木壞了，先修再談擴充。

3) E2E Flow Tests（每個 Demo 必備）

- 目的：用“主流程”驗證 UI + API + DB + queue 一起可用。
- 失敗代表：可以跑 unit/contract，但組裝交付會翻車。

4) Manual Acceptance（只做少量）

- 目的：檢查視覺/互動/文案（自動化很難完全取代）。

### 11.2 自動化測試工具

以下為技術棧無關的分層要求，括號內為 v0 預設工具：

- Backend 測試（Pest / pytest / RSpec / JUnit）
- API 測試（框架內建 HTTP tests + DB refresh）
- E2E（Playwright / Cypress）
- CI（GitHub Actions / GitLab CI）
- 靜態檢查：
    - 後端：對應語言的 formatter + linter
    - 前端：ESLint + Prettier（或對應生態的 linter）

🛠️ v0 預設：Pest + Laravel HTTP tests + Playwright + GitHub Actions + Pint + ESLint + Prettier

---

## 12. Contract Tests（必寫清單與範本）

contract tests 是你模板庫不爆炸的保險。所有 backend starter 與 adapter host 都必須通過。

### 12.1 Auth Contract

- `POST /auth/login`：成功回 200（或 204）+ session/cookie 正常
- `GET /auth/me`：回使用者資訊（至少 id/email/name）
- `POST /auth/logout`：登出後 `GET /auth/me` 變 401

### 12.2 List Contract

對任何一個測試資源（固定用 `customers`）都必須成立：

- `GET /api/customers?page=1&per_page=10` 回：
    - `items` 為 array
    - `page`/`per_page` 為 number
    - `total` 為 number 且 ≥ items.length

### 12.3 Error Contract

- 422：必須回 `{ errors: { field: [messages] } }`
- 4xx/5xx：必須回 `{ code, message, request_id }`

### 12.4 File Contract

- `POST /files`（multipart）回 `{ id, url, mime, size, original_name, meta }`

### 12.5 Cart Contract

- `GET /api/cart`：必須回 `{ items, total, discount, shipping_fee }`
- `POST /api/cart`：新增商品後，`items` 數量與 `total` 正確更新
- `DELETE /api/cart/:itemId`：刪除後 cart 內容正確更新

### 12.6 Checkout / Payment Contract

- `POST /api/checkout`：成功回 `{ order_id, payment_url }`
- 金流 callback 成功後：
    - order 狀態由 `pending_payment` 變 `paid`
    - 發出 `order.paid` 事件
    - 若啟用發票，建立對應 invoice record
- callback 必須具 idempotent，重送同一筆通知不得重複建立 order / invoice

### 12.7 Booking Contract

- `GET /api/services`：回 `{ items, total }`
- `GET /api/availability`：回 `{ slots: [{ start, end, available }] }`
- `POST /api/bookings`：成功回 `{ booking_id, status }`
- 同一時段再次預約：必須回不可預約錯誤，且格式符合 general error contract
- `DELETE /api/bookings/:id`：符合取消政策時可取消，狀態正確轉為 `cancelled`

### 12.8 Settings Contract

- `GET /api/settings`：回 key-value object
- `PUT /api/settings`：更新後再次 GET 必須拿到新值

### 12.9 Invoice Contract

- 付款成功後：invoice 狀態由 `pending_issue` → `issued`
- `POST /api/invoices/:id/void`：狀態正確變 `voided`
- `POST /api/invoices/:id/allowance`：狀態正確變 `allowance_created`

---

## 13. Module Smoke Tests（每個模組都要有的最小測試）

每個 module 都必須提供 `tests/smoke/`（或同等結構）並能獨立跑。

### 13.1 Smoke Test 規則（定案）

- 測試只驗證“可用”，不追求高覆蓋。
- 每個 module 至少 3 個測試：
    
    1) 安裝後 DB/migration 正常（若有）
    
    2) 核心 endpoint 可呼叫
    
    3) 核心錯誤格式符合 contract（特別是 422 errors）
    

### 13.2 各模組最小 smoke 測試清單

- module-auth：後台登入 → me 成功 → 登出 → me 401；前台註冊 → 登入 → profile → 改密碼
- module-crud-pages：customers 可 list/get/create/update/delete
- module-file-upload：上傳一個檔案回 file object
- module-export-csv：export endpoint 回 CSV（content-type/檔名）
- module-form：submit 一筆，DB 有紀錄 + email job 被 dispatch（可 fake）
- module-notification-email：發送 job 可成功（fake）+ message log（若有）
- module-message-log：寫入一筆 log → list 看得到 → retry 會 dispatch
- module-notification-line：job dispatch + 失敗記錄（可用 fake client）
- module-workflow-basic：transition endpoint 改變 status
- module-form-builder：新增一個 form 定義 → submit 一筆 → list submissions 看得到
- module-rbac-basic：建角色 + 指派權限 → 用該角色登入 → 有權的 endpoint 200、無權的 403
- module-seo-basic：設定某 route 的 SEO → GET 該頁回傳的 HTML 含正確 meta tags
- module-tracking-slots：新增一筆 tracking code → 前台 HTML 含該 script
- module-i18n：切換 locale → API 回傳對應語系內容
- module-content：發布一篇文章 → 前台 API 可取得該文章
- module-commerce：商品加購物車 → 呼叫 checkout → 產生訂單且狀態為 pending_payment
- module-booking：查詢 availability → 建立 booking → 再次查詢 availability 該時段減少或關閉
- module-invoice：建立訂單 + 付款成功 → 自動開立發票 → 後台可查詢該發票
- module-import-csv：上傳 CSV → preview 回傳欄位對應 → confirm 寫入 → list 可看到新資料
- module-dashboard：登入後台 → 首頁顯示統計卡片與圖表且數據正確
- module-settings：更新網站名稱 → GET /api/settings 反映新值
- module-audit-log：建立/更新/刪除資源 → audit log 出現對應紀錄
- module-notification-inapp：觸發事件 → 通知 API 可取得 → 標記已讀後不再出現在未讀列表

---

## 14. E2E Flow Tests（用 Demo 當“整合測試”）

你不用為每個案子都寫 E2E；只要確保 8 個 Demo 的主流程永遠通過，就代表積木拼起來可交付。

### 14.1 Demo A（Admin CRUD）E2E

- 打開 /admin/login → 登入
- 進 customers list → 新增 → 回 list 看得到
- 編輯 → 反映到 detail
- 上傳 avatar → detail 顯示成功
- 匯出 CSV → 檔案可下載

### 14.2 Demo B（Marketing + Form）E2E

- 打開官網 → 進 contact → 送出表單 → success
- 後端驗證：submission 有新增（可直接查 DB 或 call API）

### 14.3 Demo C（Automation）E2E

- 後台建立/調整表單欄位（form builder）
- 前台提交 lead-intake
- 後台 message log 有紀錄
- 觸發 retry（可模擬失敗）
- 改變狀態 received → processing → done

### 14.4 Demo D（Member Portal）E2E

- 打開 /register → 註冊新會員
- 自動導向 /login → 登入
- 進 /member → 看到會員首頁
- 進 /member/profile → 修改姓名 → 儲存成功
- 進 /member/password → 修改密碼 → 重新登入成功
- 後台 /admin → 會員列表看得到新註冊的使用者

### 14.5 Demo E（E-commerce）E2E

- 瀏覽商品頁 → 選規格加入購物車
- 結帳填寫收件人 → 導向測試金流付款 → 成功導回
- 後台訂單列表狀態變更為「已付款」

### 14.6 Demo F（Booking）E2E

- 瀏覽服務頁 → 點開日曆選取可用時段
- 提交預約資料 → 系統提示成功
- 後台查看預約紀錄，並確認同一個時段不可再被預約

### 14.7 Demo G（Content Publishing）E2E

- 後台新增文章 → 設定分類、slug、SEO title/description
- 前台文章列表看得到新文章
- 點進文章內頁，URL 與 SEO meta 正確

### 14.8 Demo H（Admin Ops）E2E

- 後台匯入一批 CSV 資料 → 列表出現新資料
- dashboard 卡片與圖表反映最新數據
- 修改系統設定 → 前台或後台 shared data 即時反映
- audit log 出現操作紀錄，右上角鈴鐺出現通知

---

## 15. CI 自動化（每次改動都能知道有沒有弄壞）

每個 repo（或 mono repo）都必須有 CI pipeline，v0 定案如下：

- Lint/Format：PHP Pint、ESLint、Prettier
- Backend tests：contract + module smoke
- E2E：只跑 8 個 Demo 的 flow（避免太慢）
- 產物：測試報告 + 失敗截圖（Playwright）

---

## 16. 最小落地規則（讓你永遠有信心接案）

- 任何 PR/合併：Contract tests 必過。
- 任何 module 更新：該 module 的 smoke tests 必過。
- 任何 UI template 更新：8 個 Demo 的 E2E flow 必過（至少與它相關者）。
- 只要這三條成立：你就能合理相信“模組可用、組合不會爆”。

---

## 17. Agent 自動跑測試 → 讀錯誤 → 自動修復（閉環作業手冊）

本章是讓 coding agent（能操作檔案與 terminal 的那種）形成閉環：跑測試、收集報告、自動修、再跑到綠。

### 17.1 前提（Agent 必須具備的權限）

Agent 需要能做到：

- 執行指令（本機或 CI runner）
- 讀寫 repo 檔案
- 讀測試輸出與 log
- 建立 commit/PR（可選，但建議）

### 17.2 固定指令集合

每個 repo 必須在 README 寫清楚以下 5 類指令（具體命令依技術棧而定）：

- 安裝依賴（後端 + 前端）
- 準備環境（env、金鑰、DB migration + seed）
- Backend tests
- Frontend lint
- E2E tests

🛠️ v0 預設（Laravel + React）：

- 安裝依賴：
    - `composer install`
    - `pnpm install`
- 準備環境：
    - `cp .env.example .env`
    - `php artisan key:generate`
    - `php artisan migrate:fresh --seed`
- Backend tests：`composer test`
- Frontend lint：`pnpm lint`
- E2E：`pnpm playwright test --trace on`

### 17.3 錯誤報告收集（Agent 必須輸出這些檔案/摘要）

Agent 每次測試失敗都必須收集：

- 測試 console 輸出（stdout/stderr）
- Laravel log：`storage/logs/laravel.log`（若有）
- Playwright artifacts（若有）：trace / screenshot / video
- 失敗案例摘要：失敗測試名稱 + 第一句錯誤訊息

### 17.4 自動修復策略（由簡到難，避免亂修）

Agent 修復時按以下優先級：

1) Contract mismatch（最高優先）：

- list/error/auth/file 格式不符合 contract → 先修 API 回傳/錯誤格式

2) Migration/seed 問題：

- 缺欄位、缺表、seed 不一致 → 先修 migration/seed

3) Selector/route 問題（E2E 常見）：

- UI selector 改了 → 更新 Playwright selector（用 data-testid 為主）

4) 非穩定測試（flaky）：

- 加等待條件、改用 expect-toBeVisible、避免固定 sleep

5) 第三方整合（Email/LINE）：

- 一律用 fake client / mock / queue fake 驗證 dispatch 與 message_log，不在測試中打真實外部服務

### 17.5 停止條件（避免無限燒 token）

- 同一個失敗點連續修復嘗試 3 次仍失敗：停止自動修，改輸出診斷報告。

### 17.6 Agent 最終交付格式（自動修復完成後）

- 修復摘要：原因 → 修了哪些檔案 → 怎麼修 → 如何驗證
- 重新跑測試結果：backend/contract、module smoke、E2E flow 全綠

---

## 18. 這份指導文件 = 規劃書（v0 結論）

你不需要另外再寫一份“規劃書”。這份文件本身同時扮演：

- 規劃書：
    - 範圍與適用邊界（UI templates / starters / modules / demos）
    - 交付物（UI templates / starters / modules / demos）
    - 驗收標準（DoD、contract/smoke/E2E、CI 規則）
    - 固定決策（技術棧、門檻、default 選擇）
- 操作手冊：
    - agent 指令（Step 0～6）
    - 測試與自動修復閉環（第 17 章）

唯一需要"額外文件"的情況：你要用這套模板庫去管理專案進度（例如排程/里程碑/工時），才另外開一張「進度追蹤」頁或用看板/資料庫追蹤；但工程交付與品質標準本文件已足夠。

---

## 19. 部署與環境交付標準化

台灣案子的部署環境差異大，模板庫必須支援常見情境，避免每案重寫部署流程。

### 19.1 支援的部署方式（v0 定案）

- **Docker Compose（預設/推薦）**：適用 VPS（Linode / Vultr / GCP / AWS Lightsail）
- **共享主機（Shared Hosting）**：適用遠振 / Bluehost 等，不支援 Docker，需 SSH + Deployer 或 FTP
- **PaaS**：適用 Railway / Render / [Fly.io](http://Fly.io)，需 Dockerfile 或 buildpack
- **客戶自建（NAS / 內網機房）**：提供離線安裝包 + 手動部署文件

### 19.2 每個交付包必須包含的部署文件

- `deploy/docker-compose.yml`（預設）
- `deploy/shared-hosting.md`（共享主機部署步驟）
- `deploy/.env.example`（所有環境變數 + 註解說明）
- `deploy/nginx.conf.example`（Nginx 設定範例）
- `deploy/supervisor.conf.example`（Queue worker 設定，core+ops 才需要）

### 19.3 環境差異處理原則

- 檔案儲存：Docker 用 volume、共享主機用 local disk、PaaS 用 S3（透過 `FILESYSTEM_DISK` env 切換）
- Queue：Docker/PaaS 用 Redis、共享主機用 `database` 或 `sync` driver
- SSL：Docker 用 Caddy 或 Traefik 自動簽、共享主機用主機商提供的 Let's Encrypt、PaaS 內建
- Cron：Docker 用 container cron、共享主機用 cPanel cron、PaaS 用平台 scheduler

### 19.4 部署驗收清單（交付前必確認）

- [ ]  首頁可開啟（HTTP 200）
- [ ]  後台可登入
- [ ]  檔案可上傳/下載
- [ ]  Queue job 可執行（若有）
- [ ]  Email 可寄出（若有）
- [ ]  HTTPS 正常
- [ ]  `.env` 的 `APP_DEBUG=false`、`APP_ENV=production`

---

## 20. 報價與工時估算連動

讓 Agent 或你自己在 Step 6 產出施工順序時，能自動算出基準工時與報價區間。

### 20.1 模組基準工時（v0 定案，單位：小時）

| 模組 | 基準工時（hr） | 備註 |
| --- | --- | --- |
| module-auth（後台） | 4 | 只有後台登入 |
| module-auth（含前台會員） | 10 | 含註冊/忘記密碼/會員中心 |
| module-crud-pages | 8 | 每多一個 resource 額外 +2hr |
| module-file-upload | 3 |  |
| module-export-csv | 2 |  |
| module-form | 4 | 固定表單 |
| module-notification-email | 3 |  |
| module-seo-basic | 3 |  |
| module-tracking-slots | 2 |  |
| module-rbac-basic | 8 |  |
| module-message-log | 4 |  |
| module-notification-line | 4 |  |
| module-workflow-basic | 6 |  |
| module-form-builder | 12 |  |
| module-i18n | 8 | 含前後台切換 + 語系檔結構 |
| module-content | 6 | 文章CRUD + 編輯器 + 分類 |
| module-commerce | 24 | 含購物車、商品規格、單一金流串接 |
| module-booking | 16 | 含防衝堂/服務提供者/取消政策 |
| module-invoice | 6 | 串接綠界或藍新電子發票 |
| module-import-csv | 6 | 含欄位對應預覽 + 錯誤處理 |
| module-dashboard | 6 | 統計卡片 + 圖表元件 |
| module-settings | 4 | key-value 設定 + Inertia shared |
| module-audit-log | 4 | Model Observer 自動記錄 |
| module-notification-inapp | 4 | 鈴鐺 + 未讀數 + 下拉列表 |
| module-faq | 3 | 手風琴 UI + 拖曳排序 |
| UI template 套版 | 6 | 基礎套版，客製頁面另計 |
| Adapter（對接客戶 API） | 8～16 | 依 API 複雜度 |
| 客製頁面（每頁） | 2～4 | 簡單頁 2hr、複雜頁 4hr |
| 部署 + 上線 | 3 | Docker 預設；共享主機 +2hr |

### 20.2 報價公式（建議）

- **基礎報價** = 總工時 × 時薪
- **建議時薪區間**（台灣市場 2024～2026 參考）：
    - 初期建立口碑：NT$800～1,200/hr
    - 穩定接案期：NT$1,200～1,800/hr
    - 高價值專案：NT$1,800～2,500/hr
- **額外加成**：
    - 急件（< 2 週交付）：+30%
    - 假日/夜間趕工：+20%
    - 維護合約（月費）：建議報總價的 10～15%/月

### 20.3 Agent Step 6 自動估算格式（新增）

Agent 在輸出 Step 6 施工順序時，必須額外輸出：

- 模組工時加總：X hr
- 客製頁面工時：Y hr
- Adapter 工時：Z hr
- 部署工時：W hr
- **總工時**：X + Y + Z + W = N hr
- **報價區間**：NT$ (N × 800) ～ NT$ (N × 1,800)

### 20.4 交付包快速報價參考

| 交付包 | 基準工時 | 報價區間（NT$） |
| --- | --- | --- |
| Marketing Site | 18～24 hr | 14,400～43,200 |
| Admin CRUD | 23～30 hr | 18,400～54,000 |
| Automation | 35～45 hr | 28,000～81,000 |
| Member Portal | 27～35 hr | 21,600～63,000 |
| 混合（Admin + Member） | 40～55 hr | 32,000～99,000 |
| 品牌電商（E-commerce） | 60～80 hr | 48,000～144,000 |
| 預約服務（Booking） | 45～60 hr | 36,000～108,000 |
| 官網 + 文章 + 後台 | 35～45 hr | 28,000～81,000 |
| 電商 + 發票（完整） | 70～90 hr | 56,000～162,000 |

---

## 21. 多語系（i18n）整合策略

台灣案子常見中英雙語需求，v0 定案如下。

### 21.1 適用場景

- 官網需要中英切換（Marketing）
- 後台需要支援英文介面（外商客戶）
- 會員前台需要多語（跨國服務）

### 21.2 技術方案

- **前端**：使用對應生態的 i18n 方案，語系檔放 `lang/{locale}/*.json`
- 🛠️ 實作註解：React 用 react-intl / next-intl；Vue 用 vue-i18n；Svelte 用 svelte-i18n
- **後端**：使用框架內建的 i18n 機制
- 🛠️ 實作註解：Laravel 用內建 lang；Django 用 gettext；Rails 用 i18n gem；Next.js 用 next-intl
- **路由切換**：
    - 前台：URL prefix 模式 `/en/about`、`/zh-TW/about`（SEO 友善）
    - 後台：session/cookie 切換（不影響 URL 結構）
- **資料庫多語欄位**（可選）：JSON 欄位 `{ "zh-TW": "...", "en": "..." }`，用 ORM accessor 自動取當前語系

### 21.3 模組整合規則

- `module-seo-basic`：SEO meta 必須支援 per-locale 設定
- `module-form`：表單欄位 label 支援多語
- `module-notification-email`：信件模板支援多語版本
- `module-crud-pages`：後台 resource 的可翻譯欄位在 manifest 中標記 `translatable: true`

### 21.4 i18n 不做的事（v0 邊界）

- 不做 RTL（從右到左）語系支援
- 不做自動翻譯（可用 AI API 輔助但不內建）
- 不做 per-user locale 偏好儲存（v0 統一用 URL/session）

---

## 22. 全域命名與資料模型標準（AI 必須遵守）

這一章定義所有模組共用的 naming 與 schema 規則；若模組自己的規格未特別覆蓋，全部遵守本章。

### 22.1 共用欄位命名

所有主要資料表預設包含：

- `id`：主鍵（bigint 或 uuid，整個 repo 只能擇一，不可混用）
- `status`：狀態欄位（若該資源有流程）
- `created_at`
- `updated_at`
- `deleted_at`（若支援軟刪除）
- `created_by` / `updated_by`（後台可追蹤者建議加上）

### 22.2 命名規則

- DB / 後端：snake_case
- 前端 JS/TS：camelCase
- API path：kebab-case 或 resource plural，一個 repo 內固定一種；v0 預設用 plural resource path（例如 `/api/orders`）
- 狀態值：snake_case（例如 `pending_payment`、`in_progress`）
- 權限點：`resource:action`

### 22.3 金額、數量、時間

- 金額一律以**最小貨幣單位 integer** 儲存（TWD 以元為整數，不用 float）
- 數量欄位用 integer
- 時間儲存一律用 UTC；畫面顯示轉成 Asia/Taipei
- 日期範圍欄位統一用 `start_at` / `end_at`

### 22.4 通用欄位建議

不同資源依需要可加：

- `name`：名稱
- `title`：標題（內容型資料優先）
- `slug`：SEO path / 唯一路徑
- `code`：內部代碼 / 訂單編號 / 發票編號
- `sort`：排序
- `is_active`：是否啟用
- `published_at`：發布時間

### 22.5 地址與聯絡資料

- 手機：原始值存 `phone_raw`，標準化格式存 `phone_e164`（若有國碼需求）
- 地址：最少拆成 `recipient_name`、`recipient_phone`、`postal_code`、`city`、`district`、`address_line`
- 統編：`tax_id`

### 22.6 檔案欄位

- 單檔：`file_id` 或 `avatar_file_id`
- 多檔：關聯表，不直接存逗號字串
- 圖片 alt：`image_alt`

---

## 23. 狀態機標準（State Machines）

凡是有流程的模組，一律使用明確狀態機；不可自由發明 transition。

### 23.1 訂單（Order）狀態

- `draft`
- `pending_payment`
- `paid`
- `processing`
- `shipped`
- `completed`
- `cancelled`
- `refunded`

合法 transition：

- `draft -> pending_payment`
- `pending_payment -> paid | cancelled`
- `paid -> processing | refunded | cancelled`（`paid -> cancelled` 條件：尚未進入 processing 且已全額退款）
- `processing -> shipped | refunded`
- `shipped -> completed | refunded`
- `completed -> refunded`（條件：保固/鑑賞期內，需人工核可）

終態（terminal states，進入後不可再轉移）：`completed`、`cancelled`、`refunded`

### 23.2 預約（Booking）狀態

- `pending`
- `confirmed`
- `checked_in`
- `completed`
- `cancelled`
- `no_show`

合法 transition：

- `pending -> confirmed | cancelled`
- `confirmed -> checked_in | cancelled | no_show`
- `checked_in -> completed`

終態：`completed`、`cancelled`、`no_show`

### 23.3 發票（Invoice）狀態

- `pending_issue`
- `issued`
- `voided`
- `allowance_created`

合法 transition：

- `pending_issue -> issued`
- `issued -> voided | allowance_created`

終態：`voided`、`allowance_created`（作廢與折讓後不可再轉移）

### 23.4 工作流（Workflow）狀態

- 各案可自定義，但必須在 resource manifest 中明確列出：
    - state list
    - initial state
    - allowed transitions
    - 每個 transition 的 label / 權限點 / 是否需確認

---

## 24. 事件流標準（Event Bus / Side Effects）

模組之間不得直接寫死耦合；一律透過 event 名稱與 payload 溝通。

### 24.1 事件命名

- 格式：`resource.action.past_tense`
- 例如：
    - `order.created`
    - `order.paid`
    - `booking.created`
    - `booking.cancelled`
    - `invoice.issued`
    - `user.registered`

### 24.2 標準事件流程

#### 付款成功

1. `payment.succeeded`
2. 更新 order 為 `paid`
3. 發出 `order.paid`
4. 建立 audit log
5. 發送 email / LINE / in-app notification
6. 若啟用電子發票，建立 `invoice.pending_issue` 並開立

#### 預約建立

1. `booking.created`
2. 重新計算 availability
3. 發送 email / LINE / in-app notification
4. 建立 audit log

#### 資料異動

1. `resource.created|updated|deleted`
2. 建立 audit log
3. 若該資源有通知需求，派送通知

### 24.3 事件處理原則

- 所有 webhook / callback handler 必須 idempotent
- 事件 listener 失敗時走 queue retry
- 可重試的 side effects：發信、LINE、站內通知、發票同步
- 不可重複建立的主資料：order、booking、invoice

---

## 25. 權限矩陣標準（RBAC Permission Map）

每個模組都要輸出標準 permission keys，不可自行命名。

### 25.1 通用 action

- `view`
- `create`
- `update`
- `delete`
- `export`
- `import`
- `approve`
- `cancel`
- `retry`
- `manage`

### 25.2 模組預設權限點

- `users:view` / `users:create` / `users:update` / `users:delete`
- `orders:view` / `orders:update` / `orders:cancel` / `orders:refund`
- `bookings:view` / `bookings:update` / `bookings:cancel` / `bookings:approve`
- `invoices:view` / `invoices:void` / `invoices:allowance`
- `settings:view` / `settings:update`
- `audit_log:view`
- `dashboard:view`
- `forms:view` / `forms:create` / `forms:update` / `forms:delete`
- `message_log:view` / `message_log:retry`

### 25.3 角色建議

- `super_admin`
- `admin`
- `operator`
- `editor`
- `support`
- `member`

每個案子可裁切角色，但權限點命名不可變。

---

## 26. UI / 設計系統標準（生成一致性）

AI 產頁面時必須遵守一致的 UI skeleton，不可每案都換一套邏輯。

### 26.1 後台頁面標準結構

- 頁首：title + breadcrumb + 主要操作按鈕
- 篩選列：search / filters / date range / actions
- 內容區：table 或 cards
- 底部：pagination

### 26.2 Table 標準

- 支援 search、sort、filter、bulk select、pagination
- 每列操作固定放右側 actions menu
- 空狀態：顯示 icon + 說明 + CTA
- 載入狀態：skeleton rows

### 26.3 Form 標準

- 欄位順序：基本資訊 → 進階設定 → SEO / 通知 / 其他
- 驗證錯誤顯示在欄位下方
- 儲存列固定：`儲存` / `儲存並返回` / `取消`
- 危險操作（刪除 / 作廢 / 退款）一律需 confirm dialog

### 26.4 Dashboard 標準

- 第一列：4 個 stat cards 以內
- 第二列：1~2 個 chart
- 第三列：recent activity / pending items

### 26.5 前台標準

- header / footer / CTA 區塊位置固定
- contact form、newsletter、social links 使用共用 component
- SEO head、tracking slots、site settings 必須全域注入

---

## 27. 非功能需求標準（NFR）

所有交付包都必須符合以下最低標準。

### 27.1 安全性

- 密碼至少 8 碼；可設定更嚴格規則
- 登入 / 忘記密碼 / OAuth callback 需 rate limit
- 金流 webhook / 第三方 callback 必須驗簽
- 後台操作需 CSRF 保護

### 27.2 效能

- 列表 API 預設 `per_page` 上限 100
- 報表/匯出走 queue 或 streaming，不可阻塞一般請求
- 圖片上傳需做尺寸/容量限制與壓縮（若適用）

### 27.3 檔案

- 預設單檔上限 10MB；圖片/影片專案可在 module spec 中覆蓋
- 禁止執行型檔案直接上傳至公開目錄

### 27.4 Queue / Retry

- queue job 預設 retry 3 次
- timeout 依 job 類型設定，但需在 README 寫清楚
- 所有失敗 job 必須可追蹤

### 27.5 Backup / Log / 個資

- DB 至少每日備份一次（production）
- log 預設保留 30 天
- 個資刪除需支援 anonymize 或 hard delete 策略（二擇一，案子內固定）

### 27.6 監控

- production 至少監控：HTTP 500、queue failure、payment callback failure、mail failure

---

## 28. 模組化架構設計（Module Architecture）

本章定義模組倉庫、Stack Adapter、Assembler Skill 的完整架構。AI 實作時必須按照本章結構產出模組。

### 28.1 三層架構總覽

1. **Universal Module Contract**（本規格書第 1～27 章）：技術棧無關的規格、REST Contract、狀態機、事件流、權限矩陣、UI 骨架
2. **Stack Adapter**（每個技術棧寫一次）：把 Universal Contract 翻譯成特定框架的註冊方式
3. **Module Implementations**（每個模組 × 每個技術棧）：實際的程式碼

### 28.2 模組倉庫結構（Module Registry）

所有模組集中存放，每個模組一個資料夾，內含唯一規格 + 多個技術棧實作版本：

```
module-registry/
├── core-kernel/              ← 每個專案的底座
├── stack-adapters/            ← 每個技術棧的轉接層
│   ├── laravel-inertia-react/
│   ├── nextjs/
│   ├── nuxt/
│   ├── django-react/
│   └── rails-react/
├── templates/                ← UI 模板
│   ├── marketing-landing/
│   ├── marketing-corporate/
│   ├── admin-sidebar-classic/
│   ├── admin-minimal-topnav/
│   └── member-portal/
└── modules/                  ← 23 個模組
    ├── module-auth/
    │   ├── spec.md            ← 唯一規格（引用本規格書第 7 章）
    │   ├── module.json        ← 模組描述檔
    │   ├── laravel-inertia-react/
    │   ├── nextjs/
    │   ├── nuxt/
    │   └── django-react/
    ├── module-commerce/
    │   ├── spec.md
    │   ├── module.json
    │   ├── laravel-inertia-react/
    │   └── ...
    └── ...（23 個模組）
```

### 28.3 模組描述檔（module.json）

每個模組必須有一份 `module.json`，宣告自己的能力與依賴。以下為不同類型模組的標準範例：

**範例一：業務型模組（module-commerce）**

```
{
  "name": "module-commerce",
  "version": "1.0.0",
  "description": "購物車、商品管理、結帳、金流串接",
  "depends": ["module-auth", "module-crud-pages", "module-file-upload"],
  "optional": ["module-invoice", "module-notification-email", "module-notification-line"],
  "provides": {
    "routes": {
      "admin": ["/admin/products", "/admin/orders", "/admin/promo-codes"],
      "frontend": ["/products", "/cart", "/checkout"],
      "api": ["/api/cart", "/api/checkout", "/api/payments/callback"]
    },
    "migrations": ["products", "product_variants", "carts", "cart_items", "orders", "order_items", "promo_codes"],
    "permissions": ["products:view", "products:create", "products:update", "products:delete", "orders:view", "orders:update", "orders:cancel", "orders:refund", "promo_codes:manage"],
    "events": {
      "emits": ["order.created", "order.paid", "order.shipped", "order.completed", "order.cancelled", "order.refunded"],
      "listens": ["payment.succeeded"]
    },
    "states": {
      "order": {
        "values": ["draft", "pending_payment", "paid", "processing", "shipped", "completed", "cancelled", "refunded"],
        "transitions": {
          "draft": ["pending_payment"],
          "pending_payment": ["paid", "cancelled"],
          "paid": ["processing", "refunded", "cancelled"],
          "processing": ["shipped", "refunded"],
          "shipped": ["completed", "refunded"],
          "completed": ["refunded"]
        }
      }
    },
    "navigation": {
      "admin": [
        { "label": "商品管理", "icon": "package", "path": "/admin/products", "permission": "products:view" },
        { "label": "訂單管理", "icon": "shopping-cart", "path": "/admin/orders", "permission": "orders:view" },
        { "label": "折扣碼", "icon": "tag", "path": "/admin/promo-codes", "permission": "promo_codes:manage" }
      ]
    },
    "dashboard_cards": [
      { "key": "today_orders", "label": "今日訂單", "type": "stat" },
      { "key": "today_revenue", "label": "今日營收", "type": "stat" }
    ],
    "config": {
      "payment_providers": ["ecpay"],
      "shipping_mode": "fixed_fee",
      "free_shipping_threshold": 1000
    }
  }
}
```

**範例二：基礎型模組（module-auth）**

```jsx
{
  "name": "module-auth",
  "version": "1.0.0",
  "description": "提供使用者認證、註冊、登入、忘記密碼與 OAuth 功能",
  "depends": [],
  "optional": ["module-notification-email"],
  "provides": {
    "routes": {
      "admin": ["/admin/login"],
      "frontend": ["/login", "/register", "/forgot-password", "/reset-password", "/member/*"],
      "api": ["/api/auth/*"]
    },
    "migrations": ["users", "social_accounts", "password_reset_tokens"],
    "permissions": ["users:view", "users:create", "users:update", "users:delete"],
    "events": {
      "emits": ["user.registered", "user.logged_in", "user.password_reset", "user.profile_updated"],
      "listens": []
    },
    "navigation": {
      "admin": [
        { "label": "使用者管理", "icon": "users", "path": "/admin/users", "permission": "users:view" }
      ]
    },
    "config": {
      "allow_registration": true,
      "require_email_verification": false,
      "oauth_providers": ["google", "line"]
    }
  }
}
```

**範例三：系統型模組（module-workflow-basic）**

```jsx
{
  "name": "module-workflow-basic",
  "version": "1.0.0",
  "description": "為任何資源提供狀態機與轉換紀錄",
  "depends": ["module-auth"],
  "optional": ["module-audit-log", "module-notification-inapp"],
  "provides": {
    "routes": {
      "admin": [],
      "frontend": [],
      "api": ["/api/:resourceKey/:id/transition*", "/api/:resourceKey/:id/history"]
    },
    "migrations": ["workflow_transition_histories"],
    "permissions": [],
    "events": {
      "emits": ["workflow.transitioned", "resource.status_changed"],
      "listens": []
    },
    "config": {}
  }
}
```

關鍵欄位說明：

- `depends`：必要依賴，沒裝就無法運作（組裝時自動檢查並補齊）
- `optional`：可選依賴，有裝就啟用額外功能（例如有 invoice 就自動開發票，沒有就跳過）
- `provides.events`：宣告發出與監聽的事件，用於模組間解耦通訊
- `provides.states`：宣告狀態機，確保實作與規格一致
- `provides.navigation`：自動註冊到後台 sidebar
- `provides.dashboard_cards`：自動註冊到儀表板

### 28.4 單一模組內部結構（每個技術棧實作版本）

每個技術棧的實作版本必須統一結構：

```
module-commerce/laravel-inertia-react/
├── backend/
│   ├── routes/              ← API routes
│   ├── models/              ← Eloquent models
│   ├── migrations/          ← DB migrations
│   ├── controllers/         ← API controllers
│   ├── services/            ← 業務邏輯
│   ├── events/              ← event classes
│   ├── listeners/           ← event listeners
│   ├── jobs/                ← queue jobs
│   ├── policies/            ← 權限 policies
│   └── config/              ← module config
├── frontend/
│   ├── pages/
│   │   ├── admin/           ← 後台頁面
│   │   └── frontend/        ← 前台頁面
│   ├── components/          ← 模組專用元件
│   └── hooks/               ← 模組專用 hooks
├── tests/
│   └── smoke/               ← smoke tests
└── register.ts              ← 自我註冊入口
```

### 28.5 Stack Adapter 與 `register.ts` 介面標準

Stack Adapter 負責把 `module.json` 的宣告翻譯成特定框架的註冊方式。每個技術棧只需寫一次 adapter，所有模組共用。

為了保證 AI 在不同模組、不同技術棧下生成的介面一致，每個模組的 `register.ts` **必須** export 以下標準介面（以 TypeScript 為例），交由 Stack Adapter 呼叫：

```tsx
// core-kernel/contracts/ModuleRegistration.ts
export interface ModuleRegistration {
  /** 模組名稱，必須與 module.json 一致 */
  name: string;

  /** 註冊 API 與前端路由 */
  registerRoutes: (router: any) => void;

  /** 註冊資料庫遷移與 Schema */
  registerMigrations: (migrator: any) => void;

  /** 註冊事件發聽器與訂閱者 */
  registerEvents: (eventBus: any) => void;

  /** 註冊 RBAC 權限點與 Policies */
  registerPermissions: (gate: any) => void;

  /** 註冊後台左側選單項目 */
  registerNavigation: () => Array<{
    label: string;
    icon: string;
    path: string;
    permission?: string;
    parent?: string;
  }>;

  /** 註冊儀表板卡片與圖表 */
  registerDashboardCards?: () => Array<{
    key: string;
    label: string;
    type: "stat" | "chart" | "list";
    endpoint: string;
    priority?: number;
  }>;

  /** 合併模組設定至全域設定 */
  registerConfig?: () => Record<string, any>;
}
```

各技術棧實作範例（Adapter 負責呼叫上述方法）：

| Interface | Laravel | Next.js | Django |
| --- | --- | --- | --- |
| registerRoutes | routes/api.php | app/api/ route handlers | [urls.py](http://urls.py) |
| registerMigrations | database/migrations/ | Prisma schema | [models.py](http://models.py)  • migrations |
| registerEvents | EventServiceProvider | EventEmitter | Django signals |
| registerPermissions | Gate definitions | middleware | permission classes |
| registerNavigation | Inertia shared data | layout context/provider | template context |
| registerConfig | config/*.php | .env + config | [settings.py](http://settings.py) |

### 28.6 Core Kernel（每個專案的底座）

Core Kernel 是每個專案都有的底座，不算「模組」，而是模組賴以存在的地基。

Core Kernel 只做 4 件事：

1. **ModuleInterface**：定義每個模組必須實作的合約
2. **ModuleRegistry**：自動掃描已安裝模組，解析依賴順序，執行註冊
3. **共用基礎設施**：REST contract 格式、error format、pagination、auth guard、event dispatcher
4. **UI 骨架元件**：table、form、layout、dashboard shell、sidebar、notification bell

Core Kernel 也有技術棧實作版本，但它提供的是標準 interface，模組永遠只依賴 interface，不直接 import 其他模組的實作。

### 28.7 模組間通訊規則（嚴格執行）

模組之間**只允許 3 種通訊方式**，不得繞過：

**1. Events（非同步解耦）**

- 模組 A 發出 event，模組 B 監聽並反應
- 若 B 沒裝，event 無人接，不報錯
- 範例：commerce 發 `order.paid` → invoice 監聽並自動開發票

**2. Core Contracts（同步依賴）**

- 模組需要其他能力時，透過 Core Kernel 提供的 interface 取用
- 範例：commerce 需要確認登入狀態 → 透過 `AuthContract.getCurrentUser()`
- 模組永遠只依賴 interface，不直接 import 其他模組的實作

**3. Config 擴展點（UI 注入）**

- 模組向 sidebar、dashboard、settings 等「插槽」註冊自己的內容
- 範例：commerce 註冊「商品管理」到 sidebar，註冊「今日訂單」到 dashboard

### 28.8 模組衝突與合併規則

當多個模組同時依賴或影響相同系統資源時，Assembler 必須依循以下規則處理衝突：

1. **設定與環境變數 (Config / Env)**：
    - `project.config.json` 的 `config_overrides` 優先級最高，覆蓋所有模組設定。
    - `module.json` 內的 default config 僅在專案無指定時生效。
2. **選單排序 (Navigation)**：
    - Core Kernel 預留固定插槽（如 `ecommerce_slot`, `content_slot`, `system_slot`）。
    - 各模組在 `registerNavigation()` 指定所屬 slot，組裝器依字串字母排序。
3. **同類模組互斥 (Exclusivity)**：
    - 若 `module.json` 定義了 `conflicts: ["module-xxx"]`（例如兩種不同的 Auth），組裝時若發現衝突則直接中斷並報錯。
4. **儀表板卡片 (Dashboard Cards)**：
    - 各模組註冊卡片時帶有 `priority` 權重（如 1~100），Core Dashboard 由高至低自動排版。

### 28.9 Assembler Skill（AI Agent 組裝器）

組裝不用 CLI，用 AI Skill。每次接案時，Agent 執行以下流程：

**輸入：** 客戶需求 + 本規格書

**執行步驟：**

1. 讀取本規格書第 1～28 章
2. 執行 Step 0～6（本規格書第 2 章，含人工確認點）判斷交付包、技術棧、模組清單
3. **衍突預檢（Pre-flight Check）**：在拉取模組前先執行以下檢查，任一失敗則中斷並報告原因：
    - ✅ `module.json` JSON Schema 驗證（確保結構正確、必填欄位存在）
    - ✅ 依賴解析：所有 `depends` 模組都存在於倉庫且有對應技術棧實作
    - ✅ 衝突檢測：檢查所有模組的 `conflicts` 欄位，若有互斥模組同時存在則報錯
    - ✅ Config 重複檢測：若多個模組定義同一個 config key 且值不同，報告警告（依 28.8 規則解決）
    - ✅ Route 衝突檢測：檢查所有模組的 routes 是否有重複 path
    - ✅ 台灣在地檢測：若包含 module-commerce 且專案地區為 TW，自動提醒是否需要 module-invoice
4. 從模組倉庫拉取對應技術棧的模組實作
5. 解析所有 `module.json` 的 `depends`，自動補齊缺少的依賴
6. 透過 Stack Adapter 執行所有模組的註冊（routes、migrations、events、permissions、navigation、dashboard、config）
7. 套用 UI template，合併所有模組的前端頁面進 router
8. 產生 `.env.example`，列出所有需要的環境變數
9. 產生一鍵啟動腳本 `scripts/demo.sh`（自動 docker compose up + seed + 開网址）
10. 跑 smoke tests 確認所有模組正常運作
11. 處理客製化需求（換 Logo、調色、改文案、設定金流 key 等）

**輸出：** 一個可直接啟動的完整專案

### 28.10 專案組裝配置檔（project.config.json）

每個新專案用一份 `project.config.json` 描述組裝需求：

```
{
  "name": "client-xyz-ecommerce",
  "stack": "laravel-inertia-react",
  "template": "marketing-landing",
  "modules": [
    "module-auth",
    "module-crud-pages",
    "module-file-upload",
    "module-seo-basic",
    "module-commerce",
    "module-invoice",
    "module-settings",
    "module-dashboard",
    "module-audit-log"
  ],
  "config_overrides": {
    "module-commerce": {
      "payment_providers": ["ecpay", "linepay"],
      "shipping_mode": "fixed_fee",
      "free_shipping_threshold": 1000
    },
    "module-invoice": {
      "provider": "ecpay"
    }
  }
}
```

Assembler Skill 可以自動產生這份檔案（根據 Step 0～6 的判斷結果），也可以由你手動編寫。

### 28.11 實作優先順序

以下為建議的實作順序，但**每一步都必須是完整交付**，不接受半成品：

1. 完成本規格書（已完成）
2. 選定第一個技術棧，實作 Core Kernel + Stack Adapter
3. 實作 23 個模組的完整實作版本（包含 smoke tests）
4. 實作 5 套 UI templates
5. 實作 Assembler Skill
6. 用 8 個 Demo 驗收
7. 重複步驟 2～6 新增其他技術棧

---

## 29. 台灣在地化標準（TW Localization）

台灣接案有特殊法規與商業態系需求，以下規則為強制標準。

### 29.1 個資法過度層

- 所有會員資料的別除策略必須在專案初始化時選擇（擇一不變）：
    - `anonymize`：個資欄位替換為 hash / 「已刪除」，保留 record 供統計
    - `hard_delete`：完全刪除 record + 所有關聯檔案
- 個資刪除 API：`DELETE /api/users/:id/personal-data`，執行前需 confirm + 密碼驗證
- 個資匯出 API：`GET /api/users/:id/export-personal-data`，回傳使用者所有個人資料的 JSON 檔

### 29.2 電子發票合規標準

- module-invoice 的實作必須符合財政部電子發票規範：
    - 作廢時限：開立後 7 天內可作廢（超過則只能折讓）
    - 折讓金額：不得超過原始發票金額
    - 載具類型：必須支援「手機條碼」、「自然人憑證」、「統一編號」、「捐贈碼」
    - 捐贈碼清單必須可更新（從財政部提供的清單）
    - 開立失敗時必須有 retry 機制，不得静默失敗

### 29.3 金流串接標準

- 支援的金流服務：綠界科技（ECPay）、藍新科技（NewebPay）、LINE Pay
- 所有金流 callback 必須：
    - 驗笾（CheckMacValue 或對應簽名機制）
    - idempotent（同一筆通知重複回呼不得重複建立訂單 / 發票）
    - 記錄 raw request + raw response 至 payment_logs

### 29.4 LINE 通知標準

- LINE Messaging API push message 每月免費額度有限；module-notification-line 必須：
    - 記錄每月發送量，接近上限時發出警告
    - 提供「蓄池模式」：非緊急通知可排入佇列，緊急通知優先發送

---

## 30. 測試策略強化

### 30.1 module.json JSON Schema 驗證

- 模組倉庫必須提供 `schemas/module.schema.json`，用於驗證所有 `module.json` 的結構正確性
- CI 必須包含步驟：對所有模組的 `module.json` 執行 JSON Schema 驗證，任一不符則失敗
- 必驗欄位：`name`, `version`, `description`, `depends`, `provides`
- `provides` 內必驗：`routes`, `migrations`, `permissions`, `events`

### 30.2 Smoke Test 依賴檢查

- 每個模組的 smoke test 第 0 步（在所有其他測試之前）必須執行：
    - 檢查 `module.json` 的所有 `depends` 模組是否已載入
    - 檢查 `depends` 模組的 DB tables 是否已存在
    - 若任一依賴缺失，全部 skip 並報告 `DEPENDENCY_MISSING: module-xxx`

### 30.3 一鍵啟動腳本（Demo Scripts）

每個交付包與 Demo 必須提供對應的一鍵啟動腳本：

```
scripts/
├── demo-admin-crud.sh
├── demo-marketing.sh
├── demo-automation.sh
├── demo-member-portal.sh
├── demo-ecommerce.sh
├── demo-booking.sh
├── demo-content.sh
└── demo-admin-ops.sh
```

每個腳本必須包含：

1. docker compose up -d（或對應技術棧的啟動指令）
2. 執行 DB migration + seed 測試資料
3. 輸出测試帳號密碼與網址
4. 自動開啟瀏覽器（可選）

---

## 31. Agent 生成守則（最終版）

這份規格書提供完整邊界；Agent 產出任何專案時，必須依序遵守：

1. 先套用第 1～5 章決定交付包、modules、REST contract
2. 再套用第 22～27 章的全域標準
3. 若模組規格與全域標準衝突：
    - 以**模組的明確規格**優先
    - 但不得違反全域安全性與命名規則
4. 不得省略：
    - 狀態機
    - 權限點
    - 事件流
    - Smoke tests
    - README 驗收點
5. 生成模組時必須同時產出：
    - 完整的 `module.json`（符合第 28.3 章的多種範例格式）
    - 完整的 `register.ts`（自我註冊入口，符合 28.5 章 `ModuleRegistration` 介面）
    - 完整的 smoke tests
6. 模組間通訊只允許 events + contracts + config 擴展點，不得直接 import 其他模組
7. 若需求超出本文件：Agent 必須先標記「超出規格邊界」，不得自行腦補新增複雜流程

---


---

## 32. Functional Requirement 索引（AI 可引用編號）

### 32.1 REST Contract（Ch.4）
- FR-REST-001：List request 必須使用 `GET /api/:resourceKey?page=&per_page=&sort=&q=&filter[field]=value` 介面格式（來源：Ch.4.1）
- FR-REST-002：List response 必須回傳 `items`、`page`、`per_page`、`total` 四個欄位（來源：Ch.4.1）
- FR-REST-003：Validation error 必須使用 HTTP `422`，且 payload 含 `errors.{field}[]`（來源：Ch.4.2）
- FR-REST-004：General error 必須使用 HTTP `4xx/5xx`，且 payload 含 `code`、`message`、`request_id`（來源：Ch.4.2）
- FR-REST-005：Auth contract 必須提供 `POST /auth/login`（來源：Ch.4.3）
- FR-REST-006：Auth contract 必須提供 `POST /auth/logout`（來源：Ch.4.3）
- FR-REST-007：Auth contract 必須提供 `GET /auth/me`（來源：Ch.4.3）
- FR-REST-008：File contract 必須提供 `POST /files`，並回傳 `id`、`url`、`mime`、`size`、`original_name`、`meta`（來源：Ch.4.4）
- FR-REST-009：Cart contract 必須提供 `GET /api/cart`，並回傳購物車 `items`、`total`、`discount`、`shipping_fee`（來源：Ch.4.5）
- FR-REST-010：Cart contract 必須提供 `POST /api/cart`，接受 `product_id`、`variant_id?`、`qty`，並回傳更新後 cart（來源：Ch.4.5）
- FR-REST-011：Cart contract 必須提供 `DELETE /api/cart/:itemId`，並回傳更新後 cart（來源：Ch.4.5）
- FR-REST-012：Checkout contract 必須提供 `POST /api/checkout`，接受 `shipping_info`、`promo_code?`、`invoice_type?`、`carrier_id?`，並回傳 `order_id`、`payment_url`（來源：Ch.4.5）
- FR-REST-013：Payment contract 必須提供 `POST /api/payments/callback` 供金流 webhook 回呼（來源：Ch.4.5）
- FR-REST-014：Booking contract 必須提供 `GET /api/services`，並回傳含 `id`、`name`、`duration`、`price`、`provider_ids` 的 `items` 與 `total`（來源：Ch.4.6）
- FR-REST-015：Booking contract 必須提供 `GET /api/availability`，並回傳 `slots[{ start, end, available }]`（來源：Ch.4.6）
- FR-REST-016：Booking contract 必須提供 `POST /api/bookings`，接受 `service_id`、`provider_id?`、`slot_start`、`slot_end`、`contact_info`，並回傳 `booking_id`、`status`（來源：Ch.4.6）
- FR-REST-017：Booking contract 必須提供 `DELETE /api/bookings/:id`，且取消行為需符合取消政策（來源：Ch.4.6）
- FR-REST-018：Settings contract 必須提供 `GET /api/settings`，並回傳 key-value settings object（來源：Ch.4.7）
- FR-REST-019：Settings contract 必須提供 `PUT /api/settings`，接受 key-value body 並回傳更新後 settings object（來源：Ch.4.7）

### 32.2 Adapter（Ch.5）
- FR-ADAPTER-001：Adapter 只可負責 `payload mapping`，不得改寫模組對外契約（來源：Ch.5.1）
- FR-ADAPTER-002：Adapter 只可負責 `error mapping`，尤其欄位驗證錯誤格式轉換（來源：Ch.5.1）
- FR-ADAPTER-003：Adapter 只可負責 `auth handling`，包含 token、cookie、header、refresh 處理（來源：Ch.5.1）
- FR-ADAPTER-004：A 路線整合時，模組輸出契約不得因外部 API 差異而降級（來源：Ch.5.2）
- FR-ADAPTER-005：若客戶 API 不提供 `total`，adapter 必須用 response header 或額外 count endpoint 補齊（來源：Ch.5.2）
- FR-ADAPTER-006：Adapter 任務清單必須明列 token/cookie 來源、refresh 策略與必要 headers（來源：Ch.5.3）
- FR-ADAPTER-007：Adapter 任務清單必須明列分頁模式、`total` 來源與 validation/general error 形狀（來源：Ch.5.3）
- FR-ADAPTER-008：Adapter 任務清單必須明列欄位命名規則、`id`/時間格式與外部狀態對內部狀態字典（來源：Ch.5.3）

### 32.3 module-auth（Ch.7.1）
- FR-AUTH-001：系統必須提供後台登入頁 `GET /admin/login`（來源：Ch.7.1）
- FR-AUTH-002：系統必須提供前台會員登入、註冊、忘記密碼、重設密碼頁（來源：Ch.7.1）
- FR-AUTH-003：系統必須提供會員中心首頁、個人資料編輯頁與修改密碼頁（來源：Ch.7.1）
- FR-AUTH-004：Auth API 必須提供 `login`、`register`、`logout`、`me` 四個端點（來源：Ch.7.1）
- FR-AUTH-005：Auth API 必須提供 `forgot-password`、`reset-password`、`profile`、`password` 四個端點（來源：Ch.7.1）
- FR-AUTH-006：Social Login 必須支援 `Google`、`Facebook`、`LINE Login` 三種 provider（來源：Ch.7.1）
- FR-AUTH-007：OAuth 流程必須提供 `GET /auth/redirect/{provider}` 與 `GET /auth/callback/{provider}`（來源：Ch.7.1）
- FR-AUTH-008：後台必須提供 `/admin/settings/oauth` 以啟用或停用 provider 並設定 client ID/secret（來源：Ch.7.1）
- FR-AUTH-009：Social Login 遇到同 email 帳號時必須自動合併，且會員中心必須可解除綁定（來源：Ch.7.1）
- FR-AUTH-010：模組必須支援後台登入後進入 `/admin/*`、前台完成註冊登入與密碼重設流程，並建立 `users`、`social_accounts`、`password_reset_tokens` 資料表與發出 `user.registered`、`user.logged_in`、`user.password_reset`、`user.profile_updated` 事件（來源：Ch.7.1）
- FR-AUTH-011：密碼儲存必須使用業界標準雜湊演算法（bcrypt / argon2 / scrypt 擇一），禁止明文或可逆加密；密碼長度必須 ≥ 8 字元且需包含英數混合（來源：Ch.27.1）
- FR-AUTH-012：登入、註冊、忘記密碼等端點必須套用 rate limit（預設 5 次/分鐘/IP），超限回傳 `RATE_LIMITED`；連續失敗 10 次必須鎖帳號並回傳 `ACCOUNT_LOCKED`（來源：Ch.27.1、Ch.33.1）
- FR-AUTH-013：模組必須提供 `GET /api/users/:id/export-personal-data` 供會員匯出個資；必須提供 `DELETE /api/users/:id/personal-data` 供會員申請個資刪除（anonymize 或 hard delete 二擇一，案內固定）（來源：Ch.27.5、Ch.29.1）
- FR-AUTH-014：個資刪除與匯出 API 必須要求密碼二次驗證通過後才能執行，並在 audit log 留下紀錄（來源：Ch.29.1）
- FR-AUTH-015：Token 過期必須回傳 `TOKEN_EXPIRED`；token 類型由 core kernel 決定（session / opaque token / JWT 三擇一，不綁定技術棧）（來源：Ch.33.1）

### 32.4 module-crud-pages（Ch.7.2）
- FR-CRUD-001：後台 CRUD 模組必須提供 `GET /admin/resources/:resourceKey` 列表頁（來源：Ch.7.2）
- FR-CRUD-002：後台 CRUD 模組必須提供 `GET /admin/resources/:resourceKey/new` 新增頁（來源：Ch.7.2）
- FR-CRUD-003：後台 CRUD 模組必須提供 `GET /admin/resources/:resourceKey/:id` 詳情頁（來源：Ch.7.2）
- FR-CRUD-004：後台 CRUD 模組必須提供 `GET /admin/resources/:resourceKey/:id/edit` 編輯頁（來源：Ch.7.2）
- FR-CRUD-005：每個 `resourceKey` 必須提供 list、detail、create、update、delete 五種 REST API（來源：Ch.7.2）
- FR-CRUD-006：CRUD 的 list API 必須遵守含 `total` 的統一 List contract（來源：Ch.7.2）
- FR-CRUD-007：新增一份 resource manifest 後，系統必須能生成大多數 CRUD 頁面與行為（來源：Ch.7.2）
- FR-CRUD-008：resource manifest 必須定義 `resourceKey`、`label`、`fields`、`defaultSort`、`perPage`（來源：Ch.7.2）
- FR-CRUD-009：resource manifest 必須為該資源自動產生 `view/create/update/delete` 權限點（來源：Ch.7.2）
- FR-CRUD-010：模組必須發出 `resource.created`、`resource.updated`、`resource.deleted` 事件，且事件需附帶 `resource_type` 與 `resource_id`（來源：Ch.7.2）

### 32.5 module-file-upload（Ch.7.3）
- FR-FILE-001：模組必須提供 `POST /files` multipart 上傳 API（來源：Ch.7.3）
- FR-FILE-002：檔案上傳成功後必須回傳標準 file object（來源：Ch.7.3）
- FR-FILE-003：表單使用檔案欄位時，系統必須可上傳並保存檔案關聯（來源：Ch.7.3）
- FR-FILE-004：模組必須透過 core kernel 的 storage interface 實作，不得綁定單一 storage vendor（來源：Ch.7.3）
- FR-FILE-005：模組必須發出 `file.uploaded` 事件（來源：Ch.7.3）
- FR-FILE-006：模組必須發出 `file.deleted` 事件，並建立 `files` 資料表保存原始檔名、路徑、URL、MIME、大小與 meta（來源：Ch.7.3）

### 32.6 module-export-csv（Ch.7.4）
- FR-EXPORT-001：ListPage 必須提供 Export 按鈕（來源：Ch.7.4）
- FR-EXPORT-002：模組必須提供 `GET /admin/:resourceKey/export` 匯出 API（來源：Ch.7.4）
- FR-EXPORT-003：CSV 匯出結果必須尊重目前列表的 `filter`（來源：Ch.7.4）
- FR-EXPORT-004：CSV 匯出結果必須尊重目前列表的 `sort`（來源：Ch.7.4）
- FR-EXPORT-005：CSV 匯出結果必須尊重目前列表的 `q` 搜尋條件（來源：Ch.7.4）
- FR-EXPORT-006：模組必須能直接查詢資源表完成 CSV 下載，且不依賴額外匯出資料表（來源：Ch.7.4）

### 32.7 module-form（Ch.7.5）
- FR-FORM-001：固定表單模組必須提供 `POST /forms/:formKey/submit` 送出 API（來源：Ch.7.5）
- FR-FORM-002：後台可選功能必須支援 `GET /admin/forms/:formKey/submissions` 查看投稿紀錄（來源：Ch.7.5）
- FR-FORM-003：表單送出後資料必須可成功寫入系統（來源：Ch.7.5）
- FR-FORM-004：啟用 email 通知時，表單送出後必須可觸發寄信（來源：Ch.7.5）
- FR-FORM-005：模組必須可在無登入情境下記錄 `submitted_by` 為 nullable（來源：Ch.7.5）
- FR-FORM-006：模組必須發出 `form.submitted` 事件（來源：Ch.7.5）
- FR-FORM-007：模組必須建立 `form_submissions` 資料表，保存 `form_key`、`data`、`ip`、`user_agent`、`submitted_by`、`created_at`（來源：Ch.7.5）

### 32.8 module-notification-email（Ch.7.6）
- FR-EMAIL-001：Email 模組必須支援透過 SMTP 或 API 發送 email（來源：Ch.7.6）
- FR-EMAIL-002：Email 模組必須支援信件模板（來源：Ch.7.6）
- FR-EMAIL-003：Email 模組必須支援佇列發送（來源：Ch.7.6）
- FR-EMAIL-004：Email 模組必須支援失敗追蹤（來源：Ch.7.6）
- FR-EMAIL-005：模組必須提供 `POST /api/emails/send` 內部呼叫 API（來源：Ch.7.6）
- FR-EMAIL-006：模組必須可由 env 設定 SMTP 連線參數或 API key（來源：Ch.7.6）
- FR-EMAIL-007：每封信必須帶有 `template_key`（來源：Ch.7.6）
- FR-EMAIL-008：信件模板必須放在 `templates/email/{template_key}.html`，且支援變數替換（來源：Ch.7.6）

### 32.9 module-message-log（Ch.7.7）
- FR-MSGLOG-001：後台必須提供 `GET /admin/message-log` 訊息紀錄頁（來源：Ch.7.7）
- FR-MSGLOG-002：系統必須提供 `GET /admin/message-log` 查詢 API（來源：Ch.7.7）
- FR-MSGLOG-003：系統必須提供 `POST /admin/message-log/:id/retry` 重送 API（來源：Ch.7.7）
- FR-MSGLOG-004：模組必須監聽 `email.sent`、`email.failed`、`line.sent`、`line.failed`、`notification_inapp.sent`（來源：Ch.7.7）
- FR-MSGLOG-005：手動重送後必須發出 `message_log.retried` 事件（來源：Ch.7.7）
- FR-MSGLOG-006：模組必須記錄 `channel`、`recipient`、`subject`、`body_preview`、`template_key`、`status`、`error_message`、`retry_count`（來源：Ch.7.7）
- FR-MSGLOG-007：模組必須建立 `message_logs` 資料表，並保存 `related_type`、`related_id`、`sent_at`、`created_at` 以追溯來源（來源：Ch.7.7）

### 32.10 module-notification-line（Ch.7.8）
- FR-LINE-001：LINE 通知模組必須可透過 LINE Messaging API 發送 push message（來源：Ch.7.8）
- FR-LINE-002：模組必須可由 env 設定 LINE Channel Access Token 與 Channel Secret（來源：Ch.7.8）
- FR-LINE-003：模組必須提供 `POST /api/line/send` 內部呼叫 API（來源：Ch.7.8）
- FR-LINE-004：LINE 發送成功與失敗結果都必須可被追蹤或重送（來源：Ch.7.8）
- FR-LINE-005：模組必須發出 `line.sent` 事件（來源：Ch.7.8）
- FR-LINE-006：模組必須發出 `line.failed` 事件（來源：Ch.7.8）
- FR-LINE-007：LINE 使用者綁定資訊必須透過 `users.line_user_id` 由 Auth/OAuth 流程寫入（來源：Ch.7.8）

### 32.11 module-workflow-basic（Ch.7.9）
- FR-WORKFLOW-001：任何啟用 workflow 的資源詳情頁都必須顯示 `Workflow Timeline` 區塊（來源：Ch.7.9）
- FR-WORKFLOW-002：每個可執行 transition 都必須在前端顯示為按鈕或 actions menu item（來源：Ch.7.9）
- FR-WORKFLOW-003：當 transition 設定 `requires_confirm=true` 時，前端必須先顯示 confirm dialog（來源：Ch.7.9）
- FR-WORKFLOW-004：當 transition 設定 `requires_comment=true` 時，使用者必須先輸入 comment 才能送出（來源：Ch.7.9）
- FR-WORKFLOW-005：模組必須提供 `POST /admin/:resourceKey/:id/transition` 以執行狀態轉換（來源：Ch.7.9）
- FR-WORKFLOW-006：模組必須提供 `GET /api/:resourceKey/:id/transitions` 回傳可用 transition 清單與權限需求（來源：Ch.7.9）
- FR-WORKFLOW-007：模組必須提供 `GET /api/:resourceKey/:id/transition-history` 回傳狀態轉換歷史（來源：Ch.7.9）
- FR-WORKFLOW-008：resource manifest 啟用 workflow 時，必須定義 `enabled`、`state_field`、`initial_state`、`transitions`（來源：Ch.7.9）
- FR-WORKFLOW-009：每個 transition 定義必須可宣告 `permission`、`requires_confirm`、`requires_comment`、`guards`、`side_effects`（來源：Ch.7.9）
- FR-WORKFLOW-010：非法 transition 與 guard 失敗都必須回 HTTP `409`，沒權限必須回 HTTP `403`，缺少 comment 必須回 HTTP `422`（來源：Ch.7.9）
- FR-WORKFLOW-011：transition 成功後必須依序寫入 transition history、更新 resource 狀態、再發出事件，且 side effects 不得直接寫死在 controller（來源：Ch.7.9）

### 32.12 module-form-builder（Ch.7.10）
- FR-FORMBLD-001：後台必須提供 `GET /admin/forms` 表單管理頁（來源：Ch.7.10）
- FR-FORMBLD-002：後台必須提供 `GET /admin/forms/:formKey/submissions` 投稿查看頁（來源：Ch.7.10）
- FR-FORMBLD-003：模組必須提供 `/admin/forms` 的 CRUD API（來源：Ch.7.10）
- FR-FORMBLD-004：模組必須持續沿用 `POST /forms/:formKey/submit` 作為公開送出 API（來源：Ch.7.10）
- FR-FORMBLD-005：新增新表單必須只靠配置完成，不得要求改程式碼（來源：Ch.7.10）
- FR-FORMBLD-006：模組必須發出 `form.created` 與 `form.updated` 事件（來源：Ch.7.10）
- FR-FORMBLD-007：模組必須建立 `forms` 資料表，保存 `form_key`、名稱、描述、啟用狀態、redirect URL 與通知收件者（來源：Ch.7.10）
- FR-FORMBLD-008：模組必須建立 `form_fields` 資料表，保存欄位型別、選項、必填、排序與 validation 規則，並可重用 `form_submissions` 保存送出資料（來源：Ch.7.10）

### 32.13 module-rbac-basic（Ch.7.11）
- FR-RBAC-001：後台必須提供角色列表頁 `GET /admin/roles`（來源：Ch.7.11）
- FR-RBAC-002：後台必須提供角色編輯頁 `GET /admin/roles/:id`，且可勾選權限點（來源：Ch.7.11）
- FR-RBAC-003：使用者編輯頁必須提供「角色」欄位（來源：Ch.7.11）
- FR-RBAC-004：系統必須提供 `GET /api/roles`、`POST /api/roles`、`PUT /api/roles/:id`、`DELETE /api/roles/:id`（來源：Ch.7.11）
- FR-RBAC-005：系統必須提供 `GET /api/permissions` 回傳全部可用權限點（來源：Ch.7.11）
- FR-RBAC-006：權限點格式必須統一為 `resource:action`（來源：Ch.7.11）
- FR-RBAC-007：權限檢查必須可透過 `can:permission_key` middleware 或自訂 Gate 執行（來源：Ch.7.11）
- FR-RBAC-008：DoD 必須可驗證「建立角色、勾選權限、指派使用者」後，該使用者只能看到與操作被授權功能（來源：Ch.7.11）
- FR-RBAC-009：模組必須建立 `roles`、`role_permissions`、`user_roles` 三張資料表，並發出 `role.created`、`role.updated`、`role.deleted`、`user.role_assigned` 事件（來源：Ch.7.11）

### 32.14 module-seo-basic（Ch.7.12）
- FR-SEO-001：系統必須為每個前台 route 提供 SEO meta 管理，至少含 `title`、`description`、`og:image`、`canonical`（來源：Ch.7.12）
- FR-SEO-002：後台頁面編輯介面必須出現可展開的 SEO 區塊（來源：Ch.7.12）
- FR-SEO-003：模組必須提供 `GET /api/seo/:routeKey`（來源：Ch.7.12）
- FR-SEO-004：模組必須提供 `PUT /api/seo/:routeKey`（來源：Ch.7.12）
- FR-SEO-005：前端必須提供 `<SeoHead />` component 自動注入 meta tags（來源：Ch.7.12）
- FR-SEO-006：後台更新 SEO 設定後，前台 `<head>` 必須正確輸出 meta tags 與 og tags（來源：Ch.7.12）
- FR-SEO-007：模組必須建立 `seo_meta` 資料表，並支援以 `locale` 欄位存放多語 SEO 版本（來源：Ch.7.12）

### 32.15 module-tracking-slots（Ch.7.13）
- FR-TRACK-001：系統必須允許客戶在不改程式碼的前提下新增或修改追蹤碼（來源：Ch.7.13）
- FR-TRACK-002：後台必須提供 `GET /admin/settings/tracking` 以新增、編輯、刪除追蹤碼片段（來源：Ch.7.13）
- FR-TRACK-003：追蹤碼插入位置必須支援 `head-top`、`head-bottom`、`body-top`、`body-bottom` 四種 slot（來源：Ch.7.13）
- FR-TRACK-004：前端 layout 必須內建四個 tracking slot（來源：Ch.7.13）
- FR-TRACK-005：tracking code 必須透過全域 shared data 注入前端（來源：Ch.7.13）
- FR-TRACK-006：貼入 GA4 measurement ID 後，前台 `<head>` 必須能出現對應 `gtag` script（來源：Ch.7.13）
- FR-TRACK-007：模組必須建立 `tracking_slots` 資料表，保存名稱、slot、程式碼、啟用狀態與排序（來源：Ch.7.13）

### 32.16 module-i18n（Ch.7.14）
- FR-I18N-001：模組必須支援前後台多語系，v0 至少支援繁中與英文（來源：Ch.7.14）
- FR-I18N-002：前端語系檔必須存放於 `lang/{locale}/*.json`（來源：Ch.7.14）
- FR-I18N-003：後端必須使用框架原生 i18n 機制搭配 JSON 語系檔（來源：Ch.7.14）
- FR-I18N-004：語系切換必須支援 URL prefix 模式（例如 `/en/about`）（來源：Ch.7.14）
- FR-I18N-005：後台語系切換建議必須支援 cookie 或 session 模式（來源：Ch.7.14）
- FR-I18N-006：資料層可選擇以 JSON 多語欄位儲存同一欄位的多語內容（來源：Ch.7.14）
- FR-I18N-007：切換語系後，前台與後台 UI 文字都必須同步切換（來源：Ch.7.14）
- FR-I18N-008：模組若採 DB 層多語，必須提供 `translations` 資料表以保存 `translatable_type`、`translatable_id`、`locale`、`field`、`value`（來源：Ch.7.14）

### 32.17 module-content（Ch.7.15）
- FR-CONTENT-001：後台必須提供 `GET /admin/posts` 與 `GET /admin/categories` 內容管理頁（來源：Ch.7.15）
- FR-CONTENT-002：模組必須提供 posts 與 categories 的 CRUD API（來源：Ch.7.15）
- FR-CONTENT-003：文章內容必須支援 `draft`/`published` 等發布狀態（來源：Ch.7.15）
- FR-CONTENT-004：文章內容必須支援 `published_at` 發布時間控制（來源：Ch.7.15）
- FR-CONTENT-005：文章編輯器必須支援 Rich Text Editor（來源：Ch.7.15）
- FR-CONTENT-006：DoD 必須可驗證後台新增圖文文章後，前台可查看列表頁與內容頁（來源：Ch.7.15）
- FR-CONTENT-007：模組必須發出 `post.published` 與 `post.unpublished` 事件（來源：Ch.7.15）
- FR-CONTENT-008：模組必須建立 `posts` 與 `categories` 資料表，支援 slug、封面圖、巢狀分類、精選與排序（來源：Ch.7.15）

### 32.18 module-commerce（Ch.7.16）
- FR-COMMERCE-001：前台必須提供商品列表、商品內頁、購物車、結帳頁與訂單查詢頁（來源：Ch.7.16）
- FR-COMMERCE-002：後台必須提供商品管理、規格管理與訂單管理介面（來源：Ch.7.16）
- FR-COMMERCE-003：Commerce API 必須支援商品 CRUD，且商品需支援 variants、價格與庫存（來源：Ch.7.16）
- FR-COMMERCE-004：Commerce API 必須提供 `POST /api/cart` 與 `POST /api/checkout`（來源：Ch.7.16）
- FR-COMMERCE-005：Commerce 模組必須接收綠界、藍新、LINE Pay 的金流 webhook；處理流程必須（1）驗證簽章，失敗回傳 `WEBHOOK_SIGNATURE_INVALID`；（2）支援 idempotent，同一 `X-Idempotency-Key` 或 provider 交易 ID 重送不得造成重複扣款或狀態覆寫（來源：Ch.7.16、Ch.29.2、Ch.33.2）
- FR-COMMERCE-006：訂單必須支援狀態 transition（來源：Ch.7.16）
- FR-COMMERCE-007：折扣碼模組必須提供 `/api/promo-codes` CRUD，並支援固定折扣、百分比折扣、全單折扣、滿額折（來源：Ch.7.16）
- FR-COMMERCE-008：折扣碼必須支援使用次數上限、有效期限與每人限用次數限制（來源：Ch.7.16）
- FR-COMMERCE-009：物流運費必須支援固定運費與滿額免運（來源：Ch.7.16）
- FR-COMMERCE-010：若啟用超商取貨，系統必須可串接綠界超商地圖 API（來源：Ch.7.16）
- FR-COMMERCE-011：v0 不得實作溫層分流與離島加價計算（來源：Ch.7.16）
- FR-COMMERCE-012：DoD 必須可驗證從選規格、加入購物車、填寫地址、套用折扣碼、測試金流付款到後台出貨的完整流程，並建立商品、購物車、訂單、折扣碼與 payment logs 資料表及發出 `order.*`、`payment.*` 事件（來源：Ch.7.16）

### 32.19 module-booking（Ch.7.17）
- FR-BOOKING-001：前台必須提供服務與時段選擇的日曆 UI 與預約資料填寫頁（來源：Ch.7.17）
- FR-BOOKING-002：後台必須提供服務項目管理與預約/時段管理介面（來源：Ch.7.17）
- FR-BOOKING-003：Booking API 必須提供 `GET /api/services`、`GET /api/availability`、`POST /api/bookings`（來源：Ch.7.17）
- FR-BOOKING-004：可用時段計算必須支援服務時長與前後 buffer 設定（來源：Ch.7.17）
- FR-BOOKING-005：同一服務提供者的重疊時段必須自動排除（來源：Ch.7.17）
- FR-BOOKING-006：系統必須可設定每時段最大接單數（來源：Ch.7.17）
- FR-BOOKING-007：後台必須可管理多位服務提供者，且每位可設定營業時間、休假日與可提供服務（來源：Ch.7.17）
- FR-BOOKING-008：前台必須可選擇指定服務提供者，且此欄位為可選（來源：Ch.7.17）
- FR-BOOKING-009：系統必須可設定取消政策，並允許會員在符合政策時取消或改期（來源：Ch.7.17）
- FR-BOOKING-010：DoD 必須可驗證後台設定服務、提供者與營業時間後，前台能成功預約可用時段且避免重複預約（來源：Ch.7.17）
- FR-BOOKING-011：模組必須建立 `services`、`providers`、`provider_services`、`provider_schedules`、`provider_holidays`、`bookings`、`booking_policies` 資料表，並發出 `booking.created`、`booking.confirmed`、`booking.cancelled`、`booking.completed`、`booking.no_show` 事件（來源：Ch.7.17）

### 32.20 module-invoice（Ch.7.18）
- FR-INVOICE-001：系統必須支援台灣電子發票自動開立（來源：Ch.7.18）
- FR-INVOICE-002：電子發票串接必須支援綠界或藍新電子發票 API（來源：Ch.7.18）
- FR-INVOICE-003：後台必須提供 `GET /admin/invoices` 以查詢、作廢與折讓發票（來源：Ch.7.18）
- FR-INVOICE-004：前台結帳時必須可選擇個人載具、手機條碼、統一編號與捐贈四種發票資訊模式（來源：Ch.7.18）
- FR-INVOICE-005：付款成功後系統必須自動開立電子發票（來源：Ch.7.18）
- FR-INVOICE-006：系統必須提供 `POST /api/invoices/:id/void` 作廢 API（來源：Ch.7.18）
- FR-INVOICE-007：系統必須提供 `POST /api/invoices/:id/allowance` 折讓 API（來源：Ch.7.18）
- FR-INVOICE-008：模組必須監聽 `order.paid` 並發出 `invoice.issued`、`invoice.voided`、`invoice.allowance_created` 事件（來源：Ch.7.18）
- FR-INVOICE-009：模組必須建立 `invoices` 與 `invoice_allowances` 資料表，保存發票號碼、載具資訊、統編、捐贈碼、provider response 與發票狀態（來源：Ch.7.18）
- FR-INVOICE-010：發票串接必須符合財政部電子發票整合服務平台（MIG 4.0）規範，並由綠界/藍新/ezPay 等 provider 代送（來源：Ch.29.2）
- FR-INVOICE-011：統一編號輸入必須通過 checksum 驗證，驗證失敗回傳 `UNIFORM_NUMBER_INVALID`（來源：Ch.29.2、Ch.33.1）
- FR-INVOICE-012：發票作廢僅能在開立當月且 7 天內執行；超過期限必須改走折讓（allowance）流程（來源：Ch.29.2）
- FR-INVOICE-013：開立失敗必須排程補開（每 10 分鐘一次、最多 144 次 = 24 小時），累計失敗後進 DLQ 並通知管理員（來源：Ch.33.3）
- FR-INVOICE-014：模組必須拋出 `INVOICE_ISSUE_FAILED`、`UNIFORM_NUMBER_INVALID`、`INVOICE_ALREADY_ISSUED` 三個業務錯誤碼（來源：Ch.33.1）

### 32.21 module-import-csv（Ch.7.19）
- FR-IMPORT-001：ListPage 必須提供 Import 按鈕（來源：Ch.7.19）
- FR-IMPORT-002：系統必須提供 `POST /admin/:resourceKey/import/preview` 以回傳欄位 mapping 預覽與錯誤提示（來源：Ch.7.19）
- FR-IMPORT-003：系統必須提供 `POST /admin/:resourceKey/import/confirm` 以執行正式匯入（來源：Ch.7.19）
- FR-IMPORT-004：匯入格式必須支援 `CSV` 與 `Excel (.xlsx)`（來源：Ch.7.19）
- FR-IMPORT-005：匯入驗證必須逐行執行（來源：Ch.7.19）
- FR-IMPORT-006：匯入結果必須回傳失敗行與失敗原因，且成功行仍可正常寫入（來源：Ch.7.19）
- FR-IMPORT-007：DoD 必須可驗證上傳、預覽、確認匯入後資料出現在列表，且錯誤行有明確提示（來源：Ch.7.19）
- FR-IMPORT-008：模組必須建立 `import_jobs` 資料表，保存總筆數、成功數、錯誤數、錯誤明細與匯入操作者，並發出 `import.completed`、`import.failed` 事件（來源：Ch.7.19）

### 32.22 module-dashboard（Ch.7.20）
- FR-DASH-001：後台首頁必須為 `GET /admin` 儀表板（來源：Ch.7.20）
- FR-DASH-002：儀表板必須支援 Stat Card 元件（來源：Ch.7.20）
- FR-DASH-003：儀表板必須支援 Chart 元件，且圖表型態至少含折線圖、長條圖、圓餅圖（來源：Ch.7.20）
- FR-DASH-004：儀表板必須支援 Recent Activity 列表（來源：Ch.7.20）
- FR-DASH-005：每個交付包必須可在配置檔定義要顯示的卡片與圖表（來源：Ch.7.20）
- FR-DASH-006：模組必須提供 `GET /api/dashboard/stats` 與 `GET /api/dashboard/charts/:chartKey`（來源：Ch.7.20）
- FR-DASH-007：登入後台後，系統必須能正確顯示卡片與圖表數據，且 dashboard 不建立獨立資料表、只聚合其他模組 API（來源：Ch.7.20）

### 32.23 module-settings（Ch.7.21）
- FR-SETTINGS-001：後台必須提供 `GET /admin/settings`，且 UI 至少分為一般、外觀、社群、金流、通知五個頁籤（來源：Ch.7.21）
- FR-SETTINGS-002：模組必須提供 `GET /api/settings` 取得所有設定（來源：Ch.7.21）
- FR-SETTINGS-003：模組必須提供 `PUT /api/settings` 批次更新設定（來源：Ch.7.21）
- FR-SETTINGS-004：預設設定項必須包含網站名稱、副標題、Logo、Favicon 與聯絡資訊（來源：Ch.7.21）
- FR-SETTINGS-005：預設設定項必須包含 Facebook、Instagram、LINE、YouTube 連結（來源：Ch.7.21）
- FR-SETTINGS-006：預設設定項必須包含主色與可選的深色模式開關（來源：Ch.7.21）
- FR-SETTINGS-007：前台所有頁面必須可透過全域 shared data 直接取得 site name、logo 與 social links（來源：Ch.7.21）
- FR-SETTINGS-008：後台修改網站名稱與 Logo 後，前台必須立即反映，且模組需建立 `settings` 資料表並發出 `settings.updated` 事件（來源：Ch.7.21）

### 32.24 module-audit-log（Ch.7.22）
- FR-AUDIT-001：後台必須提供 `GET /admin/audit-log`，且可依使用者、資源、動作、時間範圍篩選（來源：Ch.7.22）
- FR-AUDIT-002：模組必須提供 `GET /api/audit-log`（來源：Ch.7.22）
- FR-AUDIT-003：所有 CRUD 操作都必須透過 ORM 生命週期勾子自動留下 audit log（來源：Ch.7.22）
- FR-AUDIT-004：audit log 必須記錄 `who`、`action`、`resource_type`、`resource_id`、`changes`、`ip`、`timestamp`（來源：Ch.7.22）
- FR-AUDIT-005：後台編輯任何資料後，audit log 必須自動出現一筆紀錄（來源：Ch.7.22）
- FR-AUDIT-006：audit log 紀錄必須可查看 before/after 的差異（來源：Ch.7.22）
- FR-AUDIT-007：模組必須監聽 `resource.created`、`resource.updated`、`resource.deleted` 與所有模組狀態變更事件（來源：Ch.7.22）
- FR-AUDIT-008：模組必須建立 `audit_logs` 資料表，保存 `user_agent` 與 `transition` 類 action 在內的完整操作資訊（來源：Ch.7.22）

### 32.25 module-notification-inapp（Ch.7.23）
- FR-INAPP-001：後台與前台都必須提供右上角鈴鐺 icon、未讀 badge 與下拉通知列表（來源：Ch.7.23）
- FR-INAPP-002：模組必須提供 `GET /api/notifications`，且支援未讀/已讀篩選（來源：Ch.7.23）
- FR-INAPP-003：模組必須提供 `PUT /api/notifications/:id/read` 標記單筆已讀（來源：Ch.7.23）
- FR-INAPP-004：模組必須提供 `PUT /api/notifications/read-all` 一鍵全部已讀（來源：Ch.7.23）
- FR-INAPP-005：其他模組必須可透過內部 event dispatch 產生站內通知（來源：Ch.7.23）
- FR-INAPP-006：DoD 必須可驗證事件觸發後 badge 增加、點開可見通知、標記已讀後 badge 歸零（來源：Ch.7.23）
- FR-INAPP-007：模組必須發出 `notification_inapp.sent` 事件，並監聽 `order.paid`、`booking.created`、`form.submitted`、`resource.created` 等事件（來源：Ch.7.23）
- FR-INAPP-008：模組必須建立 `notifications` 資料表，保存通知類型、標題、內容、連結、已讀狀態與關聯資源（來源：Ch.7.23）

### 32.26 module-faq（Ch.7.24）
- FR-FAQ-001：FAQ 模組必須支援分類與排序管理（來源：Ch.7.24）
- FR-FAQ-002：後台必須提供 `GET /admin/faqs` 與 `GET /admin/faq-categories`（來源：Ch.7.24）
- FR-FAQ-003：前台必須提供 `GET /faq`，或可將 `<FaqAccordion />` 內嵌到首頁或活動頁（來源：Ch.7.24）
- FR-FAQ-004：模組必須提供 `GET /api/faqs`，且依分類與 `sort` 回傳前台 FAQ（來源：Ch.7.24）
- FR-FAQ-005：後台必須提供 `/admin/api/faqs` CRUD（來源：Ch.7.24）
- FR-FAQ-006：DoD 必須可驗證後台新增 FAQ 並排序後，前台 Accordion 依序顯示且可平滑展開/收合（來源：Ch.7.24）
- FR-FAQ-007：模組必須建立 `faqs` 與 `faq_categories` 資料表，保存分類、問答內容、啟用狀態與排序（來源：Ch.7.24）

### 32.27 業務錯誤碼映射（Ch.33.1 反向索引）

每個模組必須能拋出下列錯誤碼。施工時須與 Ch.33.1 的定義一致，並在契約測試中驗證。

- FR-ERRMAP-COMMERCE：module-commerce 必須能拋出 `OUT_OF_STOCK`、`INSUFFICIENT_STOCK`、`STOCK_RESERVED_EXPIRED`、`PAYMENT_DECLINED`、`PAYMENT_PENDING`、`REFUND_IN_PROGRESS`、`WEBHOOK_SIGNATURE_INVALID`、`IDEMPOTENCY_KEY_REUSED`（來源：Ch.33.1）
- FR-ERRMAP-BOOKING：module-booking 必須能拋出 `TIME_SLOT_UNAVAILABLE`、`BOOKING_CONFLICT`、`BOOKING_WINDOW_CLOSED`（來源：Ch.33.1）
- FR-ERRMAP-INVOICE：module-invoice 必須能拋出 `INVOICE_ISSUE_FAILED`、`UNIFORM_NUMBER_INVALID`、`INVOICE_ALREADY_ISSUED`（來源：Ch.33.1）
- FR-ERRMAP-FILE：module-file-upload 必須能拋出 `FILE_TOO_LARGE`、`FILE_TYPE_NOT_ALLOWED`、`VIRUS_DETECTED`、`FILE_UPLOAD_ERROR`（來源：Ch.33.1、Ch.33.6）
- FR-ERRMAP-AUTH：module-auth 必須能拋出 `TOKEN_EXPIRED`、`RATE_LIMITED`、`ACCOUNT_LOCKED`（來源：Ch.33.1）
- FR-ERRMAP-CRUD：module-crud-pages 必須能拋出 `RESOURCE_NOT_FOUND`、`CONFLICT`、`VALIDATION_FAILED`（來源：Ch.33.1）
- FR-ERRMAP-ALL：所有模組在處理 webhook / 外部 callback 時必須支援 `X-Idempotency-Key` header 並拋出 `IDEMPOTENCY_KEY_REUSED`；資料驗證失敗時必須拋出 `VALIDATION_FAILED` 並附帶 `error.fields[]`（來源：Ch.33.1、Ch.33.2）

### 32.28 FR Scope 縮寫對照表

| FR Scope | 對應模組 / 章節 |
|---|---|
| REST | Ch.4 REST Contract |
| ADAPTER | Ch.5 Adapter 規格 |
| AUTH | module-auth（Ch.7.1） |
| CRUD | module-crud-pages（Ch.7.2） |
| FILE | module-file-upload（Ch.7.3） |
| EXPORT | module-export-csv（Ch.7.4） |
| FORM | module-form（Ch.7.5） |
| EMAIL | module-notification-email（Ch.7.6） |
| MSGLOG | module-message-log（Ch.7.7） |
| LINE | module-notification-line（Ch.7.8） |
| WORKFLOW | module-workflow-basic（Ch.7.9） |
| FORMBLD | module-form-builder（Ch.7.10） |
| RBAC | module-rbac-basic（Ch.7.11） |
| SEO | module-seo-basic（Ch.7.12） |
| TRACK | module-tracking-slots（Ch.7.13） |
| I18N | module-i18n（Ch.7.14） |
| CONTENT | module-content（Ch.7.15） |
| COMMERCE | module-commerce（Ch.7.16） |
| BOOKING | module-booking（Ch.7.17） |
| INVOICE | module-invoice（Ch.7.18） |
| IMPORT | module-import-csv（Ch.7.19） |
| DASH | module-dashboard（Ch.7.20） |
| SETTINGS | module-settings（Ch.7.21） |
| AUDIT | module-audit-log（Ch.7.22） |
| INAPP | module-notification-inapp（Ch.7.23） |
| FAQ | module-faq（Ch.7.24） |
| ERRMAP | Ch.32.27 錯誤碼映射 |

新增模組時必須在此表補登 scope 縮寫，且需全大寫、不超過 8 字元。

---

## 33. 邊界案例與錯誤契約領域碼

本章定義全域邊界行為與業務錯誤碼（Domain Error Codes），作為 Ch.4.2 Error Contract 的補充，確保模組間錯誤處理的一致性。

### 33.1 業務錯誤碼表（Domain Error Codes）

當發生業務邏輯阻擋時，API 必須回傳 HTTP 4xx/409/422，並在 Response Body 的 `code` 欄位填入以下常數。

| error.code 常數名 | HTTP 狀態 | 觸發情境 | 拋出模組 | 客戶端建議處理 |
| :--- | :--- | :--- | :--- | :--- |
| **庫存相關** | | | | |
| `OUT_OF_STOCK` | 409 | 結帳或加入購物車時商品已無庫存 | module-commerce | 提示已售罄，引導回列表或推薦商品 |
| `INSUFFICIENT_STOCK` | 409 | 購買數量大於剩餘庫存 | module-commerce | 提示庫存不足，顯示當前最大可用數 |
| `STOCK_RESERVED_EXPIRED` | 410 | 預留庫存（如結帳中）超時釋放 | module-commerce | 提示時效已過，重新將商品加入購物車 |
| **預約相關** | | | | |
| `TIME_SLOT_UNAVAILABLE` | 409 | 時段已被他人預約（防衝堂） | module-booking | 重新讀取可用時段表，請使用者重選 |
| `BOOKING_CONFLICT` | 409 | 同一使用者在同時間已有其他預約 | module-booking | 提示行程重疊，顯示衝突的預約資訊 |
| `BOOKING_WINDOW_CLOSED` | 403 | 超過允許預約的時間（如需 24h 前） | module-booking | 提示預約已截止，顯示最早可預約時間 |
| **支付相關** | | | | |
| `PAYMENT_DECLINED` | 402 | 銀行/金流端拒絕交易 | module-commerce | 提示交易失敗，建議更換支付方式 |
| `PAYMENT_PENDING` | 202 | 支付處理中（如超商代碼已產生） | module-commerce | 顯示繳費資訊，引導至等待支付頁 |
| `REFUND_IN_PROGRESS` | 409 | 重複發起退款或退款正在處理中 | module-commerce | 提示處理中，請勿重複操作 |
| `WEBHOOK_SIGNATURE_INVALID`| 401 | 金流回傳 Webhook 簽章驗證失敗 | module-commerce | 寫入 security log，回傳非 200 給金流端 |
| **發票相關** | | | | |
| `INVOICE_ISSUE_FAILED` | 502 | 財政部/加值中心 API 回傳失敗 | module-invoice | 進入背景重試流，提示用戶稍後寄送 |
| `UNIFORM_NUMBER_INVALID` | 422 | 統一編號檢查碼（八碼）邏輯錯誤 | module-invoice | 提示統編格式錯誤，請重新輸入 |
| `INVOICE_ALREADY_ISSUED` | 409 | 該訂單已開過發票，禁止重複開立 | module-invoice | 顯示既有發票資訊，禁止再次發起請求 |
| **檔案相關** | | | | |
| `FILE_TOO_LARGE` | 413 | 單檔超過 50MB 或每日配額已滿 | module-file-upload | 提示檔案過大，顯示當前限制 |
| `FILE_TYPE_NOT_ALLOWED` | 415 | 上傳不在白名單內的 MIME Type | module-file-upload | 提示不支援此格式，列出允許格式 |
| `VIRUS_DETECTED` | 403 | 檔案掃描偵測到病毒或惡意指令 | module-file-upload | 立即刪除暫存檔，寫入安全性紀錄 |
| **認證相關** | | | | |
| `TOKEN_EXPIRED` | 401 | 認證 token（session / opaque token / JWT 任一）已過期 | module-auth | 引導至登入頁或執行 refresh |
| `RATE_LIMITED` | 429 | 短時間內請求過於頻繁 | core-kernel | 提示「請稍候再試」，顯示冷卻時間 |
| `ACCOUNT_LOCKED` | 403 | 密碼錯誤多次導致帳號暫時封鎖 | module-auth | 提示已鎖定，告知解鎖時間或引導重設 |
| **資料相關** | | | | |
| `VALIDATION_FAILED` | 422 | 欄位格式、長度或業務邏輯驗證失敗 | core-kernel | 依 `errors` 物件在欄位下方顯示提示 |
| `RESOURCE_NOT_FOUND` | 404 | ID 正確但資料已刪除或不存在 | module-crud-pages | 提示資料已不存在，導回列表頁 |
| `CONFLICT` | 409 | 資料版本衝突（樂觀鎖）或唯一值重複| module-crud-pages | 提示資料已被他人更新，建議重新讀取 |
| `IDEMPOTENCY_KEY_REUSED` | 409 | 同一 Idempotency Key 帶入不同內容 | core-kernel | 提示金鑰已使用，請更換 Key 重試 |

---

### 33.2 併發與 Webhook 處理規則

*   **Webhook 冪等性（Idempotency）**：
    *   模組接收 Webhook（如金流回呼、發票通知）必須使用 `X-Idempotency-Key` 或以「外部交易序號」作為唯一索引。
    *   若處理完成，重複收到相同通知應直接回傳 HTTP 200，不執行重複業務邏輯。
*   **金流 Webhook 安全性**：
    *   簽章驗證（CheckValue/CheckMac）失敗時，必須回傳非 200 狀態（如 400），且嚴禁更新訂單狀態。
    *   必須記錄 Raw Payload 於 `payment_logs` 備查。
*   **併發防護策略**：
    *   **庫存超賣**：執行扣項時必須使用 DB 層 `UPDATE products SET stock = stock - N WHERE id = ? AND stock >= N`（不可先 SELECT 再 UPDATE）。
    *   **預約搶時段**：`bookings` 表必須建立 `(provider_id, slot_start, slot_end)` 的 UNIQUE CONSTRAINT，併發衝突時由 DB 拋出錯誤並轉換為 `BOOKING_CONFLICT` 報給客戶端。
    *   **樂觀鎖**：敏感資源（如錢包餘額、流程狀態）建議增加 `version` 欄位，更新時帶上舊版本號。

---

### 33.3 重試與 DLQ（Dead Letter Queue）

針對非同步 Side Effects（事件監聽器）與外部 API 對接，實施統一重試策略。

*   **標準事件重試**：
    *   發生非預期錯誤（如 DB Timeout, 第三方網路異常）時，預設重試 3 次。
    *   **指數退避間隔**：第 1 次失敗等 1s、第 2 次等 5s、第 3 次等 25s。
    *   **DLQ（Dead Letter Queue）**：3 次重試均失敗後，將原始 Event Payload 與 Error Log 寫入 `dead_letter_events` 表，狀態標記為 `failed` 並發送系統監控通知。
*   **通知類別（Email / LINE）**：
    *   獨立佇列處理，重試 5 次，最後失敗標記於 `message_logs.status = 'failed'`，不阻塞後續業務。
*   **財政部發票 API 失敗處理**：
    *   若因財政部端維護導致開立失敗，系統自動轉入「排程補開」模式。
    *   **補開策略**：每 10 分鐘執行一次，最多重試 144 次（涵蓋 24 小時），若持續失敗則於翌日凌晨列入管理員異常清單，改採手動上傳。

---

### 33.4 狀態機邊界（對 Ch.23 的補強）

定義狀態轉移的前置檢查與阻擋規則，補充 `module-workflow-basic` 判斷邏輯。

#### 33.4.1 訂單邊界規則
| 從狀態 | 到狀態 | 觸發角色 | 前置條件 | 阻擋條件 |
| :--- | :--- | :--- | :--- | :--- |
| `paid` | `cancelled` | 管理員/系統 | 全額退款成功 | 貨物已進入 `shipped` 狀態 |
| `shipped` | `cancelled` | (禁止) | - | **禁止轉換**。已出貨僅能走 `completed` 或 `refunded` 流程 |
| `paid` | `refunded` | 管理員 | 填寫退款金額且金額 ≤ 訂單總額 | 該訂單發票尚未作廢（若有發票） |

#### 33.4.2 退款與發票衝突
*   **部分退款**：允許多次部分退款，直到「已退款總額 = 訂單總額」。
*   **發票開立時機**：退款流程中，禁止執行 `invoice.issue`；必須先完成退款/作廢發票流程，方可針對餘額重新開立。

#### 33.4.3 預約自動轉移
*   **過期自動轉移**：系統每小時檢查 `bookings`，若當前時間 > `slot_end` 且狀態仍為 `confirmed`，自動變更為 `completed`（或依配置變更為 `no_show`）。
*   **No-Show 判定**：預設由管理員於後台點擊觸發，若觸發則發送 Line/Email 通知使用者並記錄違規次數。

---

### 33.5 Locale Fallback（對 Ch.21 的補強）

定義 `module-i18n` 在翻譯缺失時的遞補邏輯。

*   **UI 字串遞補順序**：
    1. 請求語言（如 `zh-TW`）
    2. 專案預設語言（如 `zh-CN`）
    3. 保底語言（`en`）
    4. 原始翻譯 Key（如 `auth.login_failed`）
*   **SEO Meta 邊界行為**：
    *   若某語系缺譯 SEO Meta（Title/Description），**不輸出**該 Tag 或僅輸出網站全域設定，**禁止**從其他語言 fallback（避免 Google 搜尋結果出現語言混雜）。
*   **多語欄位儲存**：若 JSON 欄位中某語系為 null，讀取時自動遞補至專案預設語系之內容。

---

### 33.6 檔案上傳邊界

*   **限制標準**（以 Ch.27.3 為準）：
    *   **單檔上限**：預設 10MB；圖片/影片專案可在 `module.json` 中覆蓋（需明確聲明新上限）。
    *   **每日累計上限**：預設不限制；若啟用，建議單一 User/IP 每日累計 ≤ 預設單檔上限 × 50。
*   **安全檢查**：
    *   **MIME Type 白名單**：僅允許 `image/*`, `application/pdf`, `video/mp4`, `text/csv`, `application/vnd.openxmlformats-officedocument.*`。
    *   **病毒掃描**：整合 ClamAV 或同等服務，掃描失敗之檔案禁止寫入永久儲存空間（S3/Local Storage）。
*   **上傳失敗處理**：
    *   **CDN/儲存服務失敗**：若 S3 寫入失敗，檔案留存於 `storage/temp` 並由排程於 5 分鐘後重試上傳，重試 3 次失敗後回傳 `FILE_UPLOAD_ERROR`。

---

## 34. 組裝防呆（Assembly Guards）

本章定義 Assembler 在組裝模組前必須執行的自動化檢查規則。所有規則都必須能被 pre-flight 程式化檢驗，任一失敗則 assembler 拒絕組裝並輸出具體錯誤清單。

### 34.1 事件循環檢測

模組間透過事件解耦（Ch.24），但若監聽鏈形成循環，將導致無限 emit → 系統崩潰。以下規則強制防止事件循環。

#### 34.1.1 事件深度限制（Event Depth Limit）

- 每個事件物件必須攜帶 `event.depth` 欄位，預設值 `0`
- 每次 emit 新事件時，`depth` 自動 +1
- 當 `event.depth > 5` 時，event dispatcher 必須拒絕發射並拋出 `EVENT_DEPTH_EXCEEDED` 錯誤
- 紀錄類模組（`module-audit-log`、`module-message-log`）的事件監聽器**禁止 emit 新事件**，只允許寫入資料庫或 queue job

#### 34.1.2 事件 DAG（Directed Acyclic Graph）驗證

- Assembler 在 pre-flight 階段必須從所有模組的 `module.json` 中提取事件依賴圖：
  - 從 `provides.events.listens` 建構「模組 A 監聽事件 X」
  - 從 `provides.events.emits` 建構「模組 B 發射事件 Y」
  - 若模組 A 監聽 X 後在其 listener 邏輯中 emit Y，則建立有向邊 `X → Y`
- 對完整事件圖執行拓撲排序或環檢測演算法（如 DFS + 三色標記法）
- **若檢測到環，assembler 拒絕組裝並列出環路徑**，格式：
  ```
  EVENT CYCLE DETECTED:
    module-a (listens: order.paid → emits: invoice.pending)
    → module-b (listens: invoice.pending → emits: notification.sent)
    → module-a (listens: notification.sent → emits: order.paid)
  ```

#### 34.1.3 Pre-flight 雙向循環檢查

- 檢測模組 A 監聽 X → emit Y，模組 B 監聽 Y → emit X 的雙向循環
- 檢查演算法：
  1. 建立事件映射表：`event → [modules that emit]`、`event → [modules that listen]`
  2. 對每對模組 (A, B)，檢查是否存在 `A listens X, A emits Y, B listens Y, B emits X`
  3. 若存在，報錯並阻止組裝
- 例外：若兩個模組的 `module.json` 都明確聲明 `events.safe_loop: true` 且提供 idempotent 保證，可降級為警告（仍允許組裝，但 CI 記錄警告）

#### 34.1.4 紀錄類模組強制規範

- `module-audit-log`、`module-message-log` 及任何定位為「只紀錄不觸發業務邏輯」的模組：
  - `module.json` 中 `provides.events.emits` 必須為空陣列 `[]`
  - Pre-flight 若發現此類模組聲明 emit 事件，直接報錯：
    ```
    VIOLATION: module-audit-log declares emits ["audit.created"] — log-only modules must not emit events.
    ```

### 34.2 狀態機轉移守門

對 Ch.23 狀態機的每一條轉移，必須補上「阻擋條件 + 授權角色」，由 Assembler 在 pre-flight 生成轉移守門表，運行時由 workflow engine 強制執行。

#### 34.2.1 訂單狀態機（Order State Machine）守門

| 從狀態 | 到狀態 | 觸發角色 | 前置條件 | 阻擋條件 |
|---|---|---|---|---|
| `draft` | `pending_payment` | `member` / `admin` | 購物車有商品、收件資料完整 | — |
| `pending_payment` | `paid` | system (payment callback) | 金流驗簽通過、金額相符 | — |
| `pending_payment` | `cancelled` | `member` / `admin` | — | — |
| `paid` | `processing` | `admin` | 發票已開立（若有啟用 module-invoice） | — |
| `paid` | `refunded` | `admin` | 未出貨 OR 客戶退貨確認 | — |
| `processing` | `shipped` | `admin` | 庫存已扣、物流單號已填寫 | — |
| `processing` | `refunded` | `admin` | 未出貨 OR 客戶退貨確認 | — |
| `shipped` | `completed` | `admin` / system (自動) | 物流簽收確認 | — |
| `shipped` | `refunded` | `admin` | 客戶退貨確認、退貨地址已提供 | — |
| `shipped` | `cancelled` | — | — | ❌ **禁止**（已出貨不可取消、需走 refund 流程） |
| `completed` | `refunded` | `admin` | 保固期內、客戶退貨確認 | — |
| `cancelled` | — | — | — | ❌ **終態**（不可再轉移） |
| `refunded` | — | — | — | ❌ **終態**（不可再轉移） |

#### 34.2.2 預約狀態機（Booking State Machine）守門

| 從狀態 | 到狀態 | 觸發角色 | 前置條件 | 阻擋條件 |
|---|---|---|---|---|
| `pending` | `confirmed` | `admin` / system (自動確認) | 時段仍可用、服務提供者可用 | — |
| `pending` | `cancelled` | `member` / `admin` | 未超過取消期限（依 service 設定） | 超過取消期限 → ❌ 禁止 |
| `confirmed` | `checked_in` | `admin` | 預約時間已到或已過 | — |
| `confirmed` | `cancelled` | `admin` | — | 已超過取消期限 → ❌ 禁止（需走退款） |
| `confirmed` | `no_show` | `admin` | 預約時間已過且未到 | — |
| `checked_in` | `completed` | `admin` / system (自動) | 服務已完成 | — |
| `cancelled` | — | — | — | ❌ **終態** |
| `no_show` | — | — | — | ❌ **終態** |

#### 34.2.3 發票狀態機（Invoice State Machine）守門

| 從狀態 | 到狀態 | 觸發角色 | 前置條件 | 阻擋條件 |
|---|---|---|---|---|
| `pending_issue` | `issued` | system (自動) | 訂單已付款、發票Provider 連線正常 | — |
| `issued` | `voided` | `admin` | 開立後 7 天內（財政部規範） | 超過 7 天 → ❌ 禁止（需走折讓） |
| `issued` | `allowance_created` | `admin` | 折讓金額 ≤ 原始發票金額 | 折讓金額 > 原始金額 → ❌ 禁止 |
| `voided` | — | — | — | ❌ **終態** |
| `allowance_created` | — | — | — | ❌ **終態** |

#### 34.2.4 工作流狀態機（Workflow State Machine）守門

- 各案自訂狀態機必須在 resource manifest 中為每條 transition 聲明：
  - `required_permission`：權限點（如 `orders:cancel`）
  - `guard_conditions`：前置檢查函式名稱（如 `check_inventory_reserved`）
  - `block_conditions`：阻擋條件函式名稱（如 `check_already_shipped`）
- Pre-flight 檢查：manifest 中每一條 transition 都必須有對應的 permission 定義於 `module.json` 的 `provides.permissions`，否則報錯

#### 34.2.5 運行時守門執行

- Workflow engine 在執行 transition 前必須：
  1. 檢查當前使用者角色是否匹配 `觸發角色`
  2. 檢查所有 `前置條件` 是否滿足
  3. 檢查所有 `阻擋條件` 是否觸發（任一觸發則拒絕並回傳 domain error code）
- 拒絕時回傳格式符合 Ch.4.2 Error Contract：
  ```json
  {
    "code": "TRANSITION_BLOCKED",
    "message": "訂單已出貨，不可取消。請使用退款流程。",
    "request_id": "req_xxx",
    "details": {
      "from_state": "shipped",
      "to_state": "cancelled",
      "blocked_by": "已出貨不可取消、需走 refund"
    }
  }
  ```

### 34.3 Adapter Total 計算規則（對 Ch.5.2 的補強）

分頁情境下 `meta.total` 的定義與實作策略，解決客戶 API 不提供 total 時的降級處理。

#### 34.3.1 Total 的強制定義

- `meta.total` **必須回傳「整體結果集總數」**，不是「本頁筆數」也不是「已載入筆數」
- 範例：若客戶 API 有 237 筆資料，`per_page=20`，則第 1 頁必須回傳 `total: 237`，不是 `total: 20`
- 前端 pagination 元件依賴 `total` 計算總頁數，若回傳錯誤將導致 UI 異常

#### 34.3.2 客戶 API 不提供 Total 時的策略

Adapter 必須在 `module.json` 中聲明採用的策略（`total_strategy`），三選一：

**策略 A：Count 端點（`total_strategy: exact`）**

- Adapter 在初始化時先打一次客戶 API 的 `count` 端點（如 `GET /api/customers/count`）取得 total
- 後續分頁請求直接使用該 total
- 適用情境：客戶 API 有提供獨立的 count/size endpoint
- 快取策略：total 可快取 60 秒，避免每次分頁都打 count

**策略 B：累計載入（`total_strategy: exact`）**

- 若客戶 API 無 count 端點，Adapter 必須實作「累計載入直到最後一頁才知道 total」
- 實作方式：
  1. 從第 1 頁開始依序請求，直到回傳的 items 數量 < `per_page`（最後一頁）
  2. 累計所有頁的 items 總數作為 `total`
  3. 快取該 total，後續分頁直接使用
- 缺點：首次載入成本高（可能需打 N 次 API）
- 適用情境：資料量小（< 500 筆）或客戶 API 有上限保護

**策略 C：無限滾動降級（`total_strategy: null_with_has_more`）**

- 若累計成本過高（資料量 > 1000 筆且無 count endpoint），回傳：
  ```json
  {
    "items": [...],
    "page": 1,
    "per_page": 20,
    "total": null,
    "has_more": true
  }
  ```
- `has_more` 的判定：當本頁回傳的 items 數量 == `per_page` 時設為 `true`，否則 `false`
- 前端必須切換為「載入更多 / 無限滾動」UI，不可顯示分頁器
- 適用情境：大資料量、客戶 API 無 count、且不允許策略 B 的高成本

#### 34.3.3 Adapter module.json 聲明格式

```json
{
  "name": "adapter-customer-crm",
  "provides": {
    "adapter": {
      "total_strategy": "exact",
      "count_endpoint": "/api/customers/count",
      "cache_ttl_seconds": 60
    }
  }
}
```

或

```json
{
  "name": "adapter-legacy-erp",
  "provides": {
    "adapter": {
      "total_strategy": "null_with_has_more"
    }
  }
}
```

#### 34.3.4 Pre-flight 檢查

- Assembler 必須檢查 `module.json` 中 `provides.adapter.total_strategy` 欄位存在且為合法值（`exact` | `null_with_has_more`）
- 若聲明為 `exact` 但未提供 `count_endpoint` 且無累計載入實作，報錯
- 若前端 template 使用分頁器（pagination component），但 adapter 策略為 `null_with_has_more`，報錯並建議更換為 infinite scroll component

### 34.4 依賴解析與安裝順序

#### 34.4.1 模組依賴圖（DAG）與拓撲排序

- Assembler 必須從所有待組裝模組的 `module.json` 提取依賴關係，建構有向圖：
  - 節點：模組名稱
  - 邊：`module-a → module-b` 表示 A 依賴 B（`module-a.depends` 包含 `module-b`）
- 對依賴圖執行拓撲排序，產生安裝順序清單
- **若檢測到循環依賴，assembler 拒絕組裝並輸出環路徑**：
  ```
  CIRCULAR DEPENDENCY DETECTED:
    module-a → module-b → module-c → module-a
  ```

#### 34.4.2 Seed 資料初始化順序

- Seed 資料必須按照依賴拓撲順序執行，確保被依賴模組的資料表先就緒
- 標準順序（參考）：`core-kernel → module-auth → module-rbac-basic → module-crud-pages → module-commerce → module-invoice → ...`
- 每個模組的 seed script 必須聲明 `seed_order: number`（數字越小越早執行）
- 若 `seed_order` 與拓撲順序衝突，以拓撲順序為準

#### 34.4.3 版本相容性檢查

- `module.json` 必須聲明 `requires_core_version: ">=1.0.0"`（最低 core kernel 版本）
- Assembler 在 pre-flight 比較當前 core kernel 版本與所有模組的 `requires_core_version`
- 若任一模組要求的版本高於當前 core 版本，報錯並列出衝突：
  ```
  VERSION INCOMPATIBLE:
    module-commerce requires core >= 1.2.0, but current core is 1.1.0
  ```
- `module.json` 可選聲明 `requires_stack_version`，檢查 Stack Adapter 版本相容性

### 34.5 權限自註冊衝突偵測

模組透過 Ch.25 RBAC + Ch.28.5 自註冊權限，可能產生 `resource:action` 重複定義衝突。

#### 34.5.1 Pre-flight 權限合併檢測

- Assembler 收集所有模組 `module.json` 的 `provides.permissions`，合併為全域權限清單
- **檢測規則**：
  1. 同一 `resource:action` 被多個模組聲明 → 進入衝突檢測
  2. 若衝突的 action 皆為「閱讀」類（`view`、`export`），允許（多個模組可共用讀取權限）
  3. 若衝突的 action 包含「寫入」類（`create`、`update`、`delete`、`manage`），報錯：
     ```
     PERMISSION CONFLICT:
       "orders:update" declared by both module-commerce and module-order-approval
       Write permissions must have unique ownership.
     ```

#### 34.5.2 解決建議

- 當檢測到寫入權限衝突時，assembler 建議以下解法：
  1. 其中一模組改用 `optional` 依賴，由 `project.config.json` 決定啟用哪個
  2. 重新命名權限點以區分職責（如 `orders:update_basic` vs `orders:update_approval`）
  3. 合併模組（若兩者職責高度重疊）

#### 34.5.3 運行時權限註冊

- Stack Adapter 在執行 `registerPermissions()` 時必須再次檢查重複，pre-flight 通過不代表運行時安全（可能有動態註冊的權限）
- 運行時發現衝突：拋出 `PERMISSION_CONFLICT` 異常並中斷註冊

### 34.6 Migration 衝突偵測

多模組同時 migrate 可能產生資料表或欄位命名衝突。

#### 34.6.1 資料表命名衝突

- Assembler 收集所有模組 `module.json` 的 `provides.migrations`（表名清單）
- 若多個模組聲明建立相同名稱的表，報錯：
  ```
  TABLE NAME CONFLICT:
    "notifications" table declared by both module-notification-inapp and module-notification-system
    One module must rename its table (e.g., "inapp_notifications").
  ```
- 解決建議：衝突模組之一重新命名表（加上模組前綴，如 `inapp_notifications`）

#### 34.6.2 欄位衝突檢測

- 若多模組擴展同一張表（如都對 `users` 表加欄位），檢測欄位名稱衝突：
  - 模組 A 加 `users.line_user_id`，模組 B 加 `users.line_user_id` 但型別不同 → 報錯
  - 模組 A 加 `users.line_user_id`，模組 B 加 `users.line_open_id` → 允許
- 檢測方式：各模組必須提供 migration schema 描述檔（`migrations/schema.json`），assembler 合併比對

#### 34.6.3 索引重複處理

- 多個模組對同一欄位建立相同型別的索引 → **允許**，assembler 自動合併索引定義
- 多個模組對同一欄位建立衝突的索引（如一個 unique、一個 non-unique）→ 報錯並建議手審
- 索引合併規則：
  - 同欄位、同型別 → 合併為單一索引
  - 同欄位、不同型別 → 衝突報錯

#### 34.6.4 Pre-flight 執行時機

- Migration 衝突檢測在 pre-flight 的**依賴拓撲排序之後**執行，確保按正確順序檢查 migration
- 檢測通過後，assembler 輸出合併後的 migration 執行計畫清單（供開發者覆審）

### 34.7 Assembler Pre-flight Checklist（對 Ch.28.9 的強化）

組裝前必須依序執行以下檢查清單，**任一失敗則 assembler 拒絕組裝並輸出具體錯誤清單**。

| # | 檢查項目 | 檢測方法 | 失敗輸出 |
|---|---|---|---|
| 1 | `module.json` Schema 驗證 | 對每個模組的 `module.json` 執行 JSON Schema 驗證（Ch.30.1） | `SCHEMA_INVALID: module-xxx missing required field "provides"` |
| 2 | 依賴拓撲排序（無環） | 建構依賴 DAG → 執行拓撲排序 → 檢測環 | `CIRCULAR DEPENDENCY: module-a → module-b → module-a` |
| 3 | 事件 DAG 無環 | 從 `emits` / `listens` 建構事件圖 → 環檢測（34.1.2） | `EVENT CYCLE: order.paid → invoice.pending → order.paid` |
| 4 | 權限無衝突 | 合併所有 `provides.permissions` → 檢測寫入權限重複（34.5） | `PERMISSION CONFLICT: "orders:update" in module-a, module-b` |
| 5 | Migration 無衝突 | 合併所有 `provides.migrations` → 檢測表名/欄位/索引衝突（34.6） | `TABLE CONFLICT: "notifications" in module-a, module-b` |
| 6 | REST 路由無重複 | 合併所有 `provides.routes.api` → 檢測 path 重複 | `ROUTE CONFLICT: "/api/v1/orders" registered by module-commerce and module-legacy-orders` |
| 7 | i18n Key Namespace 無衝突 | 合併所有模組的 i18n key prefix → 檢測重複 | `I18N CONFLICT: namespace "common" used by module-i18n and module-settings` |
| 8 | 台灣合規模組齊全 | 若 `project.config.json` 地區為 TW 且含 `module-commerce` → 檢查 `module-invoice` 是否存在；若含個資處理 → 檢查 `module-audit-log` 是否存在 | `COMPLIANCE MISSING: module-commerce enabled for TW region but module-invoice not installed` |
| 9 | 核心版本相容 | 檢查所有模組 `requires_core_version` vs 當前 core 版本（34.4.3） | `VERSION INCOMPATIBLE: module-commerce requires core >= 1.2.0` |

#### 34.7.1 Pre-flight 執行流程

```
1. 讀取 project.config.json → 取得模組清單
2. 拉取所有模組的 module.json
3. 依序執行檢查 1～9
4. 若全部通過 → 輸出「Pre-flight PASSED」並繼續組裝
5. 若任一失敗 → 輸出錯誤清單、中斷組裝
```

#### 34.7.2 錯誤清單格式

```
PRE-FLIGHT FAILED (3 errors):

[2] CIRCULAR DEPENDENCY:
    module-order-approval → module-workflow-basic → module-order-approval

[4] PERMISSION CONFLICT:
    "orders:approve" declared by both module-order-approval and module-workflow-advanced

[8] COMPLIANCE MISSING:
    module-commerce enabled for TW region but module-invoice not installed
    (台灣電子發票合規要求：電商專案必須包含 module-invoice)

Resolve these issues and run pre-flight again.
```

#### 34.7.3 警告項目（不阻止組裝，但記錄）

- 模組使用 `total_strategy: null_with_has_more` 但前端 template 使用 pagination component → 建議更換 UI
- 模組的 `optional` 依賴未安裝 → 記錄哪些額外功能不會啟用
- 模組版本與最新版差 > 2 個 minor → 建議更新