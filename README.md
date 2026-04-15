# Modularization — 台灣接案模組母倉

![CI](https://github.com/smallchen307/modularization/workflows/CI/badge.svg)

**這個 repo 是模組母倉（registry），不是應用程式**。要開新客戶專案，用 `./bin/assembler` 選配後產生獨立專案。

**技術基線（2026 baseline）**：Laravel 13.x · PHP 8.3+ · Inertia 3 · React 19 · Tailwind 4 · Vite 8 · PHPUnit 13。
舊版（Laravel 11 / Tailwind 3 / React 18 / Vite 6）已不再支援，請勿降版。

```bash
./bin/assembler list                                     # 看有哪些模組
./bin/assembler presets                                  # 看預設組合
./bin/assembler new ../client-foo --preset=demo-e        # 產電商專案
./bin/assembler new ../client-bar --modules=auth,content,seo-basic,settings
./bin/assembler new ../client-baz                        # 互動選配

cd ../client-foo
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate
php artisan serve
```

細節見 [`assembler/README.md`](assembler/README.md)。**不要 clone 整個 repo 當應用**。

## 架構亮點

- **模組化**：25 個獨立模組在 `modules/module-*/`，每個含 `module.json` manifest（PSR-4 `Modules\<Name>\`）
- **Assembler pre-flight**：`php artisan assembler:preflight` 一次跑完 Ch.34.7 九項檢查（schema / 依賴環 / 事件環 / 權限 / migration / 路由 / i18n / 台灣合規 / core 版本）
- **台灣合規**：MIG 4.0 電子發票、財政部 VAT checksum、7 天作廢期限、個資稽核（audit-log 強制 log-only）
- **事件驅動**：EventBus with depth=5 cascade guard，log-only 模組禁止 emit
- **8 Demo 全綠**：Admin CRUD / 行銷表單 / 自動化 / 會員 / 電商 / 預約 / 內容 / Ops

## 快速開始

```bash
composer install && npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
composer run dev
```

## 固定指令集（Ch.17.2）

| 任務 | 指令 |
|---|---|
| 安裝依賴 | `composer install && npm install` |
| 準備環境 | `cp .env.example .env && php artisan key:generate && php artisan migrate` |
| Pre-flight 檢查 | `php artisan assembler:preflight` |
| Contract tests | `./vendor/bin/phpunit --testsuite=Contract` |
| Demo E2E | `./vendor/bin/phpunit --testsuite=E2E` |
| Lint/Format | `./vendor/bin/pint` |

## 模組清單（25 個）

**核心骨架**（Stage 1-4）：core kernel · module-auth · module-rbac-basic · module-crud-pages

**獨立模組**（Stage 5-11）：file-upload · export-csv · seo-basic · tracking-slots · i18n · content · faq

**業務模組**（Stage 12-21）：dashboard · settings · form · notification-email · notification-line · message-log · workflow-basic · form-builder · import-csv · notification-inapp

**高複雜度模組**（Stage 22-25）：commerce · booking · invoice · audit-log

## Demo（8 個）

| # | Demo | 模組組合 | DoD |
|---|---|---|---|
| A | Admin CRUD | auth + rbac + crud-pages + file-upload + export-csv | 登入 → CRUD → 上傳 → 匯出 |
| B | Marketing Form | form + settings + seo + tracking + email | 瀏覽 → 送出 → 後台改設定即時反映 |
| C | Automation | form-builder + email + line + message-log + workflow | 配置 → 提交 → 通知追蹤 |
| D | Member Portal | auth + crud-pages + file-upload | 註冊 → 登入 → 改個資/密碼 |
| E | E-commerce | commerce + auth + crud-pages + invoice | 加購 → 結帳 → 付款 → 自動開發票 |
| F | Booking | booking + auth + email | 選時段 → 下個人無法再選 |
| G | Content | content + seo + settings | 發布 → 前台可讀 → 下架即隱藏 |
| H | Admin Ops | audit-log + message-log | 管理員可查紀錄；無權限被擋 |

## CI 閘門

`main` push / PR 觸發 4 job 串行：

1. `validate-manifests` — assembler pre-flight（9 項檢查）
2. `lint` — Pint dry-run
3. `contract-tests` — 346 contract tests
4. `e2e-demos` — 12 E2E tests

任一失敗即 block PR。

## Tech Debt

見 `PROJECT_STATE.md`：`HandleInertiaRequests::share()` 未整合 / Mail::send 未改 queue / LINE HMAC placeholder / preflight source-scan 深化等。

## 文件

- `spec/full-spec.md` — 238 FR 完整規格書
- `PROJECT_STATE.md` — 交付狀態快照
- `meta-review-*.md` — 7 次階段回顧報告
- `schemas/module.schema.json` — module.json JSON Schema draft-07
