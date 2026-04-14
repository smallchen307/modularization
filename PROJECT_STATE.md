# PROJECT STATE

## 當前階段

**Stage 5 module-file-upload 完成。下一步 Stage 6**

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

### Stage 5 module-file-upload（本 stage）
- `modules/module-file-upload/`：
  - module.json: code/version/depends/emits/permissions/routes/migrations 完整定義
  - Module.php: 實作 ModuleContract，載入 module.json
  - FileServiceProvider.php: afterResolving(ModuleRegistry) + loadMigrationsFrom + Route group
  - Models/File.php: Eloquent model，cast meta 為 array
  - Actions/UploadFile.php: StorageInterface DI + 大小 guard(413) + MIME guard(415) + SHA-256 meta + EventBus::emit('file.uploaded')
  - Actions/DeleteFile.php: StorageInterface DI + DB delete + EventBus::emit('file.deleted')
  - Http/Controllers/FileController.php: store/show/destroy，標準 file object shape
  - Http/Requests/UploadFileRequest.php: 只驗 required/file，大小/MIME 由 Action 層控制以輸出正確 domain error code
  - routes/api.php: auth:sanctum group POST/GET/DELETE /api/files
  - database/migrations/2026_04_14_000201_create_files_table.php
  - tests/Contract/FileModuleTest.php: 10 tests
- bootstrap/providers.php 新增 FileServiceProvider（置於 CrudServiceProvider 之前，確保路由優先順序）
- composer.json 新增 Modules\File\ + Modules\File\Tests\ autoload

### Meta-Review 1 成果（stages 1-3）
- 已修 FORBIDDEN/UNAUTHORIZED 常數化、AuthenticationException handler、ErrorCodes HTTP_ERROR

### 測試驗證（實跑）
```
./vendor/bin/phpunit --testsuite=Contract
OK — Tests: 72, Assertions: 191
```

### Codex 二審記錄
| Stage | 初審 | 修後 |
|---|---|---|
| 1 | fail(6) | 14 tests pass |
| 2 | fail(7) + tech debt | 31 tests pass |
| 3 | fail(UI) + warn(2) | 44 tests pass |
| 4 | fail(5) + warn(1) | 62 tests pass |
| 5 | — | 72 tests pass |

## 下一步

**Stage 6: 待定（下個模組）**

## 關鍵假設（累積）

15. **Core QueryFilter**：whitelist-based，manifest 可提供 defaultPerPage
16. **ResourceManifest**：rules() 自動處理 required/nullable/sometimes；custom rules 會去重
17. **Unique violation → CONFLICT**：QueryException SQLSTATE=23000 或 message 含 'UNIFIED constraint' → DomainException(CONFLICT, 409)
18. **CRUD 事件 state-aware**：save/delete 回 false 不 emit；dirty 為空也不 emit
19. **module-crud-pages 硬依賴 module-rbac-basic**（不 optional，因每 action 都 can:*）
20. **File 大小/MIME 驗證在 Action 層**：FormRequest 只驗 required/file，讓 DomainException 控制正確 HTTP status code（413/415）
21. **FileServiceProvider 順序在 CrudServiceProvider 之前**：因 crud 使用 wildcard route `/api/{resourceKey}`，若 file 路由後 register 會被 crud 攔截

## 風險 / 待辦

### Tech debt（累積）
- TECH-AUTH-01..07、TECH-RBAC-01..02 延續
- TECH-CORE-02: 測試覆蓋缺口
- TECH-CRUD-01: 實際 CRUD React UI（Stage 27+ Demo）
- TECH-CRUD-02: observer veto 測試、duplicate assign 測試、optimistic locking（spec 未要求，延後）
- TECH-FILE-01: 病毒掃描（ClamAV）未實作，spec 提及但 FR 未強制（延後）
- TECH-FILE-02: 每日累計上限、重試排程未實作（spec Ch.33.6 提及但非 FR 強制）

## Loop 計次器

- 總 loop wakeup 次數：5
- 本階段重試次數：0
- 連續失敗階段數：0
- 最後 Meta-Review：1（下次 Stage 6 後做 Meta-Review 2）

## Git 狀態

- Branch: main
- Recent:
  - `feat(module-file-upload): implement FR-FILE-001..006 + FR-ERRMAP-FILE`
  - `fix(module-crud-pages|core): address Codex review - 5 FR gaps closed`
  - `feat(module-crud-pages): implement FR-CRUD-001..010 + core QueryFilter`

---

**更新時間**：Stage 5 完成（2026-04-14）
