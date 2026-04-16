# PROJECT STATE

## 當前階段

**✅ Phase 1（Reference Stack 組裝規格）Sprint A–F 全部完成**

由計劃書 `/Users/smallchen307/Desktop/接案模板庫實作計劃書（Phase 1：Reference Stack 組裝規格）.md` 驅動。

## Phase 1 成果

| Sprint | 交付 | Codex 驗收 |
|---|---|---|
| A | Preset schema v2 + 7 網站類型 preset（brand-site / blog / shop / booking-service / member / admin / automation + minimal）| pass（4 輪）|
| B | 19 sample seeders + assembler `--bootstrap` 自動執行 | pass（2 輪）|
| C | 前端覆蓋 5/6 模組（content/commerce/booking/settings/dashboard Inertia 頁）| pass（4 輪）|
| D | `/_architecture` 架構總覽頁 + `preset:lint` CI guardrail | pass（2 輪）|
| E | assembler 三層互動流程（網站類型 → preset → 額外模組）| pass（合併 F 輪審）|
| F | 5 個網站類型 DoD 驗收（home/login/\_modules/\_architecture/whoami 全 200）| **pass（3 輪 Codex）** |

## 測試狀態

```
Contract: 349 / 349  ✓
preset:lint: 8 / 8 clean，總 planned 標記 57 項（Sprint B-F 已消化 29 項）
346/346 contract (Phase 0 base) + 3 guest cart tests (Sprint C)
```

## Phase 1 新增指令

```
php artisan preset:lint            # 檢查 preset drift（非 planned entry 必有 runtime route）
php artisan preset:seed            # 跑 assembled 專案的 sample seeder
php artisan preset:seed --dry-run
php artisan auth:make-admin        # 建 super-admin + 綁全部 permissions

./bin/assembler new <dir>                                        # 三層互動流程
./bin/assembler new <dir> --preset=brand-site --bootstrap        # 一條搞定
./bin/assembler new <dir> --preset=... --bootstrap --admin-email=x --admin-password=y
```

## Phase 1 新增頁

- `/` 自適應首頁（依 preset flavour 換 cover）
- `/login` 正式 session 登入頁
- `/faq` FAQ accordion
- `/posts` + `/posts/{slug}` 文章列表/單篇（content）
- `/products` + `/products/{slug}` 商品列表/單篇（commerce）
- `/services` + `/services/{slug}` 服務列表/單篇（booking）
- `/admin/panel` 管理儀表板 SPA shell（dashboard）
- `/admin/panel/settings` 系統設定 UI（settings）
- `/_modules` runtime 檢查（dev）
- `/_architecture` 專案架構總覽（dev）
- `/_auth/whoami` auth session 診斷（dev）

## DoD 驗收（Sprint F）

| Preset | /  | /login | /_modules | /_architecture | auth session |
|---|---|---|---|---|---|
| brand-site | 200 | 200 | 200 | 200 | ✓ |
| blog | 200 | 200 | 200 | 200 | ✓ |
| shop | 200 | 200 | 200 | 200 | ✓ |
| booking-service | 200 | 200 | 200 | 200 | ✓ |
| admin | 200 | 200 | 200 | 200 | ✓ |

## Phase 0 累積（沿用）

- 25 模組（Laravel 13 / PHP 8.3 / React 19 / Vite 8 / Tailwind 4）
- 8 個 Demo（legacy，搬到 assembler/presets/legacy/）
- Assembler CLI + pre-flight 9 項檢查
- Auth/Session/Permission 全通（Sanctum stateful + AcceptDirectBrowserNavigation middleware）

## Phase 2 指向

計劃書 §10 明示這是第一階段。未做：multi-stack adapter、module-crud-pages
通用 admin、form/workflow 完整前端、member 專區前端、/admin 整站 SPA 化。

## Git

- Branch: main
- Total commits (Phase 1): ~15
- Last commit 範圍：Sprint A (38404a1) → Sprint F (b51a389)
