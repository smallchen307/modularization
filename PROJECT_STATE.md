# PROJECT STATE

> 由 autonomous loop 於每階段結束後更新。
> session 中斷時，下次必須先讀本檔再繼續（EXECUTION_RULES.md Rule 9）。

## 當前階段

**Stage 2 已完成（含 Codex 二審修正）。下一步 Stage 3: module-rbac-basic**

## 已完成項目

### Spec
- ✅ full-spec.md / CONTEXT_BRIEF / EXECUTION_RULES（含模型路由 Opus/Sonnet/Haiku + Codex）
- ✅ IMPLEMENTATION_PLAN.md（34 階段）

### Stage 1：Core Kernel（commit 27d3785 + b055895）
- Laravel 11 + Inertia 2 + React 18 + Tailwind 3 + Docker Compose
- `app/Core/`：ModuleContract（完整 metadata）、ModuleRegistry（9 pre-flight）、EventBus（auto-depth）、EventEnvelope、ApiResponse、ErrorCodes、DomainException、StorageInterface/LocalStorage、PreflightException

### Stage 2：module-auth（commit 2eec690）
- `modules/module-auth/` 結構：module.json + src/Module.php + AuthServiceProvider
- Migrations：users 擴充（phone_raw/e164、avatar_file_id、is_active、last_login_at、failed_login_attempts、locked_until、anonymized_at、softDeletes）+ social_accounts
- Actions：RegisterUser / LoginUser（timing-attack dummy hash + 10-fail lock 30min + ACCOUNT_LOCKED 403）/ UpdateProfile / UpdatePassword / ExportPersonalData / AnonymizeUser
- Controllers：AuthController（8 endpoints） / PersonalDataController（export+destroy + password reverify）/ SocialController（Socialite redirect/callback/unlink + 只在 provider 給 email 時 merge）
- Requests：Register/Login/ForgotPassword/ResetPassword/UpdateProfile/UpdatePassword/PersonalData（all w/ Password::min(8)->letters->numbers）
- Sanctum HasApiTokens on User + SoftDeletes
- RateLimiter: `auth` 5/min/IP（FR-AUTH-012）
- Events: user.registered / user.logged_in / user.password_reset / user.profile_updated / user.personal_data_exported / user.anonymized
- Route stubs for /login /register /member/* /admin/login（Inertia Welcome placeholders，Stage 27+ 完成）

### 測試驗證（實跑）
```
./vendor/bin/phpunit --testsuite=Contract
OK — Tests: 31, Assertions: 78 (core 14 + auth 17)
```

### Codex 二審結果
- Stage 1 第一輪：fail（6 issues）→ 修 → 14 tests pass
- Stage 2 第一輪：fail（7 issues）→ 修關鍵項 + 接受非關鍵為 tech debt → 31 tests pass

## 進行中項目

無

## 下一步

**Stage 3: module-rbac-basic**（複雜業務模組 → Opus 自己做）

目標（FR-RBAC-*, Ch.7.11）：
- 後台 `/admin/roles`、`/admin/users/:id/roles`
- API：`GET/POST /api/roles`、`POST /api/users/:id/roles`
- 權限資料模型：`roles`、`permissions`、`role_permissions`、`user_roles`
- resource:action 格式（Ch.25），與 ModuleRegistry::WRITE_ACTIONS 對齊
- Middleware：`rbac:permission` gate
- 事件：`role.assigned`、`role.revoked`、`permission.granted`
- 依賴 module-auth

## 關鍵假設

1. **技術棧**: Laravel 11, PHP 8.5, Inertia 2, React 18, MySQL 8, Redis
2. **Token 機制**：Sanctum personal access token（FR-AUTH-015 中立）
3. **密碼雜湊**: bcrypt via Laravel 預設 + Password::min(8)->letters->numbers
4. **個資刪除策略**: anonymize（保 FK 不斷，Ch.27.5 二擇一）
5. **模組目錄**: `modules/module-<name>/`，namespace `Modules\<Pascal>\`
6. **Core API**：
   - `App\Core\ApiResponse::list/error/validationError/ok`
   - `App\Core\ErrorCodes` 常數（新增 INVALID_CREDENTIALS、RESET_TOKEN_INVALID）
   - `App\Core\DomainException(code, msg, status)` 自動 map 為 ApiResponse::error
   - `App\Core\EventBus::emit($name, $payload)` 自動帶 envelope
   - 模組 ServiceProvider 用 `afterResolving(ModuleRegistry::class)` 自註冊
7. **Pre-flight 必過才 boot**（開發測試都一樣硬失敗）
8. **社交登入 SSO merge**：只有 provider 回 email 時才以 email 合併，避免 null-email 拉錯帳號
9. **帳號鎖**：10 次失敗鎖 30 分鐘 + HTTP 403 + ACCOUNT_LOCKED
10. **Stage 2 接受的 tech debt**（見下方待辦）

## 風險 / 待辦

### Tech debt（Stage 2 Codex 審提出，接受延後）
- [ ] TECH-AUTH-01: 完整 React UI pages (login/register/member/admin) — Stage 27+ Demo 時做
- [ ] TECH-AUTH-02: /admin/settings/oauth 持久化設定 UI — 依賴 module-settings（Stage 13）
- [ ] TECH-AUTH-03: Admin-specific auth gating — 依賴 module-rbac（Stage 3，即將開始）
- [ ] TECH-AUTH-04: OAuth access_token/refresh_token at-rest encryption — 等 module-settings
- [ ] TECH-AUTH-05: Audit log side-effects — 等 module-audit-log（Stage 24），事件已發出
- [ ] TECH-AUTH-06: Sanctum token expiry 可選配置 — v0 接受 no-expire
- [ ] TECH-AUTH-07: password_reset_tokens migration ownership — 目前靠 Laravel skeleton，module.json 已聲明 migration 清單中未含（可之後補 no-op 宣告）

### Open risks
- [ ] Laravel 11 + PHPUnit 11 deprecation warnings（4 個、非 blocking）
- [ ] LINE Login provider 需要額外 socialite-providers 套件（使用時才安裝）
- [ ] query parser for list endpoints（FR-REST-001 request side）— Stage 4 CRUD 時補

## 已知 bug / 技術債

無 runtime bug。tech debt 全列於上。

## Loop 計次器

- 總 loop wakeup 次數：2
- 本階段重試次數：1（Codex fail → 修 → pass）
- 連續失敗階段數：0
- 最後 Meta-Review：無（下次 Stage 3 完成後做第 1 次 meta-review，對應 Rule 7「3-5 階段」）

## Codex 審稿記錄

| 階段 | 第 1 輪 | 修正後 | 結果位置 |
|---|---|---|---|
| Stage 1 | fail (6) | 14 tests pass | `/tmp/codex-review-stage1.json` |
| Stage 2 | fail (7) | 必修 5 項修正、2 項 tech debt；31 tests pass | `/tmp/codex-review-stage2.json` |

## Git 狀態

- Branch: main
- Recent commits:
  - `2eec690` fix(module-auth): address Codex review
  - `69a73d6` feat(module-auth): implement FR-AUTH-001..015
  - `b055895` fix(stage-1): address Codex review
  - `27d3785` feat(stage-1): core kernel

---

**更新時間**：Stage 2 完成（autonomous loop 第 2 輪結束）
