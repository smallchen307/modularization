export default function ProductsIndex({ items = [], total = 0, page = 1, last_page = 1 }) {
  const priceRange = (variants) => {
    if (!variants?.length) return '';
    const prices = variants.map((v) => v.price).filter(Number.isFinite);
    if (!prices.length) return '';
    const min = Math.min(...prices);
    const max = Math.max(...prices);
    return min === max ? `NT$ ${min}` : `NT$ ${min} – ${max}`;
  };
  const totalStock = (variants) => (variants || []).reduce((s, v) => s + (v.stock || 0), 0);

  return (
    <div className="min-h-screen bg-slate-50">
      <header className="bg-white border-b border-slate-200">
        <div className="max-w-6xl mx-auto px-6 py-8">
          <a href="/" className="text-xs text-slate-400 hover:text-indigo-600">← 首頁</a>
          <h1 className="text-3xl font-bold text-slate-900 mt-2">商品列表</h1>
          <p className="text-sm text-slate-500 mt-1">共 {total} 件</p>
        </div>
      </header>

      <main className="max-w-6xl mx-auto px-6 py-10">
        {items.length === 0 ? (
          <p className="text-slate-400 italic">尚無商品</p>
        ) : (
          <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
            {items.map((p) => {
              const stock = totalStock(p.variants);
              return (
                <a key={p.id} href={`/products/${p.slug}`}
                   className="group bg-white rounded-lg border border-slate-200 overflow-hidden hover:border-indigo-300 hover:shadow-md transition">
                  <div className="aspect-square bg-slate-100 flex items-center justify-center text-slate-300 text-4xl">
                    {/* Cover image 未實作 file 模組時的 fallback */}
                    📦
                  </div>
                  <div className="p-4">
                    <h3 className="font-semibold text-slate-900 group-hover:text-indigo-600">{p.name}</h3>
                    <p className="text-sm text-indigo-600 font-medium mt-2">{priceRange(p.variants)}</p>
                    <p className="text-xs text-slate-400 mt-1">
                      {stock > 0 ? `${p.variants?.length || 0} 規格 · 庫存 ${stock}` : '暫時缺貨'}
                    </p>
                  </div>
                </a>
              );
            })}
          </div>
        )}

        {last_page > 1 && (
          <nav className="flex justify-center gap-1 mt-10 text-sm">
            {page > 1 && (
              <a href={`?page=${page - 1}`} className="px-3 py-1 rounded border border-slate-300 text-slate-600 hover:bg-slate-100">← 上一頁</a>
            )}
            <span className="px-3 py-1 text-slate-500">第 {page} / {last_page} 頁</span>
            {page < last_page && (
              <a href={`?page=${page + 1}`} className="px-3 py-1 rounded border border-slate-300 text-slate-600 hover:bg-slate-100">下一頁 →</a>
            )}
          </nav>
        )}
      </main>
    </div>
  );
}
