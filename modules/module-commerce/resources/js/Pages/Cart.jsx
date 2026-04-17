import { useEffect, useState } from 'react';
import axios from 'axios';

export default function Cart() {
  const [cart, setCart] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    axios.defaults.withCredentials = true;
    axios.defaults.withXSRFToken = true;
    axios.get('/api/cart').then(({data}) => setCart(data)).catch(() => {}).finally(() => setLoading(false));
  }, []);

  const remove = async (itemId) => {
    await axios.get('/sanctum/csrf-cookie');
    await axios.delete(`/api/cart/${itemId}`);
    const {data} = await axios.get('/api/cart');
    setCart(data);
  };

  const items = cart?.items || cart?.cart?.items || [];
  const total = items.reduce((s, i) => s + (i.price || 0) * (i.qty || 0), 0);

  return (
    <div className="min-h-screen bg-slate-50 px-4 py-12">
      <div className="max-w-2xl mx-auto">
        <a href="/products" className="text-xs text-slate-400 hover:text-indigo-600">← 繼續逛</a>
        <h1 className="text-3xl font-bold text-slate-900 mt-2 mb-6">購物車</h1>
        {loading ? <p className="text-slate-400">載入中...</p> : items.length === 0 ? (
          <p className="text-slate-400 italic">購物車是空的。<a href="/products" className="text-indigo-600 hover:underline">去逛逛</a></p>
        ) : (
          <>
            <div className="bg-white rounded-lg border border-slate-200 divide-y">
              {items.map((item) => (
                <div key={item.id} className="p-4 flex items-center justify-between">
                  <div><div className="font-medium">{item.product_name} — {item.variant_name}</div><div className="text-xs text-slate-500">x{item.qty} · NT$ {item.price}</div></div>
                  <button onClick={() => remove(item.id)} className="text-red-500 hover:underline text-xs">移除</button>
                </div>
              ))}
            </div>
            <div className="mt-4 flex items-center justify-between">
              <span className="text-lg font-bold">合計 NT$ {total}</span>
              <a href="/checkout" className="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded font-medium">前往結帳 →</a>
            </div>
          </>
        )}
      </div>
    </div>
  );
}
