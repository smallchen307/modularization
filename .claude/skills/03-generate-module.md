# Skill: 生成單一模組

## 觸發
`/mtl-gen-module [module-name]`（例如 `/mtl-gen-module module-commerce`）

## 前置條件
- 讀取 spec 第 7 章對應模組規格
- 讀取 spec 第 28.3（module.json 範例）
- 讀取 spec 第 28.5（register.ts 介面）
- 讀取 spec 第 22~27 章全域標準

## 執行流程

### 1. 讀取模組規格
- 從 spec 第 7 章取得：API、UI、DB Tables、事件、依賴、DoD
- 確認技術棧（從 project.config.json 或詢問使用者）

### 2. 產生 module.json
- 嚴格遵守 spec 28.3 的三種範例格式之一
- 必填所有 provides 子欄位
- depends / optional 必須與 spec 第 7 章一致

### 3. 產生目錄結構
- 按 spec 28.4 的標準結構建立
- backend/: routes, models, migrations, controllers, services, events, listeners, jobs, policies, config
- frontend/: pages (admin + frontend), components, hooks
- tests/smoke/

### 4. 產生 register.ts
- 必須 export ModuleRegistration 介面（spec 28.5）
- 7 個方法全部實作（registerDashboardCards 和 registerConfig 若無則回傳空）

### 5. 產生 Smoke Tests
- 按 spec 第 13 章對應模組的 smoke 測試清單
- 第 0 步：依賴檢查（spec 30.2）
- 至少 3 個測試：migration、核心 endpoint、錯誤格式

### 6. 產生 DB Migrations
- 按 spec 第 7 章的 DB Tables 欄位定義
- 遵守 spec 第 22 章命名標準
- 金額用 integer、時間用 UTC、id 用 bigint 或 uuid（整個 repo 統一）

### 7. 驗證
- module.json 通過 JSON Schema 驗證
- smoke tests 可執行
- register.ts 符合 ModuleRegistration 介面

## 輸出產物
- `modules/[module-name]/module.json`
- `modules/[module-name]/[stack]/` 完整目錄
- `modules/[module-name]/[stack]/register.ts`
- `modules/[module-name]/[stack]/tests/smoke/`

## 禁止事項
- 不得省略 module.json
- 不得省略 register.ts
- 不得省略 smoke tests
- 不得在模組內直接 import 其他模組的實作（只能用 events / contracts）
- DB 欄位命名不得違反 spec 第 22 章