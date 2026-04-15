# 請用繁體中文 不管是你的進行的工作進度還是狀態還是對話 都使用繁體中文

# Skill: 設定 CI Pipeline

## 觸發
`/mtl-ci`

## 前置條件
- 讀取 spec 第 15 章（CI 自動化）
- 讀取 spec 第 30.1（module.json Schema 驗證）
- 偵測技術棧（從 package.json / composer.json / 其他設定檔）

## 執行流程

### 1. 建立 CI workflow
產生 `.github/workflows/ci.yml`，包含以下階段：

- name: CI
- on: [push, pull_request]
- jobs:
  - validate: 驗證所有 module.json 的 JSON Schema
  - lint: 後端 formatter + 前端 ESLint + Prettier
  - contract-tests: 跑 spec 第 12 章的所有 contract tests
  - smoke-tests: 跑所有已安裝模組的 smoke tests（含依賴檢查）
  - e2e: 跑對應 Demo 的 E2E flow tests

### 2. 建立閘門規則
- PR 合併條件：validate + lint + contract-tests + smoke-tests 全部通過
- main 分支保護：必須通過 CI + 至少 1 人 review

### 3. 設定 Artifact 收集
- Playwright traces / screenshots / videos
- 測試報告（JUnit XML 或 HTML）
- Coverage 報告（可選）

## 輸出產物
- `.github/workflows/ci.yml`
- `schemas/module.schema.json`（用於 validate 步驟）
- 更新 `README.md` 加入 CI badge

## 禁止事項
- 不得跳過 module.json 驗證步驟
- 不得在 CI 中使用真實的第三方 API key