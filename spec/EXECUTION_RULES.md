# EXECUTION RULES（實作階段必讀）

本檔案為 autonomous 實作階段的唯一行為守則。每次 loop wakeup 必須先讀本檔 + PROJECT_STATE.md。

## 10 條規則（原文不可改）

1. 分階段執行，但不需要等待人工確認。
2. 每個階段必須執行以下流程：
   a. 根據 spec 實作可運行 code
   b. 呼叫 codex 進行第二輪自我審查，檢查 bug、邏輯問題、遺漏需求、邊界條件、模組整合風險
   c. 若發現問題，先自行修正，再進入下一階段
3. 每個階段開始前，必須先根據 PROJECT STATE 說明：
   - 本階段目標
   - 依賴哪些既有成果
   - 預期輸出是什麼
4. 每個階段結束後都必須輸出：
   - 最終可運行 code
   - TEST / 驗證方式
   - PROJECT STATE（完整當前狀態）
   - 本階段假設與已知限制
5. 若規格不明確：
   - 採用最合理假設先實作
   - 並把假設、影響範圍、可能替代方案記錄到 PROJECT STATE
6. 不可一次完成全部，必須逐步推進直到完成。
7. 每完成 3～5 個階段，必須做一次整體回顧：
   - 檢查是否偏離原始 spec
   - 檢查前後模組是否一致
   - 檢查是否有技術債、缺漏測試、或待補重構
8. 不可只宣稱已完成測試；必須提供實際測試方式、指令、預期結果。若未實際執行，必須明確標示「未驗證」。
9. 若 session 中斷，下一次必須優先根據 PROJECT STATE 恢復進度，而不是重新規劃。
10. PROJECT STATE 必須至少包含：
    - 已完成項目
    - 進行中項目
    - 下一步
    - 關鍵假設
    - 風險 / 待辦
    - 已知 bug / 技術債

## 防呆附則（Claude 加註，不修改 10 條本體）

- **每模組獨立 git commit**：commit message 格式 `feat(module-xxx): implement FR-XXX-001..NNN`
- **失敗處理**：Codex 審出嚴重問題自動停；連續 3 模組失敗停 loop；每 3 模組跑一次 meta-review
- **測試真跑**：rule 8 強制 — 每模組 contract test 必須跑且記錄實際輸出
- **技術棧預設**：Laravel 11 + Inertia + React + MySQL + Redis + Docker Compose（Ch.1.1）
- **工作目錄**：`/Users/smallchen307/Programming/modularization/`
- **程式碼目錄**：`modules/`（每模組一資料夾，符合 Ch.28 架構）

## Codex 二審呼叫格式

每階段 (2b) 完成實作後，執行：

```bash
cd /Users/smallchen307/Programming/modularization
codex exec --full-auto "你是獨立程式碼審查員。審查 modules/module-<NAME>/ 的實作，對照 spec/full-spec.md 的 FR-<SCOPE>-* 與 Ch.7.<N>。檢查：
1. bug / 邏輯錯誤
2. 遺漏 FR 的需求
3. 邊界條件（Ch.33 錯誤碼是否正確拋出）
4. 狀態機轉移是否符合 Ch.23
5. 事件 emit 是否符合 Ch.24
6. 與其他已實作模組的整合風險

輸出 JSON：{\"severity\": \"ok|warn|fail\", \"issues\": [...], \"suggestions\": [...]}" > /tmp/codex-review-<NAME>.json 2>&1
```

審查結果：
- `severity=ok` → 進下一階段
- `severity=warn` → 自行修正後再審一次，仍 warn 則記 PROJECT_STATE.md 待辦、進下一階段
- `severity=fail` → 自行修正後再審，再 fail 則停 loop 等人工

## 模型切換規則（Model Routing）

**實作端使用 Claude Opus / Sonnet / Haiku 三階；Codex 僅限 Rule 2b 獨立審查。其他 provider（Gemini / Qwen / MiniMax）不參與本階段。**

### 路由表

| 任務類型 | 模型 | 呼叫方式 | 理由 |
|---|---|---|---|
| **Orchestration / 計畫 / 整合決策** | Claude Opus（本 session） | 直接執行 | 跨階段記憶 + 判斷力 |
| **複雜業務邏輯模組**（commerce、booking、invoice、workflow、form-builder、rbac、auth、crud-pages） | Claude Opus（本 session） | 直接執行 | 狀態機 / 金流 / 併發 / 法規 |
| **整合層模組**（audit-log、inapp、assembler pre-flight） | Claude Opus | 直接執行 | 跨模組事件監聽需全域視角 |
| **獨立模組實作**（file、export、seo、tracking、i18n、content、faq、dashboard、settings、form、msglog） | Claude Sonnet | `Agent(model: "sonnet", ...)` | 成本降 4-5x、品質足夠 |
| **Meta-Review（Rule 7）** | Claude Sonnet | `Agent(model: "sonnet", ...)` | 獨立於實作的第二視角 |
| **文件生成**（README、模組 doc） | Claude Sonnet | `Agent(model: "sonnet", ...)` | 長文便宜 |
| **機械性程式碼生成**（migration 樣板、route stub、seed 資料、測試樣板、CRUD controller boilerplate） | Claude Haiku | `Agent(model: "haiku", ...)` | 最便宜最快、可機械驗證 |
| **批量重複工作**（每模組的 tests/smoke/\*.php 骨架、同格式 JSON config） | Claude Haiku | `Agent(model: "haiku", ...)` | 吞吐量最高 |
| **Codex 獨立審查（Rule 2b 唯一用途）** | Codex | `codex exec --full-auto` | 跨廠商真正獨立 |

### 切換判斷流程

每階段開始時，Opus 自問：
1. **是複雜業務 / 整合層模組嗎？** → Opus 自己做
2. **是機械性 / 樣板工作嗎？**（migration、route stub、test skeleton）→ Haiku
3. **否則**（一般獨立模組）→ Sonnet
4. **實作完** → Codex 獨立審查（Rule 2b）

在同一階段內可以混用：例如 Sonnet 寫核心 logic、Haiku 並行產生 tests/migrations。Opus 負責整合成果、跑測試、更新 PROJECT_STATE。

### Dispatch 給 Sonnet 時必帶上下文

Sonnet 無 session 記憶，dispatch prompt 必包含：
- `spec/CONTEXT_BRIEF.md` 路徑
- 本階段對應的 Ch.7.N FR 範圍（編號列清單）
- `PROJECT_STATE.md`「關鍵假設」摘要
- 已完成模組的 `modules/module-*/` 路徑（供參考契約）
- `app/Core/` 既有 interfaces（ModuleContract、EventBus、ErrorCodes、ApiResponse）
- 預期輸出檔案路徑

### 降級策略

- Sonnet 產出連續 2 階段 Codex 審 fail → 該類模組改 Opus 做
- Codex 審查連續 3 次 fail → 停 loop 等人工（不切換審查廠商）

## Meta-Review（每 3-5 階段）

每完成 3 個模組執行一次：
1. `git log --oneline` 檢查 commit 品質
2. 跨模組 contract 測試：`modules/*/tests/contract/*` 全跑
3. 檢查 PROJECT_STATE.md「關鍵假設」是否彼此矛盾
4. 若 ≥ 2 項偏離，記入 PROJECT_STATE.md 並發佈 meta-review-N.md
