# Skill: 組裝專案

## 觸發
`/mtl-assemble`（必須在 `/mtl-analyze` 完成且所有確認點通過後）

## 前置條件
- `project.config.json` 已確認
- 讀取 spec 第 28 章完整架構

## 執行流程

### Phase 1: Pre-flight Check
在拉取任何模組前，依序執行以下檢查。任一失敗則中斷並報告：

1. **module.json Schema 驗證**
   - 對所有選定模組的 module.json 執行 JSON Schema 驗證
   - 必填欄位：name, version, description, depends, provides
   - provides 內必填：routes, migrations, permissions, events

2. **依賴解析**
   - 遍歷所有 depends，確認倉庫中存在且有對應技術棧實作
   - 自動補齊遺漏的依賴（例如 commerce depends auth → 自動加入）

3. **衝突檢測**
   - 檢查所有 module.json 的 conflicts 欄位
   - 檢查 routes 是否有重複 path
   - 檢查 config keys 是否有衝突

4. **台灣在地檢測**
   - 若含 module-commerce 且地區為 TW → 確認 module-invoice 已包含
   - 若含 module-auth → 確認個資刪除策略已選定

### Phase 2: 組裝
1. 拉取 core-kernel + stack-adapter
2. 拉取所有選定模組的對應技術棧實作
3. 透過 Stack Adapter 執行所有 register.ts 的 7 個方法
4. 合併 UI template 到前端 router
5. 產生 .env.example
6. 產生 scripts/demo.sh 一鍵啟動腳本

### Phase 3: 驗證
1. 跑所有模組的 smoke tests
2. 若任何 smoke test 失敗 → 進入 `/mtl-test` 流程
3. 全部通過 → 輸出組裝報告

## 輸出產物
- 完整可啟動的專案目錄
- `docs/assembly-report.md`（含 pre-flight 結果、模組清單、依賴圖）
- `scripts/demo.sh`
- `.env.example`

## 禁止事項
- 不得跳過 Pre-flight Check
- 不得手動修改 module.json 繞過衝突