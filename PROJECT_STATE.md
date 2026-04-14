# PROJECT STATE

## 當前階段

**Stage 6 module-export-csv 完成。下一步 Stage 7**

## 已完成項目

### Stages 1-3 見前版本
- Stage 1 Core Kernel
- Stage 2 module-auth
- Stage 3 module-rbac-basic
- Meta-Review 1 (`meta-review-1.md`)

### Stage 4 Core QueryFilter + module-crud-pages（commit b8d0XXX + 對齊修正）
- `App\Core\QueryFilter`：parse list contract（page/per_page/sort/q/filter），支援 manifest defaultPerPage；per_page 預設 20 且上限 100
- `modules/module-crud-pages/`：
  - ResourceManifest: resourceKey/label/model/fields(searchable/sortable/filterable/rules)/defaultSort/perPage
  - ResourceRegistry: 靜態註冊，Module::permissions() 自動匯出 resource-derived keys
  - Actions: CreateResource / UpdateResource (state-aware + unique violation → CONFLICT) / DeleteResource
  - ResourceController: generic CRUD, uses QueryFilter + manifest + can:<resource>:<action>
  - Routes: GET/POST /api/{resourceKey}, GET/PUT/PATCH/DELETE /api/{resourceKey}/{id}
  - Web stubs for /admin/resources/*
- module.json depends: [module-auth, module-rbac-basic]
- 事件：resource.created / resource.updated (只在 dirty) / resource.deleted (只在成功)

### Stage 5 module-file-upload
- `modules/module-file-upload/`：完整檔案上傳模組，10 tests

### Stage 6 module-export-csv（本 stage）
- `modules/module-export-csv/`：
  - module.json: code/version/depends=[module-auth,module-crud-pages]/emits=[]/permissions=[]/routes=[GET /api/{resourceKey}/export]
  - Module.php: 實作 ModuleContract，從 module.json 載入
  - ExportServiceProvider.php: afterResolving(ModuleRegistry) + Route group（置於 CrudServiceProvider 之前）
  - Actions/ExportCsv.php: StreamedResponse + BOM + chunkById(500) + QueryFilter::fromRequest + id 欄位第一
  - Http/Controllers/ExportController.php: RESOURCE_NOT_FOUND 404 + $user->can("{$resourceKey}:export") 403
  - routes/api.php: auth:sanctum group GET /api/{resourceKey}/export
  - tests/Contract/ExportModuleTest.php: 8 tests
- bootstrap/providers.php 新增 ExportServiceProvider（置於 CrudServiceProvider 之前）
- composer.json 新增 Modules\Export\ + Modules\Export\Tests\ autoload

### Meta-Review 1 成果（stages 1-3）
- 已修 FORBIDDEN/UNAUTHORIZED 常數化、AuthenticationException handler、ErrorCodes HTTP_ERROR

### 測試驗證（實跑）
```
./vendor/bin/phpunit --testsuite=Contract
OK — Tests: 80, Assertions: 216
```

### Codex 二審記錄
| Stage | 初審 | 修後 |
|---|---|---|
| 1 | fail(6) | 14 tests pass |
| 2 | fail(7) + tech debt | 31 tests pass |
| 3 | fail(UI) + warn(2) | 44 tests pass |
| 4 | fail(5) + warn(1) | 62 tests pass |
| 5 | — | 72 tests pass |
| 6 | — | 80 tests pass |

## 下一步

**Stage 7: 待定（下個模組）**

## 關鍵假設（累積）

15. **Core QueryFilter**：whitelist-based，manifest 可提供 defaultPerPage
16. **ResourceManifest**：rules() 自動處理 required/nullable/sometimes；custom rules 會去重
17. **Unique violation → CONFLICT**：QueryException SQLSTATE=23000 或 message 含 'UNIFIED constraint' → DomainException(CONFLICT, 409)
18. **CRUD 事件 state-aware**：save/delete 回 false 不 emit；dirty 為空也不 emit
19. **module-crud-pages 硬依賴 module-rbac-basic**（不 optional，因每 action 都 can:*）
20. **File 大小/MIME 驗證在 Action 層**：FormRequest 只驗 required/file，讓 DomainException 控制正確 HTTP status code（413/415）
21. **FileServiceProvider 順序在 CrudServiceProvider 之前**：因 crud 使用 wildcard route `/api/{resourceKey}`，若 file 路由後 register 會被 crud 攔截
22. **ExportServiceProvider 順序在 CrudServiceProvider 之前**：/api/{resourceKey}/export 必須比 wildcard /api/{resourceKey} 先 register，否則 crud route 攔截
23. **Export 無 emits**：Ch.7.4 明寫 emits: []，忠實照做
24. **Export 權限動態**：permissions: [] 在 module.json，<resourceKey>:export 由各 resource manifest 動態決定，Ch.25.1 action export 管控
25. **StreamedResponse 測試**：TestResponse::streamedContent() 而非 getContent()，後者對串流回應永遠回傳 false
26. **Export controller 授權**：使用 $user->can($permission) 與 CRUD controller 相同模式，不使用 $this->authorize()（後者需要 AuthorizesRequests trait）

## 風險 / 待辦

### Tech debt（累積）
- TECH-AUTH-01..07、TECH-RBAC-01..02 延續
- TECH-CORE-02: 測試覆蓋缺口
- TECH-CRUD-01: 實際 CRUD React UI（Stage 27+ Demo）
- TECH-CRUD-02: observer veto 測試、duplicate assign 測試、optimistic locking（spec 未要求，延後）
- TECH-FILE-01: 病毒掃描（ClamAV）未實作，spec 提及但 FR 未強制（延後）
- TECH-FILE-02: 每日累計上限、重試排程未實作（spec Ch.33.6 提及但非 FR 強制）
- TECH-EXPORT-01: 大型匯出（>10 萬筆）應考慮 queue + async download URL（spec 未強制）

## Loop 計次器

- 總 loop wakeup 次數：6
- 本階段重試次數：1（authorize() → $user->can() 修正 + streamedContent() 修正）
- 連續失敗階段數：0
- 最後 Meta-Review：1（下次 Stage 7 後做 Meta-Review 2）

## Git 狀態

- Branch: main
- Recent:
  - `feat(module-export-csv): implement FR-EXPORT-001..006 + 8 contract tests`
  - `feat(module-file-upload): implement FR-FILE-001..006 + FR-ERRMAP-FILE`
  - `fix(module-crud-pages|core): address Codex review - 5 FR gaps closed`
  - `feat(module-crud-pages): implement FR-CRUD-001..010 + core QueryFilter`

---

**更新時間**：Stage 6 完成（2026-04-14）
