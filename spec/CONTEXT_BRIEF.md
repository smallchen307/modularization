# CONTEXT BRIEF — 施工說明書使用須知

> 本文件給多 AI（Claude / Codex / Gemini / Qwen / MiniMax 等）協作時對齊使用。讀者是**要執行規格的 AI agent**，不是人類 PM。

## 1. 這份 spec 是什麼

**施工說明書 / Blueprint**。作者已決定模組化，不需要再被說服。

- `spec/full-spec.md` 是一份**單一信任來源（Single Source of Truth）**
- 目的：讓 AI agent 照表操課產出可交付成品
- **不是** PRD、**不是** 商業提案、**不是** 教學文件

## 2. 核心命題

**模組化 = 用夠大的選項池，讓每個新案都能由既有零件組成，把客製降到最少。**

- 客製仍有，但壓到 ≤ 20%
- 溝通仍有，但聚焦「要哪個組合」而非「要不要重寫 auth」
- 選項池：**24 模組 + 6 交付包 + 5 UI + Adapter 機制**

## 3. 為何需要寫成規格書

選項池要運作必須有三個前提 — 寫不下來就破功：

1. **零件互換** → 統一契約（REST / 命名 / 狀態機 / 事件 / RBAC 全域硬規定）
2. **AI 可自動選組** → 結構化選取規則（門檻 / 判斷步驟 / 誤判案例庫）
3. **池子持續擴充** → 模組規格模板 + pre-flight 檢核

## 4. AI 工作時的硬約束

- **契約優先**：任何模組不得自創 REST 格式 / 命名 / 狀態機 / 事件
- **台灣在地化優先**：發票（財政部）、金流（綠界/藍新/Line Pay）、個資法不是 optional
- **一人工作室等級基礎設施**：不推薦 Kubernetes / service mesh / 企業級方案
- **回應語言**：繁體中文（code / API name 例外）
- **不要重寫規格**：除非被明確要求
- **不要為市場寫 PRD**：沒有 Problem Statement / Personas / KPI 不是缺口，是刻意省略

## 5. 目前 spec 的真實缺口（AI 補強重點）

1. **無 FR-### 編號**：24 模組的需求是散文，AI 無法引用「FR-AUTH-003」精準施工 → Ch.32 補
2. **邊界案例 / 錯誤領域碼缺失**：併發 webhook、退款中取消、`out_of_stock`、`time_slot_unavailable` 未定義 → Ch.33 補
3. **組裝防呆缺失**：狀態機轉移阻擋條件、事件循環、adapter total 分頁規則 → Ch.34 補

## 6. 參考路徑

- 主 spec：`spec/full-spec.md`（2137 行，31 章）
- 本 brief：`spec/CONTEXT_BRIEF.md`
- 專案根：`/Users/smallchen307/Programming/modularization/`
