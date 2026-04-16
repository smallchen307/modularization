# Project Assembler

這個 repo 本身是**模組母倉（module registry）**。要開新客戶專案，**絕對不要**複製整個 repo 再刪模組。改用 assembler：

```bash
./bin/assembler new ../client-foo --preset=demo-e      # 電商預設組合
./bin/assembler new ../client-bar --modules=auth,content,seo-basic,settings
./bin/assembler new ../client-baz                      # 互動選配
```

## 流程

1. **你知道客戶要什麼** → 用 `list` / `describe` / `presets` 看選項
2. **勾選** → assembler 讀 `module.json` 自動帶入 depends、拒絕循環
3. **Build** → 產生**新資料夾 / 新 git 專案**，只含選的模組 + 核心骨架
4. **執行** → 進新專案 `composer install` → `migrate` → `serve`

母倉**永遠不會動**；產出的專案**不會反向依賴母倉**（獨立 `composer.json`、獨立 git history）。

## 指令

| 指令 | 說明 |
|---|---|
| `./bin/assembler list` | 列出所有可選模組（含依賴關係） |
| `./bin/assembler presets` | 列出預設組合 |
| `./bin/assembler describe <code>` | 顯示單一模組的 manifest 摘要 |
| `./bin/assembler new <dir>` | 互動式建立專案 |
| `./bin/assembler new <dir> --preset=NAME` | 用 preset 建立 |
| `./bin/assembler new <dir> --modules=a,b,c` | 直接指定模組 |
| `./bin/assembler new <dir> ... --no-install` | 跳過 composer install |
| `./bin/assembler new <dir> ... --non-interactive` | 不問直接建 |

## 可用 Presets（Phase 1 網站類型）

Phase 1 起每個 preset 不只是模組名單，而是「可操作結果」合約 — 含
`managed_objects`、`admin_entries`、`public_entries`、`seeders`、`acceptance`
五個欄位，詳見 `schemas/preset.schema.json`。尚未上線的項目會有 `planned: true`
標記，Sprint B-F 逐步補完。

| Preset | 網站類型 | 模組數 |
|---|---|---|
| `minimal` | 空殼，只有 auth + rbac | 2 |
| `brand-site` | 品牌官網（form + content + seo + settings + faq） | 12 |
| `blog` | 部落格/內容站 | 10 |
| `shop` | 一頁式購物站（含台灣電子發票） | 12 |
| `booking-service` | 預約服務站（含 LINE/Email 通知） | 9 |
| `member` | 會員中心 | 7 |
| `admin` | 後台管理工具 | 9 |
| `automation` | 動態表單 + 工作流 + 通知追蹤 | 12 |

舊 `demo-a..h` 預設包已移到 `assembler/presets/legacy/`，保留作 regression
參考但不再是一級預設。

## 產出專案結構

```
<target>/
├── app/               ← Laravel skeleton + app/Core 共享核心
├── bootstrap/
│   └── providers.php  ← 只含你選的模組 ServiceProvider
├── composer.json      ← PSR-4 autoload 只含你選的模組
├── modules/           ← 只含你選的模組 + 自動補的 deps
├── schemas/           ← module.schema.json（驗證用）
├── phpunit.xml        ← Contract testsuite
└── .assembler-manifest.json   ← 記錄這次組了哪些模組
```

每個產出專案都支援 `php artisan assembler:preflight` 做 9 項檢查。

## 加新模組進 registry

在母倉 `modules/module-XXX/` 加新模組後：
1. 更新本 repo 的 `composer.json` PSR-4
2. `composer dump-autoload`
3. `php artisan assembler:preflight` 驗證（本 repo）
4. 新模組就自動出現在 `./bin/assembler list`
5. 想做成 preset → 加 `assembler/presets/xxx.json`

## 設計原則

- **Registry 永遠完整**：這個 repo 裝所有 25 個模組讓 contract/E2E 測試能跑
- **產出專案永遠最小**：只有客戶要的東西，無反向依賴
- **Deps 自動補**：你選 commerce，crud-pages 會自動被拉進
- **Core 不分叉**：`app/Core/` 每次都從 registry 複製最新版
