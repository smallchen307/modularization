export default function ServicesShow({ service }) {
  return (
    <div className="min-h-screen bg-slate-50">
      <header className="bg-white border-b border-slate-200">
        <div className="max-w-3xl mx-auto px-6 py-4 text-sm">
          <a href="/services" className="text-slate-500 hover:text-indigo-600">← 返回服務列表</a>
        </div>
      </header>

      <article className="max-w-3xl mx-auto px-6 py-10 bg-white">
        <h1 className="text-4xl font-bold text-slate-900 mb-4">{service.name}</h1>

        <div className="flex gap-6 text-sm text-slate-600 mb-8">
          <span>🕒 {service.duration_minutes} 分鐘</span>
          <span className="text-indigo-600 font-semibold">NT$ {service.price}</span>
        </div>

        {service.description && (
          <p className="text-slate-700 leading-relaxed mb-8">
            {service.description}
          </p>
        )}

        <div className="mt-10 p-6 bg-amber-50 border border-amber-200 rounded-lg">
          <p className="text-sm text-amber-800">
            <strong>線上預約系統開發中。</strong>
            目前請電話聯絡或寄信預約（詳見 <a href="/faq" className="underline">常見問題</a>）。
            線上時段選擇 + 提交預約前端將於 Sprint C 後續補齊。
          </p>
        </div>
      </article>
    </div>
  );
}
