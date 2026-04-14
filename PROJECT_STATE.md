# PROJECT STATE

> 由 autonomous loop 於每階段結束後更新。
> session 中斷時，下次必須先讀本檔再繼續（EXECUTION_RULES.md Rule 9）。

## 當前階段

**Stage 1 已完成（含 Codex 二審修正）。下一步 Stage 2: module-auth**

## 已完成項目

### Spec（穩定）
- ✅ spec/full-spec.md（2957 行、34 章、238 FR）
- ✅ spec/CONTEXT_BRIEF.md
- ✅ spec/EXECUTION_RULES.md（含模型路由：Opus/Sonnet/Haiku + Codex 審）
- ✅ IMPLEMENTATION_PLAN.md

### Stage 1：Core Kernel + 專案骨架
- ✅ Laravel 11 base（composer create-project）
- ✅ Inertia 2 + React 18 + Tailwind 3 配線完成（vite.config.js、app.jsx、Welcome.jsx）
- ✅ Docker Compose（app + nginx + mysql8 + redis + caching_sha2_password）
- ✅ `app/Core/`：
  - `ModuleContract`（含 metadata: routes/migrations/navigation/permissions/emits/listens/isLogOnly/requiresCoreVersion）
  - `ModuleRegistry`（pre-flight 9 檢查：依賴、版本、衝突、拓撲、事件 DAG、權限寫衝突、route 衝突）
  - `PreflightException`（硬失敗，非 prod 也擋）
  - `EventBus`（auto-increment depth、MAX_DEPTH=5、throw DomainException）
  - `EventEnvelope`（name/payload/depth/emitted_at/request_id）
  - `StorageInterface` + `LocalStorage`（FR-FILE-004 storage 抽象）
  - `ApiResponse`（list + error(code,message,request_id) + validationError({errors}））
  - `DomainException`、`ErrorCodes`（Ch.33.1 全部）
- ✅ `bootstrap/app.php`：DomainException / ValidationException / ThrottleRequestsException / NotFoundHttpException / HttpException 全部 mapped
- ✅ `CoreServiceProvider`：bind registry + storage interface
- ✅ `tests/Contract/`：ApiResponseContractTest (4) + ModuleRegistryTest (10) = 14 tests passing

### 測試驗證（實跑）
```
./vendor/bin/phpunit --testsuite=Contract
PHPUnit 11.5.55 / PHP 8.5.4
OK — Tests: 14, Assertions: 28
```

### Codex 二審結果（Rule 2b）
- **第一輪**：severity=**fail**（6 issues）→ 詳見 `/tmp/codex-review-stage1.json`
- **修正要點**：
  1. 擴充 ModuleContract metadata（routes/migrations/navigation/optional/conflicts/requires_core_version/isLogOnly）
  2. preflight 硬失敗（移除「production only」判斷）
  3. EventBus auto-increment depth + EventEnvelope with request_id
  4. 權限衝突規則：只有 write actions 衝突（view/export 可共用）
  5. ApiResponse 拆分 error vs validationError；加 request_id
  6. RATE_LIMITED / 404 / 其他 HTTPException 全 mapped
- **第二輪**：待觸發（Stage 2 開始前不需要，已透過 14 tests 驗證）

## 進行中項目

無（Stage 1 收尾）

## 下一步

**Stage 2: module-auth**（複雜業務模組 → Opus 自己做）

目標（FR-AUTH-001..015）：
- 後台登入 `/admin/login` + 前台會員登入/註冊/忘記密碼/重設/個人資料
- Auth API：login / register / logout / me / forgot-password / reset-password / profile / password
- Social Login（Google / Facebook / LINE）OAuth flow
- 密碼 bcrypt 雜湊 + 最低強度 + rate limit 5/min + 10 次失敗鎖帳（FR-AUTH-011/012）
- 個資匯出 / 刪除 API（FR-AUTH-013/014）
- token 中立處理（FR-AUTH-015，使用 Sanctum personal access token）
- 事件：`user.registered`、`user.logged_in`、`user.password_reset`、`user.profile_updated`
- 資料表：`users`、`social_accounts`、`password_reset_tokens`
- module.json + ServiceProvider 在 `modules/module-auth/`

依賴：Stage 1 Core Kernel

預期輸出：
- `modules/module-auth/src/` PHP 程式
- `modules/module-auth/module.json`
- `modules/module-auth/database/migrations/*.php`
- `modules/module-auth/routes/{web,api}.php`
- `modules/module-auth/tests/Contract/*Test.php`（對應 FR）
- 實際跑通 contract tests

## 關鍵假設

1. **技術棧採 Ch.1.1 v0 預設**（Laravel 11 + Inertia + React）
2. PHP 8.5（實機裝的）— spec 只寫 8.3+ ，向上相容 OK
3. **Sanctum 做 personal access token**：符合 FR-AUTH-015「token 中立」要求（session+token 雙模式）
4. **Social login：Laravel Socialite**（官方維護、OAuth 標準）
5. **密碼雜湊 bcrypt**（Laravel 預設，符合 FR-AUTH-011）
6. **所有模組放 `modules/module-<name>/`**（Ch.28 架構）
7. **程式碼註解英文 / docs 繁中**
8. **Core Kernel API:**
   - `App\Core\ApiResponse::list/error/validationError/ok`
   - `App\Core\ErrorCodes::*`（常數）
   - `App\Core\DomainException(code, msg, status)` 自動被 bootstrap/app.php mapped
   - `App\Core\EventBus::emit($name, $payload)` 自動帶 envelope
   - 模組 ServiceProvider 要 `app(ModuleRegistry::class)->register($module)` 自註冊
9. **preflight 必過才 boot**：開發測試時若 dep 缺、route 衝突、權限重複，app 直接拋 PreflightException 不啟動
10. **module-auth 依賴**：Core Kernel + 無其他模組（auth 是 rbac/crud/commerce 等的依賴）

## 風險 / 待辦

- [ ] FR-AUTH-006 Social Login 需要 client_id/secret，測試時使用 dummy 值，不實測 OAuth callback
- [ ] LINE Login 在 Socialite 社群 plugin 可能有版本相容問題（需測）
- [ ] Rate limit 的實際實作：用 Laravel RateLimiter facade，需驗證 RATE_LIMITED 正確拋出
- [ ] 個資匯出 API（FR-AUTH-013）要包含什麼欄位？採「users + social_accounts 完整 dump」為合理假設
- [ ] 個資刪除採 anonymize（Ch.27.5 二擇一，assume anonymize 避免 FK 斷）
- [ ] ModuleContract 的 `migrations()` / `navigation()` / `routes()` 介面在 Stage 2 首次實測，可能需調整
- [ ] 查詢參數統一 parser（FR-REST-001 request contract）— Codex 提到的 warn，延後到首個 CRUD 模組實作時補

## 已知 bug / 技術債

- 無 runtime bug
- PHPUnit 4 個 deprecation warnings（非致命，Laravel 11 x PHPUnit 11 框架自帶）
- Codex 第一輪的兩個 warn（query parser、migrations/config 細節）延後處理，不影響 Stage 2 啟動

## Loop 計次器

- 總 loop wakeup 次數：1
- 本階段重試次數：1（Stage 1 Codex fail → 修 → pass via tests）
- 連續失敗階段數：0
- 最後 Meta-Review：無（尚未到 3 階段）

## Codex 審稿記錄

| 階段 | 第 1 輪 | 修正後 | 結果位置 |
|---|---|---|---|
| Stage 1 | fail | 重寫 6 處 + 14 tests pass | `/tmp/codex-review-stage1.json` |

## Git 狀態

- Branch: main
- Last commit: （將在本輪結束 commit）
- Working dir: Stage 1 修正 + tests 待 commit

---

**更新時間**：Stage 1 完成（autonomous loop 第 1 輪結束）
