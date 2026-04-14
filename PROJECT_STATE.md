# PROJECT STATE

> 由 autonomous loop 於每階段結束後更新。
> session 中斷時，下次必須先讀本檔再繼續（EXECUTION_RULES.md Rule 9）。

## 當前階段

**Stage 3 module-rbac-basic 已完成（含 Codex 二審 + Meta-Review 1 修正）。下一步 Stage 4: module-crud-pages**

## 已完成項目

### Stage 1 Core Kernel（commit 27d3785 + b055895）
### Stage 2 module-auth（commit 69a73d6 + 2eec690）
### Stage 3 module-rbac-basic（commit 572cb25 + b3cad0e）
- `modules/module-rbac-basic/`：module.json / Module / RbacServiceProvider / PermissionChecker / HasRoles trait / CheckPermission middleware
- Models: Role / RolePermission
- Actions: CreateRole / UpdateRole（system role permission-freeze）/ AssignRole（state-aware event）/ RevokeRole（同）
- Controllers: RoleController (CRUD) / UserRoleController (assign/revoke) / PermissionCatalogController
- Migrations: roles / role_permissions / user_roles
- Seeder: super_admin / admin / member 三個 canonical roles
- Events: role.created / role.updated / role.deleted / user.role_assigned / user.role_revoked
- User model 加 HasRoles trait（hasPermission / hasRole / permissionKeys）
- Gate::before wildcard 整合 can:<perm>
- 『*』wildcard for super_admin 可透過 API 設定

### Meta-Review 1（stages 1-3）— `meta-review-1.md`
- **8/10 一致性**，可繼續 Stage 4
- 必補已修：
  - ErrorCodes 新增 UNAUTHORIZED / FORBIDDEN / HTTP_ERROR 常數
  - CheckPermission / PersonalData / Social 全改用 ErrorCodes 常數（不再硬編字串）
  - bootstrap/app.php 補 AuthenticationException → UNAUTHORIZED 401（auth:sanctum 缺 token 也回契約 shape）
  - ThrottleRequestsException 改中文訊息
- 建議項（可延後）：
  - QueryFilter 統一 list 查詢（Stage 4 實作時補）
  - soft-deleted user login test / anonymized user role test / slug collision test（延後）
  - UI pages 等 Stage 27+ Demo

### 測試驗證（實跑）
```
./vendor/bin/phpunit --testsuite=Contract
OK — Tests: 44, Assertions: 113 (core 14 + auth 17 + rbac 13)
```

### Codex 二審記錄
- Stage 1: fail → 修 → pass
- Stage 2: fail → 修必修 / 接受 UI tech debt → 31 tests pass
- Stage 3: fail（UI stubs）+ 2 warn（event state-aware + wildcard）→ 修 warn → 44 tests pass

## 進行中項目

無

## 下一步

**Stage 4: module-crud-pages**（複雜業務 → Opus）

目標（FR-CRUD-*, Ch.7.2）：
- 動態資源 CRUD：`GET/POST/PUT/DELETE /admin/resources/:resourceKey`
- resource manifest 機制（每個 resource 定義欄位 / 驗證 / 狀態機 / UI 樣式）
- 前端動態生成 ListPage / FormPage（React）
- 與 module-rbac 整合：每個 resource 自動產生 :view :create :update :delete 權限點
- 事件：`resource.created`、`resource.updated`、`resource.deleted`
- 依賴 module-auth、module-rbac-basic

**另外 Stage 4 開頭建議先補 core QueryFilter**（Meta-Review 1 建議），用於 FR-REST-001 request parser。

## 關鍵假設（累積）

（見 Stage 1+2+3 合併；新增：）

11. **HasRoles trait on User**: module-rbac provides, App\Models\User 直接 use
12. **PermissionChecker '*' wildcard**: super_admin 用 `permission_key='*'` 免除所有檢查
13. **事件 state-aware**: assign/revoke 只在真的改動時 emit（Ch.24 要求）
14. **ErrorCodes 擴充**: UNAUTHORIZED/FORBIDDEN/HTTP_ERROR 已加入；AuthenticationException 已對映

## 風險 / 待辦

（tech debt 清單延續 Stage 2，新增）

- [ ] TECH-RBAC-01: 完整 React UI /admin/roles + /admin/roles/:id — Stage 27+ Demo
- [ ] TECH-RBAC-02: 使用者編輯頁角色欄位（FR-RBAC-003）— Stage 27+
- [ ] TECH-CORE-01: QueryFilter helper for FR-REST-001 list 查詢 — Stage 4 開頭補
- [ ] TECH-CORE-02: 測試覆蓋缺口（soft-deleted login / anonymized role / slug collision）— 累積後補

## 已知 bug / 技術債

無 runtime bug。

## Loop 計次器

- 總 loop wakeup 次數：3
- 本階段重試次數：1（Codex fail + warn fix → pass）
- 連續失敗階段數：0
- 最後 Meta-Review：1（stages 1-3 已完成，下次 Stage 6 結束後做 Meta-Review 2）

## Codex 審稿記錄

| 階段 | 初審 | 修正後 | 結果位置 |
|---|---|---|---|
| Stage 1 | fail(6) | 14 tests pass | `/tmp/codex-review-stage1.json` |
| Stage 2 | fail(7) | 31 tests pass | `/tmp/codex-review-stage2.json` |
| Stage 3 | fail(2 UI) + warn(2) | 44 tests pass | `/tmp/codex-review-stage3.json` |

## Git 狀態

- Branch: main
- Recent commits:
  - `b3cad0e` fix(core): align FORBIDDEN/UNAUTHORIZED constants + AuthenticationException handler
  - `572cb25` fix(module-rbac-basic): address Codex warnings
  - `32b37b2` feat(module-rbac-basic): implement FR-RBAC-001..009

---

**更新時間**：Stage 3 + Meta-Review 1 完成（autonomous loop 第 3 輪結束）
