import { useState } from 'react';
import axios from 'axios';

export default function ProductsShow({ product }) {
  const variants = product.variants || [];
  const [selected, setSelected] = useState(variants[0]?.id ?? null);
  const [qty, setQty] = useState(1);
  const [msg, setMsg] = useState(null);
  const [busy, setBusy] = useState(false);

  const selectedVariant = variants.find((v) => v.id === selected);

  // Sprint C storefront 還沒做 cart + checkout 前端流程；這顆按鈕只是 demo
  // axios call，打到現有 /api/cart（需要 auth:sanctum session）。若沒登入會 401。
  const addToCart = async () => {
    setBusy(true); setMsg(null);
    try {
      axios.defaults.withCredentials = true;
      axios.defaults.withXSRFToken = true;
      await axios.get('/sanctum/csrf-cookie');
      await axios.post('/api/cart', { variant_id: selected, qty });
      setMsg('已加入購物車');
    } catch (err) {
      const status = err.response?.status;
      if (status === 401) setMsg('請先登入會員才能加購');
      else setMsg('加入失敗：' + (err.response?.data?.message || err.message));
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="min-h-screen bg-slate-50">
      <header className="bg-white border-b border-slate-200">
        <div className="max-w-4xl mx-auto px-6 py-4 text-sm">
          <a href="/products" className="text-slate-500 hover:text-indigo-600">← 返回商品列表</a>
        </div>
      </header>

      <article className="max-w-4xl mx-auto px-6 py-10 grid grid-cols-1 md:grid-cols-2 gap-10">
        <div className="aspect-square bg-slate-100 rounded-lg flex items-center justify-center text-slate-300 text-6xl">📦</div>

        <div>
          <h1 className="text-3xl font-bold text-slate-900 mb-4">{product.name}</h1>
          {product.description && (
            <p className="text-slate-600 mb-6">{product.description}</p>
          )}

          {variants.length > 0 ? (
            <>
              <div className="mb-4">
                <p className="text-sm font-medium text-slate-700 mb-2">選擇規格</p>
                <div className="flex flex-wrap gap-2">
                  {variants.map((v) => (
                    <button key={v.id} type="button"
                            onClick={() => setSelected(v.id)}
                            className={`px-3 py-2 rounded border text-sm ${
                              v.id === selected ? 'border-indigo-600 bg-indigo-50 text-indigo-700' : 'border-slate-300 text-slate-700 hover:border-indigo-300'
                            }`}>
                      {v.name} · NT$ {v.price}
                    </button>
                  ))}
                </div>
              </div>

              {selectedVariant && (
                <p className="text-xs text-slate-500 mb-4">
                  SKU: <code>{selectedVariant.sku}</code> · 庫存 {selectedVariant.stock}
                </p>
              )}

              <div className="flex items-center gap-3 mb-6">
                <label className="text-sm text-slate-700">數量</label>
                <input type="number" min="1" max={selectedVariant?.stock || 99}
                       value={qty}
                       onChange={(e) => setQty(Math.max(1, parseInt(e.target.value || '1', 10)))}
                       className="w-20 border border-slate-300 rounded px-2 py-1" />
              </div>

              <button onClick={addToCart} disabled={busy || !selected}
                      className="w-full bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white py-3 rounded font-medium">
                {busy ? '處理中...' : '加入購物車'}
              </button>

              {msg && <p className="text-center text-sm text-slate-600 mt-3">{msg}</p>}
            </>
          ) : (
            <p className="text-slate-400 italic">此商品尚無可販售的規格</p>
          )}
        </div>
      </article>
    </div>
  );
}
