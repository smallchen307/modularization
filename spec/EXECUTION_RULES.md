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

為降低成本 + 提升速度，不同任務用不同模型。主 session（Claude Opus，負責 orchestration）按下表決定是自己做還是 dispatch 出去。

### 路由表

| 任務類型 | 模型 / 工具 | 呼叫方式 | 理由 |
|---|---|---|---|
| **Orchestration / 計畫 / 整合決策** | Claude Opus（本 session） | 直接執行 | 需要跨階段記憶 + 判斷力 |
| **獨立模組實作**（crud-pages、file、seo、faq、content、tracking、i18n、dashboard、settings、export） | Claude Sonnet | `Agent(model: "sonnet", ...)` | 成本降 4-5x、品質足夠、不需跨模組深思 |
| **複雜業務邏輯模組**（commerce、booking、invoice、workflow、form-builder、rbac） | Claude Opus（本 session） | 直接執行 | 涉及狀態機、金流、併發、法規；錯一個爆一片 |
| **整合層模組**（audit-log、inapp、assembler pre-flight） | Claude Opus | 直接執行 | 監聽多模組事件，需全域視角 |
| **Codex 獨立審查**（Rule 2b） | Codex | `codex exec --full-auto` | 不同廠商 = 真正獨立視角 |
| **大量機械性程式碼生成**（migration SQL、route stub、seed 資料） | Codex 或 Qwen | `codex exec` / `qwen -p` | 便宜、快、不需創意 |
| **Meta-Review（Rule 7）** | Claude Sonnet | `Agent(model: "sonnet", ...)` | 成本考量 + 獨立於實作的視角 |
| **文件生成**（README、模組 doc、Demo 使用說明） | Gemini 或 Qwen | CLI exec | 長文生成便宜快 |
| **疑難 debug / 救援** | Claude Opus + Codex 雙審 | 直接 + exec | 關鍵時刻雙保險 |

### 切換判斷流程

每階段開始時，Opus 自問：
1. **是複雜業務模組嗎？** → 自己做
2. **是整合層嗎？** → 自己做
3. **否則**（獨立 / 機械性）→ dispatch 給 Sonnet 或 Codex，等結果回來審核合併

### Dispatch 時必帶上下文

外部 AI（Sonnet / Codex / Qwen / Gemini）無 session 記憶，dispatch prompt 必包含：
- `spec/CONTEXT_BRIEF.md` 路徑
- 本階段對應的 Ch.7.N FR 範圍
- `PROJECT_STATE.md`「關鍵假設」摘要
- 已完成模組的 `modules/module-*/` 路徑（供參考契約）
- 預期輸出檔案路徑

### 成本與品質監控

- 每階段結束後在 PROJECT_STATE.md 記錄「本階段使用模型 + 估算成本」
- 若 Sonnet 產出連續 2 階段 Codex 審 fail → 降級該類模組改用 Opus
- 若 Codex 審查連續 fail → 改用 Gemini 當二審
- 每 3 階段檢查成本曲線，不符預期則調路由

## Meta-Review（每 3-5 階段）

每完成 3 個模組執行一次：
1. `git log --oneline` 檢查 commit 品質
2. 跨模組 contract 測試：`modules/*/tests/contract/*` 全跑
3. 檢查 PROJECT_STATE.md「關鍵假設」是否彼此矛盾
4. 若 ≥ 2 項偏離，記入 PROJECT_STATE.md 並發佈 meta-review-N.md
