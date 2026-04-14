# Meta-Review 2 (Stages 4-6)

> 審查時間：2026-04-14｜審查範圍：module-crud-pages + Core QueryFilter、module-file-upload、module-export-csv

---

## 1. Spec 對齊度

### module-crud-pages（Stage 4）
- ✅ FR-CRUD-001~004：四個後台 UI 路由均已定義（Inertia stub，與 auth/rbac 同等延後策略）
- ✅ FR-CRUD-005：五種 REST API（GET/POST/PUT/PATCH/DELETE）齊備
- ✅ FR-CRUD-006：list API 回傳 `items`/`page`/`per_page`/`total`，符合 Ch.4.1
- ✅ FR-CRUD-007~008：ResourceManifest 一份即可生成 CRUD，含 resourceKey/label/fields/defaultSort/perPage
- ✅ FR-CRUD-009：permissionKeys() 自動產生 `{resourceKey}:view/create/update/delete`
- ✅ FR-CRUD-010：CreateResource/UpdateResource/DeleteResource 均透過 EventBus emit resource.created/updated/deleted，payload 含 resource_type + resource_id
- ✅ Core QueryFilter 正確解析 page/per_page/sort（-field 降冪）/q/filter[field]，whitelist 過濾

### module-file-upload（Stage 5）
- ✅ FR-FILE-001：POST /api/files multipart
- ✅ FR-FILE-002：回傳 id/url/mime/size/original_name/meta
- ✅ FR-FILE-003：FileController.store 寫入 files 表
- ✅ FR-FILE-004：透過 StorageInterface，不綁 vendor
- ✅ FR-FILE-005/006：EventBus emit file.uploaded / file.deleted
- ✅ files 資料表欄位：id/original_name/path/url/mime/size/meta/uploaded_by/created_at

### module-export-csv（Stage 6）
- ✅ FR-EXPORT-001：UI Export 按鈕（stub 形式）
- ✅ FR-EXPORT-002：GET /admin/{resourceKey}/export
- ✅ FR-EXPORT-003/004/005：QueryFilter 套用 filter/sort/q
- ✅ FR-EXPORT-006：直接查詢資源表（lazy(500) stream），無額外匯出表
- ✅ UTF-8 BOM、CSV injection sanitize（=、+、-、@、\t、\r 前綴 '）
- ⚠️ **FR-EXPORT-001 UI 完全 stub**：export 按鈕未嵌入 ListPage component，前端無任何 Export 觸發入口，與 stage 4 UI stub 一致，但須記錄為技術債

---

## 2. 一致性（含 Stages 1-3 延續）

### 命名風格
- ✅ module code：module-crud-pages / module-file-upload / module-export-csv，kebab-case 一致
- ✅ namespace：Modules\Crud\ / Modules\File\ / Modules\Export\，Pascal-case 一致
- ✅ permission key：`{resourceKey}:view/create/update/delete`（Crud）、`files:view/delete`（File）、`{resourceKey}:export`（Export）格式一致
- ⚠️ **Export 的 export 權限未在 module.json permissions[] 宣告**：ExportController 使用 `{resourceKey}:export` 做 Gate 檢查，但 module-export-csv 的 module.json permissions 陣列為空，導致 PermissionCatalogController 無法列舉此權限點，RBAC UI 無法勾選

### 事件命名
- ✅ resource.created/updated/deleted 符合 Ch.24.1 `resource.action.past_tense` 格式
- ✅ file.uploaded/deleted 符合格式
- ✅ UpdateResource 只在 isDirty() 時 emit（state-aware），符合設計原則
- ✅ emit 時機：Action 完成後同步 emit（非 queued listener），符合 Stage 1~3 模式

### 錯誤碼
- ✅ Stage 4~6 全部改用 ErrorCodes 常數（FORBIDDEN 已加入 ErrorCodes，Meta-Review 1 必補項已完成）
- ✅ ResourceController、ExportController、FileController 均使用常數，無硬編字串殘留
- ✅ HTTP status code：401/403/404/413/415/422/500 對齊 Ch.33.1

### ServiceProvider 模式
- ✅ 三個 SP 均採用 afterResolving(ModuleRegistry) 模式，一致
- ✅ FileServiceProvider 有 loadMigrationsFrom，CrudSP / ExportSP 無（無 migration，正確）
- ⚠️ **ExportServiceProvider 缺 web route 載入**：spec FR-EXPORT-001 要求 ListPage Export 按鈕，目前 ExportSP.boot() 只載入 api.php（/admin/{resourceKey}/export 使用 api middleware）；若未來需要純 web 頁面的 Export 按鈕，SP 須補 web route

### 測試結構
- ✅ 三套 tests 均在 tests/Contract/ 下，命名 *ModuleTest.php，一致
- ✅ 均使用 RefreshDatabase + Sanctum::actingAs，結構一致
- ✅ ExportModuleTest 涵蓋：auth/permission guard、filter/sort/q、CSV injection sanitize，完整度高
- ⚠️ **UpdateResource state-aware 事件測試缺同一 request 的邊界**：dirty check 僅測 name 變更，未測多欄位 partial update 時所有欄未變的情境
- ⚠️ **FileModuleTest 缺 files:delete 權限守門測試**：非上傳者且無 files:delete 權限刪除他人檔案，應回 403，但測試只驗成功刪除

---

## 3. Core API 需求預測（Stage 7-15）

| 需求 | 觸發模組 | 現況 | 建議 |
|---|---|---|---|
| SeoMeta 表 lookup helpers | seo-basic（Stage 7） | 無 | Stage 7 自建，無需 Core |
| TrackingSlot shared data | tracking-slots（Stage 8） | 無 | 需 Inertia HandleInertiaRequests 補 shared props |
| I18n middleware | i18n（Stage 9） | 無 | 需 Core 提供 LocaleMiddleware 或 SP hook |
| Content model polymorphic | content（Stage 10） | 無 | 需確認 QueryFilter 支援 whereHas（現無） |
| AuditLog event hook | audit-log（Stage 15） | EventBus 支援多 listener | EventBus 已可擴展，無需修改 Core |
| Form::submit 事件 | form（Stage 11） | EventBus 已有 | 無需 Core 變動 |
| ThrottleException handler | audit-log upstream | Meta-Review 1 必補未完成 | 仍待實作 |
| **QueryFilter whereHas** | content/booking 有關聯欄位篩選 | 目前僅支援直接欄位，無關聯過濾 | Stage 10 前需擴充或文件化限制 |
| **StorageInterface S3 Adapter** | file-upload（S3 env） | LocalStorage 只 | Meta-Review 1 建議項，Stage 7 仍未做 |
| ApiResponse::resource() | 所有 detail/list 含 Resource transform | 目前回傳 raw toArray() | Stage 8+ 可能需要 Eloquent Resource 層 |

---

## 4. 假設衝突

### 假設 22 × ExportServiceProvider 路由順序
**PROJECT_STATE 假設 22**：ExportServiceProvider 必須先於 CrudServiceProvider 註冊，避免 wildcard `/api/{resourceKey}` 吃掉 export 路由。但現況 Export 路由路徑為 `/admin/{resourceKey}/export`，與 Crud 的 `/api/{resourceKey}` 完全不同 prefix，**不存在吞噬衝突**。假設 22 的描述有誤，需更正（實際風險：若未來 Export 移到 /api/，才需要注意順序）。

### 假設 23 × lazy() vs chunkById()
**假設 23**：CSV 匯出使用 `chunkById(500)`。**實際實作**：使用 `lazy(500)` 並搭配額外 `orderBy(primaryKey)` 作為 tiebreaker。lazy() 底層仍走 chunk cursor，行為等效但可同時保留使用者 sort 順序，優於假設中的 chunkById。假設描述應更新為 lazy(500)。

### 假設 24 × emits=[]
**假設 24**：`export.generated` 事件不發（Ch.7.4 emits=[]）。實作正確，module.json emits 為空陣列，無衝突。

### 隱藏衝突：Export permission 未在 module.json 宣告 vs RBAC catalog
ExportController 使用動態 `{resourceKey}:export` 權限，但這些權限點不在任何 module.json permissions[] 中。PermissionCatalogController（Stage 3）彙總所有模組 permissions[]，若缺漏，RBAC 後台無法正確顯示與分配 export 權限。需要明確文件化此行為，或改由 ResourceManifest.permissionKeys() 加入 export action。

---

## 5. Meta-Review 1 跟催

| 必補項 | 狀態 | 說明 |
|---|---|---|
| FORBIDDEN 加入 ErrorCodes | ✅ 已完成 | ErrorCodes::FORBIDDEN 已存在，各 controller 使用常數 |
| ThrottleRequests 自訂 handler（RATE_LIMITED 格式） | ❌ 未完成 | 至 Stage 6 結束仍未自訂；throttle:auth 超限仍回 Laravel 預設 429 格式，不含 code 欄位 |
| soft-deleted user 登入測試 | ❌ 未補 | |
| anonymized user 角色指派守門 | ❌ 未補 | |
| slug 重複衝突測試 | ❌ 未補 | |
| 建立 QueryFilter | ✅ 已完成 | App\Core\QueryFilter 完整實作，Stage 4/6 均使用 |

---

## 總評

- **一致性評分 8/10**（主要扣分：Export permission 未在 module.json 宣告、FileModuleTest 缺 403 守門測試、假設 22 描述有誤）
- **必補（Stage 7 前）：**
  1. **module-export-csv module.json** 補 `"export"` action 說明或於 ResourceManifest.permissionKeys() 加入 `{resourceKey}:export`，使 RBAC catalog 可列舉
  2. **自訂 ThrottleRequests handler**（Meta-Review 1 遺留）：超限回傳 `{ code: "RATE_LIMITED", message, request_id }` 格式
  3. 更正 PROJECT_STATE 假設 22（Export 路由 prefix 不衝突）、假設 23（lazy 而非 chunkById）
- **建議補（可延）：**
  1. FileModuleTest 補「非上傳者無 files:delete 權限刪除他人檔案 → 403」測試
  2. UpdateResource 補多欄位全未變 → 不 emit 的邊界測試
  3. StorageInterface S3 Adapter（Stage 7 前若有 S3 需求）
  4. QueryFilter 補 whereHas 關聯過濾，或明確文件化不支援，避免 Stage 10 content/booking 踩坑
  5. 補齊 Meta-Review 1 遺留測試（soft-deleted 登入、anonymized 角色、slug 衝突）
