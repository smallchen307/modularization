import { useMemo } from 'react';

/**
 * Adaptive home — picks a landing based on which modules were assembled.
 * Visual spec §5: 顯示 managed_objects + public_entries + dev 雙入口。
 */
export default function Home({
  modules = [], entries = [], preset = null,
  website_type = null, description = null,
  managed_objects = [], public_entries = [],
  dev_tools_available = false,
}) {
  const has = useMemo(() => new Set(modules.map((m) => m.code)), [modules]);

  const flavour =
    has.has('module-commerce') ? 'ecommerce' :
    has.has('module-booking')  ? 'booking'   :
    has.has('module-content')  ? 'marketing' :
    has.has('module-crud-pages') && has.has('module-dashboard') ? 'admin' :
    has.has('module-auth') ? 'auth-only' :
    'minimal';

  const cover = {
    ecommerce: { title: '歡迎光臨',            subtitle: '瀏覽商品、加入購物車、結帳付款。', primary: { label: '會員登入',   path: '/login' } },
    booking:   { title: '立即預約',            subtitle: '選擇服務與時段。',               primary: { label: '會員登入',   path: '/login' } },
    marketing: { title: 'Your Brand',         subtitle: '閱讀最新文章，了解我們。',        primary: { label: '常見問題',   path: '/faq' } },
    admin:     { title: '管理後台',            subtitle: '請登入後進入後台。',             primary: { label: '登入後台',   path: '/admin/login' } },
    'auth-only': { title: '會員系統',          subtitle: '登入或註冊會員。',              primary: { label: '會員登入',   path: '/login' } },
    minimal:   { title: 'Assembled project', subtitle: '尚未選裝任何前台模組。',          primary: null },
  }[flavour];

  const liveEntries = public_entries.filter((e) => !e.planned);
  const liveObjects = managed_objects.filter((o) => !o.planned);

  return (
    <div className="min-h-screen bg-gradient-to-b from-slate-50 to-slate-100">
      <section className="max-w-4xl mx-auto px-6 py-16 text-center">
        <p className="text-xs uppercase tracking-widest text-indigo-600 mb-4">
          {website_type && <span className="mr-2">{website_type}</span>}
          {preset ? `preset: ${preset}` : 'assembled project'}
        </p>
        <h1 className="text-5xl font-bold text-slate-900 mb-4">{cover.title}</h1>
        <p className="text-lg text-slate-600 mb-6">{description || cover.subtitle}</p>
        {cover.primary && (
          <a href={cover.primary.path}
             className="inline-block bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-lg font-medium shadow">
            {cover.primary.label} →
          </a>
        )}
      </section>

      {liveEntries.length > 0 && (
        <section className="max-w-4xl mx-auto px-6 pb-10">
          <h2 className="text-sm uppercase tracking-widest text-slate-500 mb-4">前台入口</h2>
          <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
            {liveEntries.map((e) => (
              <a key={e.path} href={e.path}
                 className="bg-white rounded-lg px-4 py-3 shadow-sm hover:shadow border border-slate-200 hover:border-indigo-300 transition">
                <div className="font-mono text-sm text-slate-800">{e.path}</div>
                <div className="text-xs text-slate-500 mt-0.5">{e.label}</div>
              </a>
            ))}
          </div>
        </section>
      )}

      {liveObjects.length > 0 && (
        <section className="max-w-4xl mx-auto px-6 pb-10">
          <h2 className="text-sm uppercase tracking-widest text-slate-500 mb-4">此專案管理的資料</h2>
          <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
            {liveObjects.map((o) => (
              <div key={o.key} className="bg-white rounded-lg px-4 py-3 border border-slate-200">
                <div className="font-semibold text-slate-800">{o.label}</div>
                <div className="text-xs text-slate-400 font-mono">{o.key}</div>
                <div className="mt-2 text-xs space-x-2">
                  {o.route_admin && <a href={o.route_admin} className="text-indigo-600 hover:underline">admin</a>}
                  {o.route_public && <a href={o.route_public} className="text-indigo-600 hover:underline">public</a>}
                </div>
              </div>
            ))}
          </div>
        </section>
      )}

      {/* Fallback: 若沒 preset / public_entries（例如 registry 自己瀏覽），
          仍顯示原 entries 讓使用者能點 */}
      {liveEntries.length === 0 && entries.length > 0 && (
        <section className="max-w-4xl mx-auto px-6 pb-10">
          <h2 className="text-sm uppercase tracking-widest text-slate-500 mb-4">此專案已安裝的入口</h2>
          <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
            {entries.map((e) => (
              <a key={e.module + e.path} href={e.path}
                 className="bg-white rounded-lg px-4 py-3 shadow-sm hover:shadow border border-slate-200 hover:border-indigo-300 transition">
                <div className="text-xs text-slate-400">{e.module}</div>
                <div className="font-mono text-sm text-slate-800">{e.path}</div>
              </a>
            ))}
          </div>
        </section>
      )}

      {dev_tools_available && (
        <footer className="border-t border-slate-200 mt-6">
          <div className="max-w-4xl mx-auto px-6 py-6 flex flex-wrap justify-center gap-6 text-sm">
            <a href="/_modules" className="text-slate-500 hover:text-indigo-600 hover:underline">
              🔧 模組檢查 /_modules
            </a>
            <a href="/_architecture" className="text-slate-500 hover:text-indigo-600 hover:underline">
              🗺 技術架構 /_architecture
            </a>
            <a href="/_auth/whoami" className="text-slate-500 hover:text-indigo-600 hover:underline">
              👤 auth 診斷 /_auth/whoami
            </a>
          </div>
        </footer>
      )}
    </div>
  );
}
