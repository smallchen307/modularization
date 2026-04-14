# PROJECT STATE

> 由 autonomous loop 於每階段結束後更新。
> session 中斷時，下次必須先讀本檔再繼續（EXECUTION_RULES.md Rule 9）。

## 當前階段

**Stage 0 — 規劃完成，等待 Stage 1 啟動**

## 已完成項目

- ✅ spec/full-spec.md（2957 行、34 章、238 FR、已對齊）
- ✅ spec/CONTEXT_BRIEF.md（施工說明書定位）
- ✅ spec/EXECUTION_RULES.md（10 條規則 + 防呆附則）
- ✅ IMPLEMENTATION_PLAN.md（34 階段計畫）
- ✅ PROJECT_STATE.md（本檔、初始化）

## 進行中項目

無

## 下一步

**Stage 1：Core Kernel + 專案骨架**

目標：
- 建立 Laravel 11 專案結構於 `modules/` 架構下
- 建立 core kernel：module registry、storage interface、event bus、i18n hook
- 產出 docker-compose.yml（MySQL + Redis + php-fpm + nginx）
- 跑 `php artisan serve` 能起、`docker-compose up` 能起
- 建立 tests/ 骨架 + contract/smoke 範本

依賴：無

預期輸出：
- `composer.json` + `package.json`
- `app/Core/` 目錄（Kernel、Registry、Events、Storage 介面）
- `modules/` 空目錄（等 Stage 2 填）
- `docker-compose.yml` + `.env.example`
- `README.md`（啟動步驟）

## 關鍵假設

1. **技術棧採 Ch.1.1 v0 預設**（Laravel 11 + Inertia + React）— 規格明寫、無歧義
2. **PHP 8.3、Node 20、MySQL 8、Redis 7**（LTS + Laravel 11 要求）
3. **使用 Inertia 2.x**（Laravel 11 相容版本）
4. **使用 Laravel Breeze Inertia-React preset** 作為 auth 起點（非最小實作，但符合 v0 精神 "不過度客製化"）
5. **測試框架 Pest 3**（Laravel 11 預設 + 可讀性佳）
6. **所有模組放 `modules/module-<name>/` 下**（Ch.28 架構）
7. **code comment 語言採英文**（技術一致性 + IDE 工具相容），但 docs / README 用繁中
8. **不啟用 Laravel Octane**（一人工作室不需要、增加部署複雜度）
9. **不啟用 Sanctum 外的 auth guard**（Ch.7.1 只提 token 即可）

## 風險 / 待辦

- [ ] Stage 1 完成後需驗證 docker-compose 真能起（避免環境問題拖後面所有階段）
- [ ] Inertia 2 + React 18 的 hot reload 配置可能花時間
- [ ] 需確認 Laravel 11 的 `bootstrap/providers.php` 新結構如何容納模組自註冊
- [ ] MySQL 8 default auth plugin 在 Docker 內可能需指定 `caching_sha2_password`

## 已知 bug / 技術債

無（尚未開始實作）

## Loop 計次器

- 總 loop wakeup 次數：0
- 本階段重試次數：0
- 連續失敗階段數：0
- 最後 Meta-Review：無

## Codex 審稿記錄

無（尚未觸發）

## Git 狀態

- Branch: main
- Last commit: `00cf679` fix(spec): align module.json commerce transitions + FR-COMMERCE-005 verify/idempotent
- Working dir clean: pending

---

**更新時間**：初始化（autonomous loop 尚未啟動）
