import { useEffect, useState } from 'react';
import axios from 'axios';

export default function AdminProducts() {
  const [products, setProducts] = useState([]);
  const [loading, setLoading] = useState(true);
  const [msg, setMsg] = useState(null);

  const load = async () => {
    setLoading(true);
    try {
      axios.defaults.withCredentials = true;
      const { data } = await axios.get('/admin/panel/products/api');
      setProducts(data.items || []);
    } catch (err) {
      setMsg('載入失敗：' + (err.response?.data?.message || err.message));
    }
    setLoading(false);
  };

  useEffect(() => { load(); }, []);

  return (
    <div className="min-h-screen bg-slate-50 p-6">
      <div className="max-w-5xl mx-auto">
        <header className="mb-6">
          <a href="/_modules" className="text-xs text-slate-400 hover:text-indigo-600">← /_modules</a>
          <h1 className="text-2xl font-bold text-slate-900">商品管理</h1>
          <p className="text-sm text-slate-500">{products.length} 件商品（含下架）</p>
        </header>

        {msg && <div className="bg-red-50 border border-red-200 rounded p-3 mb-4 text-sm text-red-700">{msg}</div>}

        {loading ? <p className="text-slate-400">載入中...</p> : (
          <div className="bg-white rounded-lg border border-slate-200 overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                  <th className="px-4 py-3 text-left">ID</th>
                  <th className="px-4 py-3 text-left">名稱</th>
                  <th className="px-4 py-3">slug</th>
                  <th className="px-4 py-3">規格數</th>
                  <th className="px-4 py-3">狀態</th>
                  <th className="px-4 py-3 text-right">操作</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {products.map((p) => (
                  <tr key={p.id} className="hover:bg-slate-50">
                    <td className="px-4 py-3">{p.id}</td>
                    <td className="px-4 py-3 font-medium">{p.name}</td>
                    <td className="px-4 py-3 font-mono text-xs text-slate-500">{p.slug}</td>
                    <td className="px-4 py-3 text-center">{p.variants_count ?? 0}</td>
                    <td className="px-4 py-3 text-center">
                      <span className={`text-xs px-2 py-0.5 rounded ${p.is_active ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-500'}`}>
                        {p.is_active ? '上架' : '下架'}
                      </span>
                    </td>
                    <td className="px-4 py-3 text-right">
                      <a href={`/products/${p.slug}`} className="text-indigo-600 hover:underline text-xs">前台預覽</a>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  );
}
