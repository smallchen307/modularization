# Skill: 交付前品質閘門

## 觸發
`/mtl-qa`

## 前置條件
- 讀取 spec 第 27 章（NFR）
- 讀取 spec 第 29 章（台灣在地化）
- 讀取 spec 第 19.4 節（部署驗收清單）

## 執行流程
依序檢查以下項目，每項標記 ✅ 或 ❌：

### 功能完整性
- [ ] 所有 contract tests 通過
- [ ] 所有 smoke tests 通過
- [ ] 所有 E2E flow tests 通過
- [ ] module.json Schema 驗證通過

### 安全性（spec 27.1）
- [ ] 密碼驗證規則已設定（至少 8 碼）
- [ ] 登入 / 忘記密碼 / OAuth callback 有 rate limit
- [ ] 金流 webhook 有驗簽
- [ ] CSRF 保護已啟用
- [ ] .env 中無寫死的密碼（使用 Secret Manager）

### 效能（spec 27.2）
- [ ] 列表 API per_page 上限 100
- [ ] 匯出走 queue（不阻塞請求）
- [ ] 圖片上傳有尺寸限制

### SEO（若有前台）
- [ ] 所有前台頁面有 title + meta description
- [ ] sitemap.xml 存在
- [ ] robots.txt 存在
- [ ] og:image 已設定

### 台灣在地化（spec 29，若適用）
- [ ] 電子發票串接正確（作廢時限 7 天、折讓金額不超過原始金額）
- [ ] 金流 callback idempotent
- [ ] 個資刪除策略已選定並實作
- [ ] LINE 通知月發送量監控已設定

### 部署就緒（spec 19.4）
- [ ] .env.example 完整且有註解
- [ ] README 含啟動指令與驗收點
- [ ] 錯誤頁面（404/500）已客製化
- [ ] APP_DEBUG=false
- [ ] HTTPS 正常

### 交付文件
- [ ] 維運手冊（部署步驟、常見錯誤排除、聯絡窗口）
- [ ] 測試帳號與密碼
- [ ] 環境架構圖
- [ ] 權限交接清單

## 輸出產物
- `docs/qa-report-{date}.md`（含所有檢查項目與結果）
- 未通過項目的修復建議

## 規則
- 有任何 ❌ 項目 → 不得進行 production 部署
- 所有 ✅ → 輸出「可交付」確認