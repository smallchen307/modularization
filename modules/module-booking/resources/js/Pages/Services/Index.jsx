export default function ServicesIndex({ services = [] }) {
  return (
    <div className="min-h-screen bg-slate-50">
      <header className="bg-white border-b border-slate-200">
        <div className="max-w-5xl mx-auto px-6 py-8">
          <a href="/" className="text-xs text-slate-400 hover:text-indigo-600">← 首頁</a>
          <h1 className="text-3xl font-bold text-slate-900 mt-2">服務項目</h1>
          <p className="text-sm text-slate-500 mt-1">共 {services.length} 項</p>
        </div>
      </header>

      <main className="max-w-5xl mx-auto px-6 py-10">
        {services.length === 0 ? (
          <p className="text-slate-400 italic">尚未開放預約</p>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 gap-5">
            {services.map((s) => (
              <a key={s.id} href={`/services/${s.slug}`}
                 className="bg-white rounded-lg border border-slate-200 p-6 hover:border-indigo-300 hover:shadow-md transition group">
                <h3 className="text-xl font-semibold text-slate-900 group-hover:text-indigo-600">{s.name}</h3>
                {s.description && (
                  <p className="text-slate-600 mt-2 line-clamp-2">{s.description}</p>
                )}
                <div className="mt-4 flex items-center justify-between text-sm">
                  <span className="text-slate-500">{s.duration_minutes} 分鐘</span>
                  <span className="text-indigo-600 font-semibold">NT$ {s.price}</span>
                </div>
              </a>
            ))}
          </div>
        )}
      </main>
    </div>
  );
}
