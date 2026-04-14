# Meta-Review 6 (Stages 18-21)

> 審查時間：2026-04-14｜審查範圍：module-workflow-basic（Stage 18）、module-form-builder（Stage 19）、module-import-csv（Stage 20）、module-notification-inapp（Stage 21）

---

## 1. Spec 對齊度

### module-workflow-basic（Stage 18，Ch.7.9）
- ✅ FR-WORKFLOW-005/006/007：三條路由（POST transition、GET transitions、GET history）均存在
- ✅ FR-WORKFLOW-010：非法 transition 回 409、無權限 403、缺 comment 422，對應 spec 全中
- ✅ FR-WORKFLOW-011：TransitionResource 依序寫 history → update model → emit 事件，且邏輯封在 Action，controller 不含 side-effect
- ✅ FR-WORKFLOW-004：`requires_comment` 守門已實作
- ❌ **FR-WORKFLOW-001/002/003（前端）**：Workflow Timeline 區塊、transition 按鈕、confirm dialog 全數未實作（同前各期 UI 技術債，Inertia 頁面完全 stub）
- ❌ **FR-WORKFLOW-009 guards / side_effects**：spec 要求 transition 定義可宣告 `guards` 陣列與 `side_effects`，WorkflowRegistry 的 `findTransition` 邏輯完全不處理這兩個欄位，guards 未執行

### module-form-builder（Stage 19，Ch.7.10）
- ✅ FR-FORMBLD-003/005/008：CRUD API + DB 表（form_definitions + form_fields）結構齊全
- ✅ UpsertFormDefinition 採 delete-then-insert 原子重建欄位，dirty-aware emit
- ❌ **FR-FORMBLD-006 事件名稱漂移（嚴重）**：spec Ch.7.10 明確要求 emits `form.created`、`form.updated`，但實作 emit `form_builder.created`、`form_builder.updated`、`form_builder.deleted`——命名空間完全不同，下游監聽 `form.created` 的模組（含任何未來 audit-log 整合）收不到此模組事件
- ❌ **FR-FORMBLD-001/002 路由不匹配**：spec 要求 `GET /admin/forms` 與 `GET /admin/forms/:formKey/submissions`，但 module.json 宣告 `/admin/form-definitions`——路徑前綴 drift，不符 spec 規格
- ⚠️ FR-FORMBLD-004：`POST /forms/:formKey/submit` 屬 module-form 職責，form-builder 在 module.json 中未聲明此路由，但依賴 module-form 即可代理，可接受

### module-import-csv（Stage 20，Ch.7.19）
- ✅ FR-IMPORT-002/003/008：preview + confirm 路由、ImportJob 記錄齊全、emit import.completed / import.failed
- ✅ FR-IMPORT-005/006：逐行驗證，失敗行記錄錯誤且成功行照常寫入
- ✅ Formula injection 防護（sanitizeFormulaCell）、MAX_STORED_ERRORS 200 cap
- ❌ **FR-IMPORT-004 Excel 支援缺失**：spec 要求支援 CSV **與** Excel（.xlsx），但 CsvParser 僅處理 CSV，無任何 xlsx 解析邏輯，功能缺失
- ❌ **FR-IMPORT-001 UI 未實作**：ListPage 的 Import 按鈕未實作（Inertia 頁 stub，同前各期技術債）

### module-notification-inapp（Stage 21，Ch.7.23）
- ✅ FR-INAPP-002/003/004：GET /api/notifications、PUT /:id/read、PUT /read-all 路由宣告正確
- ✅ FR-INAPP-007：發出 notification_inapp.sent，監聽 form.submitted + resource.created
- ✅ FR-INAPP-008：notifications 表含 type/title/body/link/related_type/related_id/read_at
- ❌ **FR-INAPP-007 監聽清單不完整**：spec 要求同時監聽 `order.paid`、`booking.created`，module.json listens 只宣告 form.submitted + resource.created，order/booking 事件完全漏接
- ❌ **ResourceCreatedListener 為 stub**：接收 resource.created 後只執行 Log::info，無任何通知邏輯，FR-INAPP-005「其他模組可透過事件產生站內通知」在此路徑斷裂
- ⚠️ **FR-INAPP-001 前台鈴鐺 UI**：後台與前台 Bell icon + unread badge 完全 stub

---

## 2. 事件命名跨模組一致性

| 問題 | 細節 |
|---|---|
| **form_builder.* vs spec form.***（嚴重） | spec Ch.7.10 要求發出 `form.created`、`form.updated`；實作改為 `form_builder.created`、`form_builder.updated`。下游（audit-log、任何 form.created 監聽者）無法收到 |
| **notification_inapp.sent 一致** | module.json emits 宣告 `notification_inapp.sent`，InappDispatcher 實際也 emit 同名，module-message-log listens 宣告也一致——三方對齊 ✅ |
| **workflow.transitioned 未被任何模組監聽** | module-audit-log（Stage 17 前未實作）應監聽此事件（spec FR-AUDIT-007），但目前 0 個模組在 module.json 宣告監聽 `workflow.transitioned`；若 audit-log 尚未安裝，轉換記錄只存於 workflow_transition_histories 而無全域 audit 軌跡 |
| **resource.status_changed 同樣無下游** | 設計意圖讓通知/自動化等模組監聽，但目前零模組宣告監聽，事件發出後靜默丟失 |

---

## 3. DB Transaction / 部分失敗處理

### workflow-basic（TransitionResource）
- ✅ 整個 history 寫入 + model 狀態更新在同一 `DB::transaction` 內，保證原子性
- ✅ EventBus::emit 在 transaction 外部發出，避免 listener 失敗污染資料庫狀態
- ✅ 再入鎖（$inFlight）防止 listener 觸發的遞迴 transition

### form-builder（UpsertFormDefinition）
- ✅ 整個 FormDefinition + FormField 重建在同一 DB::transaction，原子覆寫
- ⚠️ `insertFields` 用 foreach 逐筆 `FormField::create`，N 筆欄位 N 次 DB query，大表單效能低落；建議改 `insert()`

### import-csv（ConfirmImport）
- ❌ **逐行 create 完全無外層 transaction**：每行 `$manifest->model()->newQuery()->create($data)` 獨立提交。若第 500 行失敗，前 499 行已永久寫入資料庫——**部分成功即為功能 spec 要求（FR-IMPORT-006）**，但當前版本連「整批失敗回滾」選項都不存在
- ❌ **status 從 pending → processing 的更新在 try 內部但無 transaction 包覆**：若 parse 過程拋出例外，job 狀態可能卡在 `processing` 而非 `failed`——外層 catch Throwable 會補救，但 parse 例外路徑需驗證
- ✅ 外層 try/catch 捕捉整體失敗，避免 event 在 job 狀態錯誤時誤發

---

## 4. 事件循環風險（Ch.34.1）

**潛在路徑**：
```
workflow.transitioned
  → (未來) module-notification-inapp 監聽 resource.status_changed → sendToUser
  → notification_inapp.sent
  → module-message-log 監聽 notification_inapp.sent（只寫 DB，不 emit）
```
→ 此鏈深度 = 3，低於 Ch.34.1.1 上限 5，無循環風險 ✅

**新增潛在風險（resource.created）**：
```
resource.created
  → inapp ResourceCreatedListener（目前 stub）
  → 若未來 sendToUser → notification_inapp.sent
  → message-log 寫 DB
```
→ 無循環，但 ResourceCreatedListener 目前是空 stub，未來實作若錯誤地呼叫產生 resource.created 的相同邏輯，需注意

**form_builder.* 未被任何模組監聽**，不存在循環風險，但也代表這些事件完全沒有下游效用

**Ch.34.1.4 合規**：module-notification-inapp 不是 log-only 模組（log_only: false），可合法 emit，無違規

---

## 5. 前次 Meta-Review 跟催

| 必補項（來源） | Stage 18-21 狀態 |
|---|---|
| EmailDispatcher 改非同步（Meta-Review 5 必補 #1） | ❌ 未確認補入 |
| LineSentListener payload message 欄位缺失（Meta-Review 5 必補 #2） | ❌ 未確認補入 |
| ThrottleRequests 自訂 handler（**連六期未補**） | ❌ 仍未實作 |
| HandleInertiaRequests shared props（**連六期未補**） | ❌ 仍未實作 |
| FR-SETTINGS-007 Inertia::share（**連六期未補**） | ❌ 仍未實作 |
| module-message-log module.json 補 note（Meta-Review 5 必補 #3） | ❌ 未確認補入 |

---

## 總評 5/10

扣分明細：
- form_builder.* 事件命名完全偏離 spec（-1.5）
- import-csv 不支援 Excel/.xlsx（-1）
- workflow guards/side_effects 未執行（-0.5）
- ResourceCreatedListener 為空 stub（-0.5）
- inapp 漏接 order.paid / booking.created（-0.5）
- 六期累計未補 Inertia shared / ThrottleRequests（-0.5）

**必補（Stage 22 前）：**
1. **form_builder 事件名稱改正**：將 `form_builder.created/updated/deleted` 改回 `form.created/form.updated/form.deleted`，並更新 module.json emits 欄位（或與 spec 作者確認是否改 spec 以區隔 form-module 與 form-builder-module 命名空間）
2. **import-csv 補 Excel 支援**：引入 PhpSpreadsheet 或 box/spout，CsvParser 改為 FileParser 支援 csv + xlsx 雙格式（FR-IMPORT-004）
3. **workflow guards 執行**：TransitionResource.findTransition 補 guards 陣列遍歷邏輯，guard 失敗回 409
4. **ResourceCreatedListener 補實作**：定義管理員通知邏輯（可配置），避免 resource.created 事件靜默丟失
5. **ThrottleRequests 自訂 handler + Inertia shared props**（六期連帶遺留，前台多功能完全失效）

**建議：**
- import-csv 的 insertFields 改 `insert()` 批次插入，改善大批量匯入效能
- 在 module-notification-inapp module.json 補 `order.paid`、`booking.created` 於 listens 宣告，即便對應 listener 尚為 stub，也讓 assembler DAG 可正確建圖
- 考慮在 TransitionResource 中讓 EventBus::emit 在 DB commit callback 後發出，避免 transaction 異常而 DB 已回滾但事件已發的競態
