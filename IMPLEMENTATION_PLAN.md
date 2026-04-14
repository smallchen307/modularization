# IMPLEMENTATION PLAN — 接案模板庫

> 根據 `spec/full-spec.md`（2957 行、34 章、238 FR）產出的階段計畫。
> 執行規則：見 `spec/EXECUTION_RULES.md`。
> 狀態追蹤：見 `PROJECT_STATE.md`。

## 技術棧（Ch.1.1 v0 預設）

- Backend: Laravel 11（PHP 8.3）
- Frontend: Inertia 2 + React 18
- DB: MySQL 8
- Queue/Cache: Redis
- Deploy: Docker Compose

## 階段架構

總共 **34 階段**，分 3 大批 + 收尾：

### 批 A：Foundation（階段 1-4，順序嚴格）

後續所有模組依賴此批。每階段完成才能下一階段。

| # | 階段 | 對應 | 依賴 |
|---|---|---|---|
| 1 | Core Kernel + 專案骨架 | Ch.28 core、module registry、storage interface、i18n hook | — |
| 2 | module-auth | Ch.7.1 / FR-AUTH-001..015 | 1 |
| 3 | module-rbac-basic | Ch.7.11 / FR-RBAC-* | 2 |
| 4 | module-crud-pages | Ch.7.2 / FR-CRUD-* | 2, 3 |

### 批 B：獨立模組並行（階段 5-13，可平行但 loop 仍序做）

| # | 階段 | FR 數 |
|---|---|---|
| 5 | module-file-upload | 7 |
| 6 | module-export-csv | 5 |
| 7 | module-seo-basic | 6 |
| 8 | module-tracking-slots | 4 |
| 9 | module-i18n | 7 |
| 10 | module-content | 6 |
| 11 | module-faq | 7 |
| 12 | module-dashboard | 7 |
| 13 | module-settings | 8 |

### 批 C：依賴獨立模組（階段 14-18）

| # | 階段 | 依賴 |
|---|---|---|
| 14 | module-form | 5, 8 |
| 15 | module-notification-email | auth |
| 16 | module-notification-line | auth, settings |
| 17 | module-message-log | 15, 16 |
| 18 | module-workflow-basic | crud-pages, 15, 16 |

### 批 D：重邏輯業務模組（階段 19-23）

| # | 階段 | 注意 |
|---|---|---|
| 19 | module-form-builder | 依賴 form、workflow |
| 20 | module-commerce | 金流 webhook 必須 idempotent（FR-COMMERCE-005） |
| 21 | module-booking | 併發時段保護（Ch.33.2） |
| 22 | module-invoice | 財政部 MIG 4.0（FR-INVOICE-010..014） |
| 23 | module-import-csv | 依賴 crud-pages |

### 批 E：整合層（階段 24-26）

| # | 階段 |
|---|---|
| 24 | module-audit-log（監聽所有模組事件） |
| 25 | module-notification-inapp |
| 26 | Assembler pre-flight checklist（Ch.34.7）實作 |

### 批 F：Demo + CI（階段 27-34）

| # | 階段 |
|---|---|
| 27 | Demo A: Admin CRUD |
| 28 | Demo B: Marketing + Form |
| 29 | Demo C: Automation |
| 30 | Demo D: Member Portal |
| 31 | Demo E: E-commerce |
| 32 | Demo F: Booking |
| 33 | Demo G/H: Content + Ops |
| 34 | CI pipeline（Ch.15）+ README + 交付 |

## Meta-Review 節點（Rule 7）

- 階段 4 後：Foundation 驗收
- 階段 9 後：獨立模組中期 review
- 階段 13 後：獨立模組全部完成
- 階段 18 後：依賴層完成
- 階段 23 後：業務邏輯完成（**最重要 review 點**）
- 階段 26 後：整合層完成
- 階段 34 後：最終驗收

## 停止條件

- 連續 3 個階段 Codex 審 fail → 停、等人工
- 任一階段超過 3 次重試仍失敗 → 停
- context 爆了自然 compact，下輪 wakeup 從 PROJECT_STATE.md 恢復
- 階段 34 完成 → 停

## 估算

- 獨立模組：每階段約 15-25 分鐘（實作 + Codex 審 + 修）
- 業務模組：每階段 30-45 分鐘
- 總計保守估：6-10 小時能跑完 12-18 階段

使用者 8 小時睡眠區間預期進度：**Foundation 完成 + 批 B 完成 + 批 C 部分**（階段 1-15 左右）。
