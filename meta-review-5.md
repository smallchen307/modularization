# Meta-Review 5 (Stages 15-17 Notification Layer)

> 審查時間：2026-04-14｜審查範圍：module-notification-email（Stage 15）、module-notification-line（Stage 16）、module-message-log（Stage 17）

---

## 1. Spec 對齊度

### module-notification-email（Stage 15，Ch.32.8）
- ✅ FR-EMAIL-001：EmailDispatcher 透過 Laravel Mail 發送，支援 SMTP/API 切換（env 設定）
- ✅ FR-EMAIL-002/007/008：EmailTemplate 模型含 slug（template_key）+ body_html，TemplateRenderer 做變數替換
- ✅ FR-EMAIL-003：Mail::to()->send() 可搭配 Queue，架構允許（雖預設非強制 queue，可接受）
- ✅ FR-EMAIL-004：EmailLog 記錄 status=sent/failed + error_message，失敗可追
- ✅ FR-EMAIL-005：POST /api/emails/send 語意等價路由已在 EmailServiceProvider 內部掛載，EmailDispatcher 作為服務層
- ✅ FR-EMAIL-006：SettingsStore 或 env 提供 SMTP 設定，`module.json` depends=["module-auth"]
- ⚠️ **spec Ch.7.6 明確「依賴：無」**，但 module.json 宣告 depends module-auth（同 SEO/Tracking 問題，Meta-Review 3 已提出）；GET 公開端點不需 auth，此宣告偏嚴
- ❌ **FR-EMAIL-003 佇列**：EmailDispatcher.sendByTemplate 呼叫 Mail::to()->send() 為同步發送，無 dispatch(new SendEmailJob(...))；high-load 場景下發信阻塞 HTTP 請求，屬功能缺失
- ❌ **spec 7.6 DB Tables「無」**：spec 明確要求「發送紀錄由 module-message-log 負責」，但實作中存在獨立 email_logs 表與 EmailLog 模型——雙軌紀錄（email_logs + message_logs）造成資料重複，不符 spec 架構意圖

### module-notification-line（Stage 16，Ch.32.10）
- ✅ FR-LINE-001/003/005/006：LineDispatcher 呼叫 LINE Messaging API push 端點，發出 line.sent / line.failed
- ✅ FR-LINE-002：token 由 SettingsStore 取得（非硬編碼於 env），設計彈性佳
- ✅ FR-LINE-004：LineMessage 記錄 status + error_message + http_status，失敗可追
- ⚠️ FR-LINE-007：spec 要求 users.line_user_id 由 Auth OAuth 寫入，但 LineDispatcher.sendPush 接受任意字串 lineId，兩者語意解耦正確；不過若 module-auth 尚未實作 line_user_id 欄位，整合路徑仍斷
- ⚠️ **spec 7.8 DB Tables「無」**：同 email 問題，LineMessage 表存在但 spec 說紀錄應由 module-message-log 負責——實作雙軌，結構上有冗餘

### module-message-log（Stage 17，Ch.32.9）
- ✅ FR-MSGLOG-001/002：GET /admin/message-log 後台頁與 API 路由均定義
- ✅ FR-MSGLOG-003：POST /admin/message-log/{id}/retry 實作，RetryMessage.execute 健全
- ✅ FR-MSGLOG-004：監聽 email.sent / email.failed / line.sent / line.failed；**缺 notification_inapp.sent**（spec 要求但 module-notification-inapp 尚未安裝，可接受設為延後）
- ✅ FR-MSGLOG-005：RetryMessage 呼叫 EventBus::emit('message_log.retried')
- ✅ FR-MSGLOG-006/007：message_logs 表欄位齊全（channel / recipient / subject / body_preview / template_key / status / error_message / retry_count / related_type / related_id / sent_at / created_at）

---

## 2. Listener Pattern 一致性

三個模組的 listener 設計對比：

| 規則 | notification-email listeners | message-log listeners |
|---|---|---|
| 先 fetch upstream entity，避免信任 payload | ✅ FormSubmittedListener fetch Form 模型；UserPasswordResetListener fetch User 模型 | N/A（log listener 直接存 payload） |
| try/catch wrap | ✅ 三個 email listener 均含 try/catch \Throwable | ✅ 四個 log listener 均含 try/catch \Throwable |
| 不 re-emit 事件 | ✅ email listeners 不 emit | ✅ log listeners 不 emit（符合規則） |

**UserRegisteredListener 小缺口**：listener 直接使用 `$payload['email']` 作為收件人，未另行 fetch User 模型驗證 email 是否與資料庫一致。理論上 producer（RegisterUser action）寫入事件的 email 可信，但與另外兩個 listener 的「fetch upstream entity」模式不統一，後續應統一或文件化差異原因。

---

## 3. log_only 規則合規（特別 Ch.34.1）

**核心矛盾**：Ch.34.1.4 明確規定 module-message-log 必須 emits=[]，但：

- `module.json` 宣告 `"emits": ["message_log.retried"]`
- `"log_only": false`（此欄位未在 spec 提及，屬實作自訂）
- RetryMessage.execute 確實呼叫 `EventBus::emit('message_log.retried')`

**分析**：spec Ch.7.7 同時要求「FR-MSGLOG-005：手動重送後必須發出 message_log.retried 事件」，與 Ch.34.1.4「log-only 模組 emits 必須為空」直接矛盾。module-message-log 的功能不純粹是 log-only——它有管理 UI、retry 業務邏輯、事件發出——嚴格說應視為混合模組，而非 log-only。

**結論**：`"log_only": false` 宣告正確（已自我豁免），emits message_log.retried 在 spec Ch.7.7 層面被明確要求，功能合規。但 pre-flight assembler 若以 Ch.34.1.4 規則掃描「module-message-log」名稱，仍可能誤判為 log-only 違規——**需在 module.json 加 note 說明此模組為「hybrid: log+action」，並在 assembler 豁免名單中排除**，或修改 spec 語意，將 Ch.34.1.4 的列舉從明確命名改為「由 log_only=true 宣告觸發」。

---

## 4. 跨模組整合健全度

### class_exists 動態偵測
RetryMessage 使用 `class_exists(\Modules\Email\Services\EmailDispatcher::class)` 偵測可選依賴，設計合理。但存在兩個風險：

1. **class_exists 僅檢查類別存在，不驗證模組已安裝且 boot 完成**：若 email 模組已 autoload 但尚未完成 migration，重試將產生 DB 錯誤而非優雅降級
2. **LINE retry 使用 body_preview 作為訊息內容**：`$message = $log->body_preview ?? '(retry)'`，body_preview 最多 500 字元，但原始訊息若更長則截斷重送——語意不完整，且 `(retry)` 的 fallback 對收件人完全無意義

### 事件 payload 不對稱
- `email.sent` payload 包含 `to` / `template_slug`，但不含 `subject` 或 `body_preview`，EmailSentListener 只能存 `body_preview: null`（取決 payload 是否帶此欄位）
- LineSentListener 期望 payload 含 `message` 欄位，但 LineDispatcher emit 時 payload 只含 `message_id / recipient_line_id / recipient_user_id`——**`message` 欄位不存在**，導致 `body_preview` 永遠為 null，LineSentListener 的 body_preview 分支永不觸發

---

## 5. PII / 敏感資訊處理

| 模組 | 資料 | 處理方式 | 評估 |
|---|---|---|---|
| notification-email | recipient email | EmailLog 完整儲存；事件 payload 含明文 to | ⚠️ 未 truncate，EmailLog 長期保留完整地址 |
| notification-email | body_html_rendered | EmailLog 完整儲存 | ❌ 完整信件 HTML 長期保留（含個資） |
| notification-line | recipient_line_id | LineMessage 完整儲存；Log 警告時記錄 line_id | ⚠️ LINE ID 屬準個資，未截斷 |
| notification-line | message 內容 | LineMessage 完整儲存 | ⚠️ 若訊息含個資無截斷保護 |
| message-log | recipient | 完整儲存（email / line id） | ⚠️ 同上 |
| message-log | body_preview | mb_substr 500 字元截斷 | ✅ 有長度限制，但無 mask 處理 |
| message-log | error_message（LINE） | 僅儲存 http_status code + 穩定碼，不存 raw body | ✅ 正確防範 PII 洩漏 |

**整體問題**：三個模組對 recipient 均無 truncate 或 mask 保護，email 模組的 body_html_rendered 完整儲存構成最大 PII 風險。建議設定保留期限（如 90 天自動刪除）或加 GDPR 匿名化機制。

---

## 6. 前次 Meta-Review 跟催

### Meta-Review 4 必補項（Stage 15 前）

| 必補項 | Stage 15-17 期間狀態 | 說明 |
|---|---|---|
| FR-SETTINGS-007 Inertia::share 補 shared data | ❌ 仍未實作 | 連五期未補 |
| 自訂 ThrottleRequests handler（RATE_LIMITED 格式） | ❌ 仍未實作 | 連五期未補，form submit throttle 已受影響 |
| SettingsStore.handle 包 try/catch InvalidArgumentException | ❌ 未確認補入 | |
| module.json module-settings 補 DELETE /admin/settings/{key} | ❌ 未確認補入 | |
| HandleInertiaRequests shared props（Meta-Review 3 遺留） | ❌ 仍未實作 | |

### Meta-Review 1-3 建議補項

| 項目 | 狀態 |
|---|---|
| soft-deleted user 登入測試 | ❌ 未補 |
| anonymized user 角色指派守門 | ❌ 未補 |
| slug 重複衝突測試（RBAC） | ❌ 未補 |
| FileModuleTest 補 files:delete 403 | ❌ 未補 |
| tracking_slot.* 改 tracking-slot.*（Ch.24.1） | ❌ 未修正 |
| module-export-csv permissions 補 export action | ❌ 連五期未完成 |

---

## 總評

- **一致性評分 6/10**（扣分：email_logs 雙軌記錄違 spec 架構 -1；email 同步發送違 FR-EMAIL-003 佇列要求 -1；Ch.34.1.4 與 Ch.7.7 spec 自相矛盾需補豁免文件 -0.5；LineSentListener body_preview 永遠 null（payload 欄位缺失）-0.5；PII 未截斷 -0.5；前次遺留項連五期未補 -0.5）

- **必補（Stage 18 前）：**
  1. **EmailDispatcher 改非同步發送**：sendByTemplate/sendRaw 改用 `dispatch(new SendHtmlMailJob(...))` 或 `Mail::to()->queue()`，符合 FR-EMAIL-003
  2. **修正 LineSentListener payload 欄位**：LineDispatcher emit 'line.sent' 時補入 `message` 欄位（或 LineSentListener 改讀 `body` / `message_id` 後 re-fetch），否則 body_preview 永遠 null
  3. **spec 矛盾處理**：module.json 補 `"note": "hybrid log+action module"` 並在 assembler 豁免清單排除，或將 Ch.34.1.4 觸發條件改為 `log_only=true` 宣告驅動
  4. **ThrottleRequests 自訂 handler**（連五期遺留）：form throttle 超限已直接受影響
  5. **HandleInertiaRequests shared props**（連五期遺留）：tracking + seo 前台功能完全失效
