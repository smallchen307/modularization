export default function PostsIndex({
  items = [], total = 0, page = 1, last_page = 1,
  categories = [], active_category_id = null,
}) {
  const fmt = (iso) => iso ? new Date(iso).toLocaleDateString('zh-TW', { year: 'numeric', month: 'long', day: 'numeric' }) : '';

  return (
    <div className="min-h-screen bg-slate-50">
      <header className="bg-white border-b border-slate-200">
        <div className="max-w-5xl mx-auto px-6 py-8">
          <a href="/" className="text-xs text-slate-400 hover:text-indigo-600">← 首頁</a>
          <h1 className="text-3xl font-bold text-slate-900 mt-2">文章列表</h1>
          <p className="text-sm text-slate-500 mt-1">共 {total} 篇</p>
        </div>
      </header>

      {categories.length > 0 && (
        <div className="bg-white border-b border-slate-200">
          <div className="max-w-5xl mx-auto px-6 py-3 flex flex-wrap gap-2 text-sm">
            <a href="/posts" className={`px-3 py-1 rounded ${active_category_id === null ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100'}`}>
              全部
            </a>
            {categories.map((c) => (
              <a key={c.id} href={`/posts?category_id=${c.id}`}
                 className={`px-3 py-1 rounded ${active_category_id === c.id ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100'}`}>
                {c.name}
              </a>
            ))}
          </div>
        </div>
      )}

      <main className="max-w-5xl mx-auto px-6 py-10">
        {items.length === 0 ? (
          <p className="text-slate-400 italic">尚無文章</p>
        ) : (
          <ul className="space-y-6">
            {items.map((p) => (
              <li key={p.id} className="bg-white rounded-lg shadow-sm border border-slate-200 p-6 hover:border-indigo-300 transition">
                <a href={`/posts/${p.slug}`} className="block">
                  <h2 className="text-xl font-semibold text-slate-900 hover:text-indigo-600">{p.title}</h2>
                  <p className="text-xs text-slate-400 mt-1">{fmt(p.published_at)}</p>
                  {p.excerpt && <p className="text-slate-600 mt-3">{p.excerpt}</p>}
                </a>
              </li>
            ))}
          </ul>
        )}

        {last_page > 1 && (
          <nav className="flex justify-center gap-1 mt-10 text-sm">
            {page > 1 && (
              <a href={`?page=${page - 1}${active_category_id ? '&category_id=' + active_category_id : ''}`}
                 className="px-3 py-1 rounded border border-slate-300 text-slate-600 hover:bg-slate-100">← 上一頁</a>
            )}
            <span className="px-3 py-1 text-slate-500">第 {page} / {last_page} 頁</span>
            {page < last_page && (
              <a href={`?page=${page + 1}${active_category_id ? '&category_id=' + active_category_id : ''}`}
                 className="px-3 py-1 rounded border border-slate-300 text-slate-600 hover:bg-slate-100">下一頁 →</a>
            )}
          </nav>
        )}
      </main>
    </div>
  );
}
