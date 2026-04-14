# Meta-Review 3 (Stages 7-10)

> 審查時間：2026-04-14｜審查範圍：module-seo-basic、module-tracking-slots、module-i18n、module-content

---

## 1. Spec 對齊度

### module-seo-basic（Stage 7）
- ✅ FR-SEO-003/004：GET/PUT /api/seo/{routeKey} 完整實作
- ✅ FR-SEO-007：seo_meta 表含 locale 欄位，支援多語版本；UpsertSeoMeta 以 routeKey+locale 組合 upsert
- ✅ FR-SEO-006：dirty-aware emit（isDirty() 守門），無效 upsert 不 emit
- ⚠️ FR-SEO-001/002/005：`<SeoHead />` component 與後台 SEO 區塊純 stub，未嵌入任何頁面。Inertia HandleInertiaRequests 尚未補 seoMeta shared data（module.json note 有記錄但未做），stage 11+ 若 faq/dashboard/settings 需要 SEO 支援會缺失
- ⚠️ **spec Ch.7.12 依賴標記「無」**，但 module.json 宣告 `depends: ["module-auth"]`，兩者不一致——若依 spec 字面，SEO 應可在未安裝 auth 時運作（公開 GET 端點本不需 auth）。依賴宣告偏嚴，需確認是否設計上保留 auth 作為管理端保護

### module-tracking-slots（Stage 8）
- ✅ FR-TRACK-002/003/007：CRUD API、四種 slot 值（enum 驗證），tracking_slots 表完整
- ✅ FR-TRACK-005：GET /api/tracking-slots 回傳 active-only，供前端 layout 注入全域 shared data
- ✅ FR-TRACK-006：測試驗證 GA4 slot 建立後可查詢
- ⚠️ FR-TRACK-004/005：**前端 layout 四個 slot 插入點與 HandleInertiaRequests 共用 shared props 均未實作**，與 SEO 模組同樣的 Inertia 欠帳。追蹤碼後端 API 正確，但前台能否真正插入 script 無法從後端 contract test 驗證
- ⚠️ **spec Ch.7.13 依賴亦標「無」**，但 module.json 宣告 depends module-auth，同 SEO 問題

### module-i18n（Stage 9）
- ✅ FR-I18N-001/003/004/008：LocaleResolver 實作 zh-TW→zh-CN→en 遞補鏈；SetLocale middleware URL prefix 解析；translations 表完整
- ✅ FR-I18N-005：Ch.33.5 fallback 邏輯有獨立測試（test 10/11）
- ✅ Ch.33.5 locale 不支援時自動 fallback 至預設語系，有測試覆蓋
- ⚠️ FR-I18N-002：`lang/{locale}/*.json` 語系檔是否存在前端生態的 i18n 方案（next-intl/vue-i18n 等）無法從後端驗證，需手動確認
- ⚠️ FR-I18N-006：「資料層 JSON 多語欄位」標記可選但未實作、未文件化。module-content 的 post.title 若未來需多語，此決策需先確認
- ⚠️ **spec Ch.7.14 依賴亦標「無」**，但 module.json 宣告 depends module-auth，同上

### module-content（Stage 10）
- ✅ FR-CONTENT-001/002/003/004/008：posts + categories CRUD；draft/published/archived 狀態；published_at 調度；slug unique；巢狀 categories（parent_id）；cover_image_file_id；is_featured/sort；SoftDeletes
- ✅ FR-CONTENT-007：post.published / post.unpublished 正確。額外發 post.updated（dirty 非狀態變更）與 post.deleted（軟刪除）——spec 未要求但合理擴充
- ⚠️ FR-CONTENT-005：Rich Text Editor（Tiptap/Quill 等）後端 body 欄位 LONGTEXT 到位，但前端 editor component 完全 stub
- ⚠️ FR-CONTENT-006：DoD「後台新增圖文文章→前台可查看」依賴前端頁面實作，目前無法驗証

---

## 2. 命名一致性（事件 + permission + navigation）

### 事件命名（Ch.24.1 格式：`resource.action`）

| 模組 | 事件 | 格式符合 | 備注 |
|---|---|---|---|
| seo-basic | seo.updated | ✅ | 創建時也用 updated（action 欄位分辨），可接受 |
| tracking-slots | tracking_slot.updated / tracking_slot.deleted | ⚠️ **底線問題** | resource 部分用 `tracking_slot`（底線），但 spec 範例全為無底線（`order.created`）；應改為 `tracking-slot.updated` 或 `trackingslot.updated` |
| i18n | translation.updated / translation.deleted | ✅ | |
| content | post.published / post.unpublished / post.updated / post.deleted | ✅ | post.published/unpublished 為 spec 明確要求，另兩者為擴充，格式一致 |

**結論**：`tracking_slot.updated` 中的底線不符 Ch.24.1 的 `resource.action` 慣例（其他模組均無底線），應統一改為 `tracking-slot.updated` / `tracking-slot.deleted`，否則 audit-log（Stage 15）的萬用監聽器需特別處理底線形式。

### permission 命名（Ch.25.1 通用 action）

Ch.25.1 明確列出 `manage` 為合法 action，因此以下兩個模組使用 `manage` **符合規範**：

| 模組 | permissions | 判斷 |
|---|---|---|
| seo-basic | seo:view / seo:update | ✅ 精確 |
| tracking-slots | tracking:view / **tracking:manage** | ✅ Ch.25.1 允許 manage |
| i18n | translations:view / **translations:manage** | ✅ Ch.25.1 允許 manage |
| content | posts:view / **posts:manage** / categories:view / **categories:manage** | ✅ Ch.25.1 允許 manage |

**然而**，Ch.25.2 模組預設權限點範例均拆細（view/create/update/delete），`manage` 等同 all-in-one。若後續需要精細授權（只能建立不能刪除），須補拆分。目前 stage 7-10 以 manage 替代 create+update+delete 偏粗，但在 spec 允許範圍內。

**seo-basic 例外值得注意**：只有 `seo:update`（無 create/delete），因為 SEO meta 是 upsert 模式，這是有意為之的語意設計，合理。

### navigation
- ✅ 全部使用 `scope: admin`，一致
- ✅ permission guard 均與各模組 permissions[] 宣告一致
- ⚠️ tracking-slots navigation.path 為 `/admin/settings/tracking`（對應 FR-TRACK-002），但 route 定義為 `/admin/tracking-slots`，**路徑不一致**——navigation 連結與實際 API 路由不同

---

## 3. Core API 需求預測（Stage 11+）

| 需求 | 觸發 Stage | 現況 | 說明 |
|---|---|---|---|
| HandleInertiaRequests shared props | 11（faq）、12（form）等 | **完全未建** | tracking-slots + seo-basic 均依賴此機制；stage 11 前必須補 |
| LocaleMiddleware 全域掛載 | 11+ 所有前台路由 | SetLocale 存在但未全域掛載 | 需在 RouteServiceProvider 或 bootstrap 設定 |
| content 前台 categories API | 已有 /api/categories | ✅ | stage 11 faq/content 連動無阻 |
| QueryFilter whereHas | Stage 10 已驗證 filter[category_id] | ✅ 直接欄位過濾有效 | 但 whereHas 關聯過濾（Meta-Review 2 提出）仍未實作，stage 16+ booking 有需求 |
| ThrottleException handler | 未改 | ❌ 仍未實作 | Meta-Review 1/2 連續未補，帶入 Stage 11 |
| StorageInterface S3 | 未做 | ❌ 仍僅 LocalStorage | content module 封面圖依賴 file-upload，若環境改 S3 將 break |

---

## 4. 假設衝突

### 新假設衝突：SEO/Tracking/I18n 依賴 auth（spec 標「無」）
spec Ch.7.12/7.13/7.14 均標示依賴「無」，但三個模組 module.json 均宣告 `depends: ["module-auth"]`。實際上 GET 端點不需要 auth 保護（公開讀取），PUT/POST/DELETE 需要；依賴宣告應改為 optional auth，或依 spec 字面移除強制依賴，改為在 ServiceProvider 動態偵測 auth 是否已安裝。目前宣告偏嚴且與 spec 矛盾。

### 事件命名假設：tracking_slot.* 底線 vs 連字號
若 audit-log（Stage 15）或 notification（Stage 12）使用正則監聽 `*.updated`，底線形式可能使萬用匹配不一致。需在 IMPLEMENTATION_PLAN 備註，或統一更正。

### module-content emits 多發 post.updated / post.deleted
spec 僅要求 `post.published` + `post.unpublished`（Ch.7.15），實作額外 emit `post.updated` + `post.deleted`。後者不違反 spec（spec 僅為最低要求），但需確保 audit-log / notification 監聽時不重複觸發副作用。

---

## 5. 前次 Meta-Review 跟催

### Meta-Review 2 必補項

| 必補項 | 狀態 | 說明 |
|---|---|---|
| module-export-csv module.json 補 export 權限說明或 ResourceManifest.permissionKeys() 加 export | ❌ 未補 | Stage 11 前仍待處理 |
| 自訂 ThrottleRequests handler（RATE_LIMITED 格式） | ❌ 未補 | Meta-Review 1 遺留→2 未補→3 繼續未補 |
| 更正 PROJECT_STATE 假設 22/23 | ❌ 未更正 | |

### Meta-Review 1 建議補項

| 項目 | 狀態 |
|---|---|
| soft-deleted user 登入測試 | ❌ 未補 |
| anonymized user 角色指派守門 | ❌ 未補 |
| slug 重複衝突測試（RBAC） | ❌ 未補 |

---

## 總評

- **一致性評分 7/10**（主要扣分：tracking_slot.* 底線命名違 Ch.24.1 慣例 -1、navigation path vs route 不一致 -1、spec 依賴「無」與 module.json depends auth 矛盾 -1）
- **必補（Stage 11 前）：**
  1. **HandleInertiaRequests shared props** 補 tracking_slots（active-only）+ seo_meta（當前路由）注入，否則前台 tracking 與 SEO 功能完全無效
  2. **`tracking_slot.updated` → `tracking-slot.updated`**（及 deleted），統一 Ch.24.1 命名格式，避免 audit-log 萬用匹配斷裂
  3. **module-export-csv permissions 補 export action**（Meta-Review 2 必補，連攜三期）
  4. **自訂 ThrottleRequests handler**（Meta-Review 1 遺留）
- **建議補（可延）：**
  1. seo-basic / tracking-slots / i18n 的 module.json depends 由強制改為可選（對齊 spec「依賴：無」）
  2. SetLocale middleware 全域掛載（RouteServiceProvider 或 bootstrap/app.php）
  3. 確認 FR-I18N-006 資料層多語方案（影響 content post 多語設計）
  4. Meta-Review 1 遺留測試（soft-deleted 登入、anonymized 角色、slug 衝突）
