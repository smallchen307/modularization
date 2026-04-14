# Meta-Review 1 (Stages 1-3)

> 審查時間：2026-04-14｜審查範圍：Core Kernel、module-auth、module-rbac-basic

---

## 1. Spec 對齊度

### Core Kernel（Stage 1）
- ✅ ModuleContract 完整實作（code/version/dependencies/emits/listens/permissions/routes/migrations/navigation/isLogOnly/boot）
- ✅ ModuleRegistry 9 pre-flight checks（依賴、版本、衝突、拓撲、事件 DAG 等）對齊 Ch.34.7
- ✅ ApiResponse 四方法（list/error/validationError/ok）對齊 Ch.4.1/4.2
- ✅ ErrorCodes 常數涵蓋 Ch.33.1 全部錯誤碼
- ✅ EventBus + EventEnvelope（auto-depth）對齊 Ch.24/34.1
- ✅ StorageInterface / LocalStorage 實作

### module-auth（Stage 2）
- ✅ FR-AUTH-001~015 全部有對應實作（login/register/logout/me/forgot/reset/profile/password/social/export/anonymize）
- ✅ FR-AUTH-011 bcrypt + Password::min(8)->letters->numbers
- ✅ FR-AUTH-012 5/min/IP rate limit + 10 次鎖帳 30 分鐘 + ACCOUNT_LOCKED 403
- ✅ FR-AUTH-013/014 個資匯出 + anonymize + 密碼二次驗證
- ✅ FR-AUTH-015 TOKEN_EXPIRED 正確回傳
- ⚠️ FR-AUTH-001~003 UI 頁面（admin/login、member/*）為 Inertia stub，接受延後至 Stage 27（TECH-AUTH-01）
- ⚠️ FR-AUTH-008 /admin/settings/oauth 設定持久化未做（TECH-AUTH-02/04），接受延後至 Stage 13

### module-rbac-basic（Stage 3）
- ✅ FR-RBAC-004 API CRUD（GET/POST/PUT/DELETE /api/roles）
- ✅ FR-RBAC-005 GET /api/permissions 動態彙總所有已安裝模組權限點
- ✅ FR-RBAC-006 resource:action 格式一致
- ✅ FR-RBAC-007 can: middleware + Gate::before wildcard
- ✅ FR-RBAC-008 DoD 端對端驗證（assign → hasRole → hasPermission）
- ✅ FR-RBAC-009 三表（roles/role_permissions/user_roles）+ 事件齊全
- ⚠️ FR-RBAC-001~003 後台 UI（/admin/roles、使用者角色欄位）為 stub，與 auth UI 同步延後至 Stage 27
- ⚠️ FR-RBAC-009 spec 列出 role.assigned／role.revoked，module.json 改用 user.role_assigned／user.role_revoked（語意更清晰，但與 spec 字面有出入，需確認後續模組監聽名稱一致）

---

## 2. 一致性

### 命名風格
- ✅ module code：`module-auth`、`module-rbac-basic`，kebab-case 一致
- ✅ namespace：`Modules\Auth\`、`Modules\Rbac\`，Pascal-case 一致
- ✅ table name：users / social_accounts / roles / role_permissions / user_roles，snake_case 一致
- ✅ permission key：`users:view`、`roles:manage`，resource:action 格式一致
- ⚠️ 事件命名不完全一致：module-auth 用 `user.X`（user.registered、user.logged_in），module-rbac 用 `role.X` + `user.role_X`。`user.role_assigned` 命名合理，但需確保下游模組（audit-log、notification）監聽相同名稱

### ModuleContract 填寫
- ✅ 兩個模組均從 module.json 動態載入（Module.php 結構完全一致）

### Controller 回應
- ✅ 全部使用 ApiResponse（list/ok/error/validationError）

### DomainException 錯誤碼
- ✅ auth 模組：INVALID_CREDENTIALS / ACCOUNT_LOCKED / TOKEN_EXPIRED 均使用 ErrorCodes 常數
- ❌ `FORBIDDEN` 字串在兩處直接硬編碼（CheckPermission middleware、PersonalDataController），**未收入 ErrorCodes**，屬未記錄技術債

---

## 3. 技術債評估

### 已記錄（TECH-AUTH-01~07）
- ✅ 全部有明確的解除依賴（Stage 13、Stage 24、Stage 27），具備合理性

### 未記錄的隱藏技術債
1. **TECH-HIDDEN-01**：`FORBIDDEN` 錯誤碼未加入 ErrorCodes，且未在 Ch.33.1 定義；目前 CheckPermission 和 PersonalDataController 硬寫字串，與 spec 不對齊
2. **TECH-HIDDEN-02**：`throttle:auth` middleware 回傳 Laravel 預設 429 JSON（不含 `code: RATE_LIMITED` 欄位），不符合 Ch.33.1 / FR-REST-004 標準錯誤格式；需自訂 ThrottleRequests handler
3. **TECH-HIDDEN-03**：LoginUser 雖以 SoftDeletes 隱含排除已刪除使用者（User::query() 預設 whereNull(deleted_at)），但未明確過濾 `deleted_at`；若未來移除 SoftDeletes 或改用 hard delete，行為會靜默變更，應加明確 guard

---

## 4. 測試覆蓋缺口

### 已覆蓋
- ✅ 登入成功、密碼錯誤、鎖帳、dummy hash timing、TOKEN_EXPIRED
- ✅ 角色建立事件、系統角色不可刪、指派/撤銷角色、super_admin wildcard、Gate hook

### 缺口
1. **soft-deleted user 嘗試登入**：User 被 soft delete 後，LoginUser 能否正確拒絕？（目前 SoftDeletes 隱含排除，但缺測試明確驗證此行為）
2. **anonymized user 被指派角色**：AssignRole 是否應拒絕 anonymized_at 不為 null 的使用者？目前無測試也無守門邏輯
3. **角色名稱重複（slug 唯一）衝突**：CreateRole 遇到重複 slug 應回傳 CONFLICT，缺邊界測試
4. **user.role_revoked 事件**：module.json 宣告發出此事件，module-auth 的 `user.anonymized` 後應撤銷所有角色，目前缺整合測試
5. **permission catalog 去重**：若兩個模組宣告同一 permission key，PermissionCatalogController 的 seen[] 邏輯正確，但缺測試覆蓋
6. **API rate limit 格式**：throttle:auth 超限後回傳格式是否含 `code: RATE_LIMITED` 未被測試

---

## 5. Core API 建議

後續 Stage 4（crud-pages）、Stage 5（file）、Stage 14（seo）、Stage 22（commerce）預期需要：

1. **QueryBuilder Helper**：FR-REST-001 要求 `?sort=&q=&filter[field]=value` 解析，目前 RoleController::index 只做 per_page，crud-pages 需要完整查詢解析器；建議 Stage 4 前加入 `App\Core\QueryFilter`（解析 q / sort / filter[]，回傳 Eloquent scope）
2. **ThrottleExceptionHandler**：自訂 Handler，將 Laravel 的 ThrottleRequestsException 轉換為 `ApiResponse::error('RATE_LIMITED', ..., 429)`，確保符合 FR-REST-004
3. **Paginator Resource 標準化**：目前 ApiResponse::list() 接受 LengthAwarePaginator，但 items() 回傳原始 Eloquent，後續 crud-pages 需要 Resource transform，建議加入 `ApiResponse::resource()` 覆用層
4. **AuditLog 事件 Hook**：Stage 24 前，EventBus 可考慮預留 middleware 鉤點，讓 audit-log 模組在不修改 Core 的前提下訂閱所有事件
5. **StorageInterface S3 Adapter**：Stage 5（file-upload）需要 S3；LocalStorage 的介面設計已符合，但需補 S3Storage 實作（可於 Stage 5 完成，無需提前）

---

## 總評

- **一致性評分 8/10**（主要扣分：FORBIDDEN 未收入 ErrorCodes、throttle 回傳格式不合規、事件命名有小幅偏差）
- **可繼續 Stage 4 嗎：Yes-with-notes**
- **必補項（Stage 4 前）：**
  1. 將 `FORBIDDEN` 加入 `ErrorCodes`，並修正 CheckPermission middleware 與 PersonalDataController 使用常數
  2. 自訂 ThrottleRequests exception handler，使超限回傳 `{ code: "RATE_LIMITED", ... }` 格式
- **建議補項（不影響 Stage 4）：**
  1. 補 soft-deleted user 登入測試、anonymized user 角色指派守門測試、slug 重複衝突測試
  2. Stage 4 實作時同步建立 `App\Core\QueryFilter`（FR-REST-001 查詢解析器）
  3. 確認後續模組監聽事件名稱與 `user.role_assigned` / `user.role_revoked` 一致，於 IMPLEMENTATION_PLAN 備註
