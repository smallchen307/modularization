# Skill: 部署

## 觸發
`/mtl-deploy [env]`（env = dev | staging | production）

## 前置條件
- 讀取 spec 第 19 章（部署標準化）
- 所有測試必須通過（contract + smoke + E2E）
- production 部署需要 ⏸️ 人工確認

## 執行流程

### dev 環境
1. `docker compose up -d`
2. 執行 migration + seed
3. 輸出本地網址與測試帳號

### staging 環境
1. 確認 CI 全綠
2. 部署到 staging（Vercel preview / Railway staging / Docker）
3. 跑 E2E 對 staging URL
4. 輸出 staging 網址

### production 環境 ⏸️
1. **⏸️ 等待人工確認**：輸出即將執行的動作清單
2. 確認後執行：
   - 備份現有 DB
   - 執行 migration（若有）
   - 部署程式碼
   - 驗證部署清單（spec 19.4）：
     - [ ] 首頁 HTTP 200
     - [ ] 後台可登入
     - [ ] 檔案可上傳
     - [ ] HTTPS 正常
     - [ ] APP_DEBUG=false
3. 輸出部署報告

## 輸出產物
- `logs/deploy-{env}-{timestamp}.md`
- 部署驗收結果

## 禁止事項
- production 部署不得跳過人工確認
- 不得在 production 執行 migrate:fresh（只能 migrate）
- 不得在部署腳本中寫死密碼