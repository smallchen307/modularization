# Skill: 跑測試 + 自動修復

## 觸發
`/mtl-test`

## 前置條件
- 讀取 spec 第 17 章（自動測試修復閉環）
- 專案已可啟動（docker compose up 或對應指令）

## 執行流程

### 1. 執行測試
依序跑以下測試，收集所有結果：
1. module.json Schema 驗證
2. Contract tests
3. 各模組 Smoke tests（含依賴檢查）
4. E2E flow tests
5. Lint / Format 檢查

### 2. 收集錯誤報告
對每個失敗的測試，收集：
- 測試名稱 + 第一句錯誤訊息
- Console 輸出（stdout/stderr）
- 相關 log 檔案
- Playwright artifacts（若有）

### 3. 自動修復（依 spec 17.4 優先級）
1. Contract mismatch → 修 API 回傳格式
2. Migration/seed 問題 → 修 migration 或 seed
3. Selector/route 問題 → 更新 Playwright selector
4. Flaky tests → 加等待條件
5. 第三方整合 → 換成 fake client

### 4. 重試
- 修復後重新跑失敗的測試
- 若同一失敗點連續 3 次未修好 → 停止，輸出診斷報告

### 5. 輸出報告
報告格式：
- 修復摘要：原因 / 修了哪些檔案 / 怎麼修 / 驗證結果
- 最終狀態：Contract tests ✅/❌、Smoke tests ✅/❌、E2E tests ✅/❌、Lint ✅/❌

## 輸出產物
- `logs/test-run-{timestamp}.md`
- 修復後的程式碼（在 feature branch）

## 禁止事項
- 不得刪除失敗的測試來「修好」問題
- 不得在測試中打真實外部服務
- 超過 3 次重試必須停止