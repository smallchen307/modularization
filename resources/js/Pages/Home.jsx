import { useMemo } from 'react';

/**
 * Adaptive home — picks a landing based on which modules were assembled.
 * Props come from routes/web.php `/`.
 */
export default function Home({ modules = [], entries = [], preset = null, dev_tools_available = false }) {
  const has = useMemo(() => new Set(modules.map((m) => m.code)), [modules]);

  const flavour =
    has.has('module-commerce') ? 'ecommerce' :
    has.has('module-booking')  ? 'booking'   :
    has.has('module-content')  ? 'marketing' :
    has.has('module-crud-pages') && has.has('module-dashboard') ? 'admin' :
    has.has('module-auth') ? 'auth-only' :
    'minimal';

  // CTA 一律導向 /login（各 preset Sprint C 上線對應前台後會改 primary path）。
  // 這樣即使 marketing/shop/booking flavour 的 /products /services /posts
  // 還沒實作，點 primary 按鈕也不會落到 404。
  const cover = {
    ecommerce: { title: '歡迎光臨',            subtitle: '瀏覽商品、加入購物車、結帳付款。', primary: { label: '會員登入',   path: '/login' } },
    booking:   { title: '立即預約',            subtitle: '選擇服務與時段。',               primary: { label: '會員登入',   path: '/login' } },
    marketing: { title: 'Your Brand',         subtitle: '閱讀最新文章，了解我們。',        primary: { label: '常見問題',   path: '/faq' } },
    admin:     { title: '管理後台',            subtitle: '請登入後進入後台。',             primary: { label: '登入後台',   path: '/admin/login' } },
    'auth-only': { title: '會員系統',          subtitle: '登入或註冊會員。',              primary: { label: '會員登入',   path: '/login' } },
    minimal:   { title: 'Assembled project', subtitle: '尚未選裝任何前台模組。',          primary: null },
  }[flavour];

  return (
    <div className="min-h-screen bg-gradient-to-b from-slate-50 to-slate-100">
      <section className="max-w-4xl mx-auto px-6 py-20 text-center">
        <p className="text-xs uppercase tracking-widest text-indigo-600 mb-4">{preset ? `preset: ${preset}` : 'assembled project'}</p>
        <h1 className="text-5xl font-bold text-slate-900 mb-4">{cover.title}</h1>
        <p className="text-lg text-slate-600 mb-8">{cover.subtitle}</p>
        {cover.primary && (
          <a href={cover.primary.path}
             className="inline-block bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-lg font-medium shadow">
            {cover.primary.label} →
          </a>
        )}
      </section>

      {entries.length > 0 && (
        <section className="max-w-4xl mx-auto px-6 pb-16">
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
        <footer className="text-center py-6 text-xs text-slate-400 space-x-4">
          <a href="/_modules" className="hover:text-indigo-600 hover:underline">
            /_modules — runtime 檢查
          </a>
          <a href="/_architecture" className="hover:text-indigo-600 hover:underline">
            /_architecture — 專案架構總覽
          </a>
        </footer>
      )}
    </div>
  );
}
