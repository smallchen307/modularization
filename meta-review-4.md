# Meta-Review 4 (Stages 11-14)

> 審查時間：2026-04-14｜審查範圍：module-faq、module-dashboard、module-settings、module-form

---

## 1. Spec 對齊度

### module-faq（Stage 11）
- ✅ FR-FAQ-001/004：GET /api/faqs 依 category.sort + faq.sort + id 排序，filter by category_id / locale；GET /api/faq-categories 只回傳 active
- ✅ FR-FAQ-002：後台路由 /admin/faqs + /admin/faq-categories 均定義（Inertia stub）
- ✅ FR-FAQ-005：後台 CRUD API 完整（GET/POST/PUT/DELETE）
- ✅ FR-FAQ-007：faqs + faq_categories 資料表欄位齊（分類、問答、啟用、排序）
- ✅ 事件：faq.updated（action=created/updated，dirty-aware）+ faq.deleted；faq_category.updated/deleted 齊全
- ⚠️ FR-FAQ-003：前台 /faq 頁面與 `<FaqAccordion />` component 完全 stub，無法驗證展開/收合動態
- ⚠️ FR-FAQ-006：DoD「前台 Accordion 依序顯示」依賴前端頁面，目前無法端對端驗證

### module-dashboard（Stage 12）
- ✅ FR-DASH-001/002/003/006：GET /api/dashboard/stats（Stat Card）+ GET /api/dashboard/charts/{chartKey}（line/bar/pie 三種型態）完整
- ✅ FR-DASH-005：透過 DashboardRegistry.registerCard/registerChart，配置檔定義卡片與圖表，設計合理
- ✅ FR-DASH-007：dashboard 不建立獨立資料表，只聚合，符合 spec 要求
- ✅ FR-DASH-004：Recent Activity 列表未明確列入路由；module.json 只宣告兩條路由，spec 無第三條路由要求，可接受——但 FR-DASH-004 文字要求「儀表板支援 Recent Activity 列表」，應由 registerCard 機制由其他模組提供，而非 dashboard 自建 API，目前尚未明確文件化此整合方式
- ⚠️ FR-DASH-001：/admin 後台首頁尚未 Inertia 頁面實作，同前幾階段 UI 技術債

### module-settings（Stage 13）
- ✅ FR-SETTINGS-002/003：GET /api/settings（public only）+ PUT /admin/settings 齊備；GET /admin/settings 回傳全部含 type/group/is_public 元資料
- ✅ FR-SETTINGS-004/005/006：預設設定項（site_name、subtitle、logo、favicon、聯絡資訊、社群連結、主色、深色模式）規劃合理；以 group 欄位區分五個頁籤
- ✅ FR-SETTINGS-008：BulkUpsertSettings dirty-aware emit settings.updated（changed_keys 陣列）
- ✅ FR-REST-018/019（Ch.4.7）：GET /api/settings + PUT /api/settings 路徑符合規範
- ❌ **FR-SETTINGS-007（嚴重）**：spec 要求「前台所有頁面可透過全域 shared data 取得 site_name、logo、social_links」。SettingsServiceProvider 無 Inertia::share，HandleInertiaRequests 無 settings 注入，前台目前完全無法取得這些資料——此為功能層面缺失，非 UI stub，屬必補項
- ⚠️ module.json routes 宣告 PUT /admin/settings，但實際路由亦包含 DELETE /admin/settings/{key}，module.json 缺漏此路由宣告（比對 manifest 會有 5 vs 4 條差異）

### module-form（Stage 14）
- ✅ FR-FORM-001：POST /forms/{slug}/submit 公開端點，rate-limit throttle:5,1（5 次/分鐘/IP）
- ✅ FR-FORM-002/003：GET /admin/forms/{slug}/submissions + 資料正確寫入 form_submissions
- ✅ FR-FORM-005：submitted_by nullable，無登入情境可記錄
- ✅ FR-FORM-006：form.submitted 事件齊，並額外補 form.created/updated/deleted（合理擴充）
- ✅ FR-FORM-007：form_submissions 表含 form_key（form_id 外鍵）、data（JSON）、ip、user_agent、submitted_by、created_at
- ⚠️ FR-FORM-004：email 通知僅列為 optional depends（module-notification-email），但通知觸發邏輯尚未實作，SubmitForm 未呼叫任何通知機制——module-notification-email 安裝後仍無法自動觸發；需在 form.submitted listener 或 SubmitForm 內補接
- ⚠️ FR-FORM-007 資料表：spec 明確要求 `form_key` 欄位，實作以 form_id FK 替代，語意不完全符合——若未來 form 被刪除後仍需查詢歷史 submission，form_key（slug 字串）更具可追溯性

---

## 2. Registry / Service 一致性

三個 Stage 11-14 引入的 registry / service 模式如下：

| 模組 | 機制 | 實作方式 | 一致性 |
|---|---|---|---|
| module-crud-pages（S4） | ResourceRegistry | static array，class 靜態方法 | 基準 |
| module-dashboard（S12） | DashboardRegistry | static array，class 靜態方法 | ✅ 與 ResourceRegistry 對齊 |
| module-settings（S13） | SettingsStore | Laravel singleton 綁定，instance 方法 | ⚠️ 不同模式 |

**DashboardRegistry** 遵循與 ResourceRegistry 相同的靜態方法模式，flush() 方法供測試使用，測試有 setUp/tearDown 維護清潔，模式一致。

**SettingsStore** 採用 singleton binding，設計合理（需要跨請求共享 in-memory cache），但與另兩個 registry 的靜態模式不同。三種機制並存本身不構成問題（責任不同），但應在架構文件中明確說明：Registry 為「模組貢獻型 read-only 清單」，SettingsStore 為「可讀寫的持久化 service」，DashboardRegistry 同為「貢獻型清單」。目前缺乏此文件，後續開發者可能混用。

**結論**：三分天下格局在功能上合理，但**尚未收斂到文件化的架構決策**，建議 IMPLEMENTATION_PLAN 補一節「Extension Point 模式選用原則」。

---

## 3. 公開端點安全橫切

| 端點 | 認證 | 授權 | Rate Limit | XSS/Injection 防護 |
|---|---|---|---|---|
| GET /api/faqs（FAQ 公開） | 無（正確） | 無（正確） | ❌ 無 | ✅ publicList 讀端有 sanitizeAnswer 過濾輸出 |
| POST /admin/faqs（FAQ 寫入） | ✅ auth:sanctum | ✅ can:faqs:manage | ❌ 無 | ✅ UpsertFaq 寫入時 allowlist strip_tags + on* + href/src 過濾 |
| GET /api/settings（Settings 公開） | 無（正確） | is_public 欄位過濾 | ❌ 無 | ✅ key 格式以 KEY_REGEX 限制，值為純字串/int/bool/json |
| PUT /admin/settings（Settings 寫入） | ✅ auth:sanctum | ✅ can:settings:update | ❌ 無 | ⚠️ key 格式驗證，但 value 無長度上限——大型 JSON 可導致儲存膨脹 |
| POST /forms/{slug}/submit（Form 公開） | 無（正確） | is_active guard | ✅ throttle:5,1 | ⚠️ data JSON 整包存入，無欄位長度最大值強制；schema max 屬性僅在 SubmitForm.validateAgainstSchema 中軟驗證，若 schema 未定義 max 則無上限 |
| GET /api/dashboard/stats（Dashboard） | ✅ auth:sanctum | ✅ can:dashboard:view | ❌ 無 | N/A（聚合數值，無用戶輸入存入） |
| GET /api/dashboard/charts/{chartKey} | ✅ auth:sanctum | ✅ unified 404 anti-enum | ❌ 無 | ✅ route regex 限制 chartKey 格式 |

**橫切問題**：
1. **GET /api/faqs 缺 rate limit**：公開 FAQ 端點若被爬蟲濫用，無任何限速機制。建議加 throttle:60,1（較寬鬆）
2. **PUT /admin/settings value 無長度限制**：type=json 的 value 可傳入任意大小 JSON，建議加 max:65535 限制
3. **Form submit data 無欄位總量上限**：schema 未定義 max 的欄位無長度守門，建議 SubmitForm 加全域 max 兜底（如每欄最多 10000 字元）
4. **ThrottleRequests RATE_LIMITED 格式**：Meta-Review 1/2/3 連攜遺留，form submit 的 throttle:5,1 超限仍回 Laravel 預設 429，不含 `code: RATE_LIMITED` 欄位——此問題在有 rate limit 的 form module 已直接影響 FR-REST-004 合規

---

## 4. callback / closure 風險

**DashboardController.invokeCallback** 已包 `catch (\Throwable $e)`，失敗時 Log::warning + 回傳 DomainException(HTTP_ERROR, 500)，**不洩漏 callback 內部細節**，此設計正確。

其他三個模組（faq、settings、form）無動態 callback 執行，無此風險。

**SettingsStore.castValue / reversecast**：coerceBool / coerceJson 均有 throw \InvalidArgumentException，但 BulkUpsertSettings 內並未包 try/catch 呼叫 reversecast。若傳入不合法的 bool/json value，InvalidArgumentException 將冒泡至 Controller 層，Laravel 預設會回傳 500，不符合 Ch.33.1 的 VALIDATION_FAILED 422 格式。建議 BulkUpsertSettings.handle 包 try/catch InvalidArgumentException，轉換為 DomainException(VALIDATION_FAILED)。

---

## 5. 前次 Meta-Review 跟催

### Meta-Review 3 必補項

| 必補項 | Stage 11-14 期間狀態 | 說明 |
|---|---|---|
| HandleInertiaRequests shared props（tracking_slots + seo_meta） | ❌ 仍未實作 | stage 11-14 均未補；settings 的 FR-SETTINGS-007 亦需要同機制 |
| tracking_slot.* 改為 tracking-slot.*（Ch.24.1 命名） | ❌ 仍未修正 | stage 11-14 均未觸碰 tracking 模組 |
| module-export-csv permissions 補 export action | ❌ 仍未補 | 連四期未完成 |
| 自訂 ThrottleRequests handler（RATE_LIMITED 格式） | ❌ 仍未實作 | 連四期未完成，form submit 已有 throttle 且直接受影響 |

### Meta-Review 1/2 建議補項

| 項目 | 狀態 |
|---|---|
| soft-deleted user 登入測試 | ❌ 未補 |
| anonymized user 角色指派守門 | ❌ 未補 |
| slug 重複衝突測試（RBAC） | ❌ 未補 |
| FileModuleTest 補 files:delete 403 守門測試 | ❌ 未補 |
| UpdateResource 多欄位全未變不 emit 邊界測試 | ❌ 未補 |

---

## 總評

- **一致性評分 7/10**（主要扣分：FR-SETTINGS-007 shared data 未實作 -1；form data 無欄位長度兜底 -0.5；form_submissions 缺 form_key 欄位 -0.5；ThrottleRequests 連四期未補 -0.5；Inertia 債連三期未還 -0.5）

- **必補（Stage 15 前）：**
  1. **FR-SETTINGS-007**：SettingsServiceProvider 在 boot() 補 Inertia::share（或 HandleInertiaRequests），注入 site_name、logo、social_links（is_public=true 的公開設定），否則前台所有頁面無法取得 site 資訊
  2. **自訂 ThrottleRequests handler**（Meta-Review 1 遺留，連四期）：form submit throttle 已觸發此問題，超限需回傳 `{ code: "RATE_LIMITED", ... }` 格式
  3. **SettingsStore.handle 包 try/catch InvalidArgumentException**：防止 coerceBool/coerceJson 拋 500 而非 422
  4. **module.json module-settings routes 補 DELETE /admin/settings/{key}**：修正 manifest 與實際路由不符（4 vs 5 條）
  5. **HandleInertiaRequests shared props**（Meta-Review 3 遺留）：tracking_slots active-only + seo_meta 當前路由同步補入，可與必補 1 一次完成

- **建議補（可延至 Stage 16）：**
  1. GET /api/faqs 加 throttle:60,1（公開 FAQ 端點防爬蟲）
  2. PUT /admin/settings value 加長度上限（type=json max:65535）
  3. Form submit 加全域欄位長度兜底（未定義 max 的欄位限制 10000 字元）
  4. form_submissions 補 form_key（slug 字串）欄位以保留刪除後可追溯性
  5. FR-FORM-004 email 通知：補 form.submitted 事件 listener 或 SubmitForm 內呼叫 notification，使 module-notification-email 安裝後可自動觸發
  6. tracking_slot.* 事件名改為 tracking-slot.*（Meta-Review 3 遺留）
  7. module-export-csv module.json 補 export 權限（Meta-Review 2/3 遺留）
  8. 補齊測試：soft-deleted 登入、anonymized 角色、slug 衝突、FileModuleTest 403
