/**
 * /_modules — developer verification overview.
 * Shows per-module: loaded / routes / tables present / frontend pages / entries.
 */
export default function ModulesDashboard({ modules = [], preset = null, website_type = null, generated_at = null }) {
  return (
    <div className="min-h-screen bg-slate-50 p-6">
      <div className="max-w-6xl mx-auto">
        <header className="mb-8">
          <h1 className="text-2xl font-bold text-slate-900">模組檢查儀表板</h1>
          <p className="text-sm text-slate-500 mt-1">
            {website_type && <><span className="font-mono bg-indigo-100 text-indigo-700 px-2 py-0.5 rounded">{website_type}</span> · </>}
            preset:{' '}
            <span className="font-mono text-indigo-600">{preset || '(custom)'}</span>
            {generated_at && <> · generated {generated_at.slice(0, 10)}</>}
          </p>
          <p className="text-sm mt-2">
            <a href="/_architecture" className="text-indigo-600 hover:underline">→ /_architecture 架構總覽</a>
            {' · '}<a href="/" className="text-indigo-600 hover:underline">← 首頁</a>
          </p>
        </header>

        <div className="mb-4 grid grid-cols-2 md:grid-cols-5 gap-3">
          <Stat label="modules installed" value={modules.length} />
          <Stat label="tables"         value={modules.reduce((a, m) => a + m.tables.length, 0)} />
          <Stat label="routes"         value={modules.reduce((a, m) => a + m.routes.length, 0)} />
          <Stat label="frontend pages" value={modules.reduce((a, m) => a + m.pages.length, 0)} />
          <Stat label="entry URLs"     value={modules.reduce((a, m) => a + m.entries.length, 0)} />
        </div>

        <div className="space-y-4">
          {modules.map((m) => <ModuleCard key={m.code} m={m} />)}
        </div>
      </div>
    </div>
  );
}

function Stat({ label, value }) {
  return (
    <div className="bg-white rounded-lg shadow-sm px-4 py-3 border border-slate-200">
      <div className="text-xs uppercase tracking-wide text-slate-500">{label}</div>
      <div className="text-2xl font-bold text-slate-900">{value}</div>
    </div>
  );
}

function ModuleCard({ m }) {
  const tablesOk = m.tables.every((t) => t.present);
  const bad =
    (!m.loaded) ||
    (m.tables.length > 0 && !tablesOk) ||
    (m.routes.length === 0 && m.declared_routes.length > 0);

  return (
    <div id={m.code} className="bg-white rounded-lg shadow-sm border border-slate-200 overflow-hidden scroll-mt-4">
      <div className="px-5 py-3 flex items-center justify-between border-b border-slate-100">
        <div>
          <div className="flex items-center gap-2">
            <span className={`inline-block w-2 h-2 rounded-full ${bad ? 'bg-red-500' : 'bg-green-500'}`} />
            <span className="font-mono text-sm font-semibold text-slate-900">{m.code}</span>
            <span className="text-xs text-slate-400">v{m.version}</span>
            {m.log_only && <span className="text-xs bg-amber-100 text-amber-800 px-1.5 rounded">log-only</span>}
          </div>
          <div className="text-sm text-slate-600 mt-0.5">{m.label}</div>
        </div>
        <div className="text-right">
          <div className="text-xs text-slate-500 font-mono">
            {m.routes.length}/{m.declared_routes.length} routes
          </div>
          <a href={`/_architecture#${m.code}`}
             className="text-xs text-indigo-600 hover:underline mt-1 inline-block">
            在架構圖中查看 →
          </a>
        </div>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-3 px-5 py-4 text-sm">
        <Section title="Tables" empty="(none declared)" items={m.tables.map((t) => (
          <li key={t.name} className="flex items-center gap-2">
            <span className={`text-xs ${t.present ? 'text-green-600' : 'text-red-600'}`}>
              {t.present ? '✓' : '✗'}
            </span>
            <code className="text-xs text-slate-700">{t.name}</code>
          </li>
        ))} />

        <Section title="Frontend pages" empty="(no Inertia pages shipped)" items={m.pages.map((p) => (
          <li key={p}>
            <code className="text-xs text-slate-700">{p}</code>
          </li>
        ))} />

        <Section title="Dependencies" empty="(no deps)" items={m.dependencies.map((d) => (
          <li key={d}><code className="text-xs text-slate-700">{d}</code></li>
        ))} />

        <Section title="Entry URLs" empty="(no public GETs)" items={m.entries.map((e) => (
          <li key={e.path}>
            <a href={e.path} className="text-indigo-600 hover:underline font-mono text-xs">{e.path}</a>
          </li>
        ))} />
      </div>

      {m.routes.length > 0 && (
        <details className="px-5 py-2 border-t border-slate-100 bg-slate-50">
          <summary className="text-xs text-slate-600 cursor-pointer hover:text-slate-900">
            registered routes ({m.routes.length})
          </summary>
          <ul className="mt-2 space-y-1">
            {m.routes.map((r) => (
              <li key={r.method + r.uri} className="font-mono text-xs text-slate-700">
                <span className="inline-block w-14 text-indigo-600">{r.method}</span>
                {r.uri}
                {r.name && <span className="text-slate-400 ml-2">({r.name})</span>}
              </li>
            ))}
          </ul>
        </details>
      )}
    </div>
  );
}

function Section({ title, items, empty }) {
  return (
    <div>
      <div className="text-xs uppercase tracking-wide text-slate-500 mb-1">{title}</div>
      {items.length === 0 ? (
        <p className="text-xs text-slate-400 italic">{empty}</p>
      ) : (
        <ul className="space-y-0.5">{items}</ul>
      )}
    </div>
  );
}
