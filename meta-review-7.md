# Meta-Review 7 (Stages 22-25 Business Core)

> 審查時間：2026-04-14｜範圍：module-commerce（Stage 22）、module-booking（Stage 23）、module-invoice（Stage 24）、module-audit-log（Stage 25）

---

## 1. 台灣合規對齊度

**module-commerce webhook idempotency（Ch.23.1）**
- ✅ HandlePaymentCallback 以 `payment_logs.idempotency_key` UNIQUE 約束實現冪等；重複 key 返回 `already_processed`，不重複變更訂單狀態
- ✅ Amount tampering guard：webhook 金額 ≠ order.total 直接 422，防止降價攻擊
- ⚠️ **金流 provider 簽章驗證為 placeholder**：verifySignature 僅拒絕字串 `"invalid"`，綠界（ECPay）/藍新（NewebPay）/LINE Pay 的 HMAC 驗證邏輯完全未實作。Ch.32.18 要求上線前補齊，Demo E 務必接管

**module-invoice MIG 4.0**
- ✅ UniformNumberValidator 實作財政部公告演算法（權重 1-2-1-2-1-2-4-1，mod 5 rule，第 7 位 =7 舊規則保留）
- ✅ 統編空值對 personal invoice 不阻擋；company invoice 強制要求統編
- ✅ InvoiceProvider 為可替換 adapter（fake stub），MIG 4.0 provider（ECPay/藍新）於 Stage 31 接入
- ⚠️ **MIG 4.0 發票號碼格式**：fake provider 產出 `AB` + 8 位數字 (`AB00000001`)，格式符合 MOF 規範，但 `carrier_id` 欄位驗證（手機條碼 `/+886.../`、自然人憑證 `/[A-Z]{2}\d{14}/`）未實作，留待 Stage 31

**統編 checksum 細節**
- ✅ 演算法正確；注意：2023 年財政部修正規則為 sum % 5 == 0（由 mod 10 放寬），程式碼已採用修正後版本
- ⚠️ 未見單元測試專門覆蓋已知無效統編（如全 0、連號 12345678）；contract test 範圍待補

---

## 2. 事件 cascade 實際連通性

```
order.paid
  → module-invoice (OrderPaidListener) → 自動開票 → invoice.issued
      → module-audit-log (GenericEventListener) → 寫 DB [終止]
      → (invoice.issue_failed 同理)
  → module-audit-log (GenericEventListener) → 寫 DB [終止]
  → module-notification-inapp ← ❌ listens 未宣告 order.paid（Meta-Review 6 遺留）

booking.created / booking.confirmed / ...
  → module-audit-log → 寫 DB [終止] ✅
  → module-notification-inapp ← ❌ listens 未宣告 booking.created（Meta-Review 6 遺留）

invoice.issued
  → module-audit-log → 寫 DB [終止] ✅
  → module-message-log ← ❌ listens 未宣告 invoice.issued（設計意圖不明，但如有 email 通知需求，鏈未建）
```

**結論**：audit-log 作為萬用終端接收器，cascade 在此層完全終止，符合 log-only 規範。主要斷點為 module-notification-inapp 漏宣告 `order.paid`、`booking.created`，延續 Meta-Review 6 第 3 號必補項。

---

## 3. log-only 規則合規

| 模組 | log_only | emits | 規則狀態 |
|---|---|---|---|
| module-audit-log | `true` | `[]` | ✅ 完全合規 |
| module-message-log | `false` | `["message_log.retried"]` | ✅ emits=1（retry 觸發），符合「最多 1 次 retry emit」設計意圖 |

**ModuleRegistry preflight 覆蓋性**：`checkEventGraph()` 確實檢查 `isLogOnly() && !empty(emits())` 組合，若 audit-log 的 module.json 誤加 emits 條目，preflight 會硬 fail。現行 emits=[] 通過檢查 ✅。

**潛在盲點**：preflight 的 `checkEventGraph()` 僅掃描 `module.json` 宣告的 `listens[event] → [outgoing_emits]` 映射，但 GenericEventListener 的實際 PHP 程式碼不在掃描範圍內。若有人在 AuditRecorder 或 GenericEventListener 中偷偷呼叫 EventBus::emit，preflight 不會發現——Stage 26 Assembler 應補靜態掃描 AST 或 grep audit-log/src 中無 `EventBus::emit` 調用。

---

## 4. 狀態機 emit 唯一性

**order 狀態機（Ch.23.1）**
- ✅ `pending_payment → paid` 轉換**僅由 HandlePaymentCallback 發出 `order.paid`**；TransitionOrder 明確排除此路徑，comment 也說明理由。單一來源確立
- ✅ TransitionOrder 的 match 表：shipped/completed/cancelled/refunded 各對應一個 emit，draft→pending 無 emit（符合 spec）
- ⚠️ `order.created` 在 Checkout 中發出，但 module.json emits 陣列宣告正確，無漂移

**booking 狀態機（Ch.7.17）**
- ✅ CreateBooking 發 `booking.created`、CancelBooking 發 `booking.cancelled`、TransitionBooking 負責 confirmed/completed/no_show
- ✅ 各狀態轉換 Action 分離，無雙重 emit 路徑

**invoice 狀態機（Ch.7.18）**
- ✅ IssueInvoice.attemptIssue 為唯一 `invoice.issued` 發射點；OrderPaidListener 呼叫同一 Action，不直接 emit
- ✅ VoidInvoice 發 `invoice.voided`，CreateAllowance 發 `invoice.allowance_created`，三條路徑各自獨立

**整體評估**：三套狀態機 emit 單一來源設計穩固，無交叉 emit 問題 ✅

---

## 5. Stage 26 Assembler 前置條件

下列 API / 機制 已存在可直接使用：
- `ModuleRegistry::preflight()` — 7 項檢查（deps / version / conflicts / topo / event-DAG / permission / route）
- `ModuleRegistry::topologicalOrder()` — Kahn 算法，可建依賴圖
- `ModuleContract` 介面 — `isLogOnly()`, `emits()`, `listens()`, `dependencies()` 全數可讀

**Stage 26 Assembler 需新建或補齊的核心 API**：
1. **`preflight()` 第 8 項**：掃描 audit-log、message-log 等 log-only 模組的 src/ 目錄，確認無 `EventBus::emit` 靜態調用（程式碼級 log-only 驗證，目前只做 manifest 級）
2. **`preflight()` 第 9 項**：event 下游深度計算（Ch.34.1.1 規定深度 ≤ 5），目前 `checkEventGraph()` 只做循環偵測，無深度上限檢查
3. **商務事件完整性驗證**：驗證 `order.paid` 至少被一個 non-log-only 模組監聽（invoice 目前有，但 Assembler 需主動確認），避免核心業務事件靜默丟失
4. **module.json Schema 驗證**：`schemas/module.schema.json` 尚未建立（`/mtl-ci` skill 需要此檔案於 validate 步驟）

---

## 6. 前次 Meta-Review carry-over

| 遺留項 | Stage 22-25 狀態 |
|---|---|
| TECH-INERTIA-01：HandleInertiaRequests shared props（**連 7 期**） | ❌ 仍未實作 |
| ThrottleRequests 自訂 handler（**連 7 期**） | ❌ 仍未實作 |
| form_builder.* 事件命名改正（MR6 必補 #1） | ❌ 未見補入 |
| import-csv 補 Excel 支援（MR6 必補 #2） | ❌ 未見補入 |
| workflow guards 執行（MR6 必補 #3） | ❌ 未見補入 |
| notification-inapp 補 order.paid / booking.created listens（MR6 建議） | ❌ 未補 |
| EmailDispatcher 改非同步（TECH-EMAIL-QUEUE-01） | ❌ 未補 |

---

## 總評 7/10

**加分**：commerce webhook 冪等性設計扎實（+0.5）；invoice 統編演算法正確（+0.5）；audit-log log-only 規則完全合規（+0.5）；三套狀態機 emit 單一來源設計清晰（+0.5）；preflight 已覆蓋 manifest 層 log-only 檢查（+0.5）

**扣分**：金流簽章驗證 placeholder（-0.5）；notification-inapp 漏接 order.paid / booking.created（延續 -0.5）；log-only 僅做 manifest 掃描未及原始碼（-0.5）；preflight 缺深度檢查（-0.5）；7 期連帶 Inertia / ThrottleRequests / form_builder 命名未解決（-0.5）

**必補（Stage 26 前）：**
1. `notification-inapp/module.json` 補 `order.paid`、`booking.created` 於 listens（即便 listener 仍為 stub，讓 DAG 正確建圖）
2. `form_builder.*` 事件命名修正為 `form.*`（MR6 第 1 必補，連帶解除下游監聽斷點）
3. `schemas/module.schema.json` 建立（Stage 26 validate 步驟前提）

**Stage 26 Assembler 應驗證：**
- log-only 模組原始碼中無 `EventBus::emit` 靜態調用（AST 或 grep 掃描）
- 事件 cascade 深度 ≤ 5（Ch.34.1.1）
- `order.paid` 至少有 1 個 non-log-only 訂閱者（業務完整性守門）
- 所有 module.json 符合 `module.schema.json` JSON Schema 驗證
