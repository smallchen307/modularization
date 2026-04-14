# PROJECT STATE

## 當前階段

**Stage 21 完成。Loop PAUSED — 使用者暫停（訂閱額度接近上限）。**

下一步：Stage 22 module-commerce（Opus 自己做，最複雜模組）

## 🟡 暫停原因

使用者手動暫停（non-technical pause）。下次恢復時：
- 驗證 Codex CLI 仍可用（`codex exec --full-auto "reply: ok"`）
- 讀 `spec/full-spec.md` Ch.7.16 + Ch.32.18 + Ch.4.5 + Ch.23.1 + Ch.33.1 COMMERCE errors
- 重新 ScheduleWakeup 啟動 loop

## 已完成：21 個 Stage + 6 個 Meta-Review

| Stage | 模組 | 實作者 |
|---|---|---|
| 1 | Core Kernel | Opus |
| 2 | module-auth | Opus |
| 3 | module-rbac-basic | Opus |
| 4 | module-crud-pages + QueryFilter | Opus |
| 5 | module-file-upload | Sonnet |
| 6 | module-export-csv | Sonnet |
| 7 | module-seo-basic | Sonnet |
| 8 | module-tracking-slots | Sonnet |
| 9 | module-i18n | Sonnet |
| 10 | module-content | Sonnet |
| 11 | module-faq | Sonnet |
| 12 | module-dashboard | Opus |
| 13 | module-settings | Sonnet |
| 14 | module-form | Sonnet |
| 15 | module-notification-email | Sonnet |
| 16 | module-notification-line | Sonnet |
| 17 | module-message-log | Sonnet |
| 18 | module-workflow-basic | Opus |
| 19 | module-form-builder | Sonnet |
| 20 | module-import-csv | Sonnet |
| 21 | module-notification-inapp | Sonnet |

**Meta-Reviews**: 1 (8/10), 2 (8/10), 3 (7/10), 4 (7/10), 5 (6/10), 6 (5/10)

每個 stage 均通過：Sonnet/Opus 實作 → Codex 獨立審查 → 修正 → contract tests pass。

## 測試狀態（最後驗證）
```
./vendor/bin/phpunit --testsuite=Contract
OK — Tests: 272, Assertions: 839
```

## 剩餘 Stage（13 個）

| # | 模組 | 指派 |
|---|---|---|
| 22 | module-commerce（台灣電商核心） | **Opus** |
| 23 | module-booking | Opus |
| 24 | module-invoice（財政部 MIG 4.0） | Opus |
| 25 | module-audit-log（log-only） | Sonnet |
| 26 | Assembler pre-flight（Ch.34.7） | Opus |
| 27 | Demo A: Admin CRUD | Opus |
| 28 | Demo B: Marketing + Form | Sonnet |
| 29 | Demo C: Automation | Sonnet |
| 30 | Demo D: Member Portal | Sonnet |
| 31 | Demo E: E-commerce | Opus |
| 32 | Demo F: Booking | Opus |
| 33 | Demo G/H: Content + Ops | Sonnet |
| 34 | CI pipeline + README + 交付 | Opus |

## 累積 Tech Debt（簡報）

- TECH-INERTIA-01: `HandleInertiaRequests::share()` 整合（seo/tracking/settings/locale）— 6 次 meta-review 跟催，未補
- TECH-EMAIL-QUEUE-01: 同步 Mail::send 未改 queue
- TECH-FORMBLD-SPEC: form_builder.* vs spec form.* 命名 drift
- TECH-IMPORT-XLSX: xlsx 解析未實作
- TECH-WORKFLOW-GUARD: guards/side_effects 執行器未實作
- 其他 40+ 條各 stage 延後的 UI / 進階功能項

（詳細 carry-over 見 meta-review-1..6.md）

## Git 狀態

- Branch: main
- Total commits: ~50（每 stage 2-3 commit）
- Last: `1dbd6e4 feat(module-notification-inapp): implement FR-INAPP-* + Meta-Review 6`

## 恢復步驟

```
# 1. 確認 Codex
codex exec --full-auto "reply: ok"

# 2. 確認 tests 還綠
./vendor/bin/phpunit --testsuite=Contract

# 3. 跟 Claude 說「繼續 Stage 22」或貼原 loop prompt
```

---

**暫停時間**：Stage 21 後（user pause for quota management）
