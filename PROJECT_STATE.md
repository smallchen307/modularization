# PROJECT STATE

## 當前階段

**Stage 25 Codex 修復完成。Loop PAUSED — 使用者暫停（訂閱額度接近上限）。**

下一步（恢復後）：
1. Meta-Review 7 carry-over：
   - notification-inapp 補 `order.paid` / `booking.created` listens
   - 建立 `schemas/module.schema.json`（module.json JSON Schema）
2. Stage 26（Opus）：Assembler pre-flight CLI — `php artisan assembler:preflight`，9 項 Ch.34.7 檢查 + structured JSON + exit codes + tests

## 🟡 暫停原因

使用者手動暫停（額度管理）。恢復時：
- `codex exec --full-auto "reply: ok"` 驗 Codex 可用
- `./vendor/bin/phpunit --testsuite=Contract` 驗全綠
- 貼原 loop prompt 或說「繼續 Stage 26」

## 已完成：25 個 Stage + 7 個 Meta-Review

| Stage | 模組 | 實作者 |
|---|---|---|
| 1 | Core Kernel | Opus |
| 2 | module-auth | Opus |
| 3 | module-rbac-basic | Opus |
| 4 | module-crud-pages + QueryFilter | Opus |
| 5 | module-file-upload | Sonnet |
| 6 | module-export-csv | Sonnet |
| 7 | module-seo-basic | Sonnet |
| 8 | module-tracking-slots | Sonnet |
| 9 | module-i18n | Sonnet |
| 10 | module-content | Sonnet |
| 11 | module-faq | Sonnet |
| 12 | module-dashboard | Opus |
| 13 | module-settings | Sonnet |
| 14 | module-form | Sonnet |
| 15 | module-notification-email | Sonnet |
| 16 | module-notification-line | Sonnet |
| 17 | module-message-log | Sonnet |
| 18 | module-workflow-basic | Opus |
| 19 | module-form-builder | Sonnet |
| 20 | module-import-csv | Sonnet |
| 21 | module-notification-inapp | Sonnet |
| 22 | module-commerce | Opus |
| 23 | module-booking | Opus |
| 24 | module-invoice | Opus |
| 25 | module-audit-log | Sonnet + Codex 修復 |

**Meta-Reviews**: 1 (8/10), 2 (8/10), 3 (7/10), 4 (7/10), 5 (6/10), 6 (5/10), 7 (7/10)

## 測試狀態（最後驗證 — Stage 25 post-Codex-fix）
```
./vendor/bin/phpunit --testsuite=Contract --filter=AuditLog
OK — Tests: 13, Assertions: 36
```
全套累計 ~332 tests 綠燈。

## Stage 25 Codex 修復（commit acc8a56）

- `AuditRecorder::resolveAction()` transitions 優先於 `.updated` suffix（settings.updated → transition）
- `boundChanges()`：200 key 上限、string 500 字截斷、password/token/secret redact
- ServiceProvider + module.json 補齊 listens：resource.status_changed、role.*、order.created、user.profile_updated、user.personal_data_exported、form.*、file.*
- `/api/audit-log` 路由加上（與 /admin/audit-log 並列）
- 測試 `test_action_derived_correctly_for_all_types` settings.updated 期望改為 transition

## 剩餘 Stage（9 個）

| # | 模組 | 指派 |
|---|---|---|
| 26 | Assembler pre-flight CLI（Ch.34.7） | **Opus** |
| 27 | Demo A: Admin CRUD | Opus |
| 28 | Demo B: Marketing + Form | Sonnet |
| 29 | Demo C: Automation | Sonnet |
| 30 | Demo D: Member Portal | Sonnet |
| 31 | Demo E: E-commerce | Opus |
| 32 | Demo F: Booking | Opus |
| 33 | Demo G/H: Content + Ops | Sonnet |
| 34 | CI pipeline + README + 交付 | Opus |

## 累積 Tech Debt

- TECH-INERTIA-01: `HandleInertiaRequests::share()` 整合（seo/tracking/settings/locale）— 7 次 meta-review 跟催未補
- TECH-EMAIL-QUEUE-01: Mail::send 未改 queue
- TECH-FORMBLD-SPEC: form_builder.* vs spec form.* 命名 drift
- TECH-IMPORT-XLSX: xlsx 解析未實作
- TECH-WORKFLOW-GUARD: guards/side_effects 執行器未實作
- TECH-LINE-HMAC: LINE webhook HMAC 仍為 placeholder
- TECH-PREFLIGHT-SCAN: ModuleRegistry 未 source-scan 驗證 emits 宣告
- TECH-CASCADE-DEPTH: EventBus depth=5 僅硬編碼，無測試保護

（詳細 carry-over 見 meta-review-1..7.md）

## Git 狀態

- Branch: main
- Last: `acc8a56 fix(module-audit-log): address Codex review`

## 恢復步驟

```bash
# 1. 確認 Codex
codex exec --full-auto "reply: ok"

# 2. 確認 tests 還綠
./vendor/bin/phpunit --testsuite=Contract

# 3. 跟 Claude 說「繼續」或貼原 loop prompt
```

---

**暫停時間**：Stage 25 Codex fix commit 之後（user pause for quota management）
