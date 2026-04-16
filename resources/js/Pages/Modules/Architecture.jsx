/**
 * /_architecture — 這個專案為什麼長這樣、是怎麼組出來的。
 * 與 /_modules (runtime health) 為姊妹頁，共用 .assembler-manifest.json 資料。
 */
export default function Architecture(props) {
  const {
    preset, website_type, description, generated_at, core_version, tech_baseline,
    modules = [], optional_modules = [],
    managed_objects = [], admin_entries = [], public_entries = [],
    seeders = [], acceptance = [], drift = [],
  } = props;

  const plannedCount = [
    ...managed_objects, ...admin_entries, ...public_entries, ...seeders, ...acceptance,
  ].filter((x) => x.planned).length;

  return (
    <div className="min-h-screen bg-slate-50 p-6">
      <div className="max-w-6xl mx-auto">
        <header className="mb-6">
          <h1 className="text-2xl font-bold text-slate-900">專案架構</h1>
          <p className="text-sm text-slate-500 mt-1">
            preset:{' '}
            <span className="font-mono text-indigo-600">{preset || '(custom)'}</span>
            {website_type && <> · <span className="font-mono">{website_type}</span></>}
            {generated_at && <> · generated {generated_at.slice(0, 10)}</>}
            {' · '}<a href="/_modules" className="text-indigo-600 hover:underline">→ /_modules runtime 檢查</a>
            {' · '}<a href="/"          className="text-indigo-600 hover:underline">← 首頁</a>
          </p>
          {description && <p className="text-slate-700 mt-2">{description}</p>}
        </header>

        {drift.length > 0 && (
          <div className="mb-6 bg-red-50 border border-red-200 rounded-lg p-4">
            <div className="font-semibold text-red-800 mb-2">
              ⚠ Preset drift ({drift.length} 項) — 宣稱 live 但沒對應 route / seeder
            </div>
            <ul className="space-y-1 text-sm">
              {drift.map((d, i) => (
                <li key={i} className="text-red-700">
                  <code className="text-xs">{d.field}</code> · <code className="font-mono">{d.path}</code> — {d.message}
                </li>
              ))}
            </ul>
          </div>
        )}

        <div className="grid grid-cols-2 md:grid-cols-5 gap-3 mb-6">
          <Stat label="modules" value={modules.length} />
          <Stat label="managed objects" value={managed_objects.length} />
          <Stat label="admin entries" value={admin_entries.length} />
          <Stat label="public entries" value={public_entries.length} />
          <Stat label="planned 項目" value={plannedCount} tone={plannedCount > 0 ? 'amber' : 'gray'} />
        </div>

        <Section title="技術基線">
          <div className="grid grid-cols-1 md:grid-cols-3 gap-3 text-sm">
            {Object.entries(tech_baseline || {}).map(([k, v]) => (
              <div key={k} className="bg-white rounded border border-slate-200 px-3 py-2">
                <div className="text-xs uppercase tracking-wide text-slate-500">{k}</div>
                <div className="font-mono text-slate-800">{v}</div>
              </div>
            ))}
            <div className="bg-white rounded border border-slate-200 px-3 py-2">
              <div className="text-xs uppercase tracking-wide text-slate-500">core</div>
              <div className="font-mono text-slate-800">{core_version}</div>
            </div>
          </div>
        </Section>

        <Section title={`已安裝模組 (${modules.length})`}>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-2">
            {modules.map((m) => (
              <a key={m.code} href={`/_modules#${m.code}`}
                 className="bg-white rounded border border-slate-200 px-3 py-2 hover:border-indigo-300 text-sm">
                <div className="flex items-center gap-2">
                  <OriginBadge origin={m.origin} />
                  <span className="font-mono font-semibold text-slate-900">{m.code}</span>
                  <span className="text-xs text-slate-400">v{m.version}</span>
                  {m.log_only && <span className="text-xs bg-amber-100 text-amber-800 px-1.5 rounded">log-only</span>}
                </div>
                <div className="text-slate-500 text-xs mt-0.5">{m.label}</div>
              </a>
            ))}
          </div>
          {optional_modules.length > 0 && (
            <p className="mt-3 text-xs text-slate-500">
              預設包可追加模組：
              {optional_modules.map((c) => <code key={c} className="ml-1 bg-slate-100 px-1.5 py-0.5 rounded">{c}</code>)}
            </p>
          )}
        </Section>

        <Section title={`Managed objects (${managed_objects.length})`} empty={managed_objects.length === 0 ? '(無)' : null}>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-2">
            {managed_objects.map((o) => (
              <div key={o.key} className={cardStyle(o.planned)}>
                <div className="flex items-center gap-2">
                  <PlannedBadge planned={o.planned} />
                  <span className="font-semibold text-slate-900">{o.label}</span>
                  <span className="text-xs text-slate-400 font-mono">{o.key}</span>
                </div>
                <div className="text-xs text-slate-600 mt-1 space-x-2">
                  {o.route_admin && <Link path={o.route_admin} planned={o.planned}>admin</Link>}
                  {o.route_public && <Link path={o.route_public} planned={o.planned}>public</Link>}
                </div>
              </div>
            ))}
          </div>
        </Section>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
          <Section title={`Admin entries (${admin_entries.length})`}>
            <EntriesList items={admin_entries} />
          </Section>
          <Section title={`Public entries (${public_entries.length})`}>
            <EntriesList items={public_entries} />
          </Section>
        </div>

        <Section title={`Seeders (${seeders.length})`}>
          <ul className="space-y-1 text-sm">
            {seeders.map((s, i) => (
              <li key={i} className={s.planned ? 'text-slate-400' : 'text-slate-800'}>
                <PlannedBadge planned={s.planned} />{' '}
                <code className="text-xs">{s.class}</code> — {s.creates}
              </li>
            ))}
          </ul>
        </Section>

        <Section title={`Acceptance checklist (${acceptance.length})`}>
          <ol className="list-decimal list-inside space-y-2 text-sm">
            {acceptance.map((a, i) => (
              <li key={i} className={a.planned ? 'text-slate-400' : 'text-slate-800'}>
                <PlannedBadge planned={a.planned} />{' '}
                <strong>{a.step}</strong> — <span className="text-slate-600">{a.expected}</span>
              </li>
            ))}
          </ol>
        </Section>
      </div>
    </div>
  );
}

function Stat({ label, value, tone = 'indigo' }) {
  const toneClass = {
    indigo: 'text-slate-900',
    amber: 'text-amber-600',
    gray: 'text-slate-400',
  }[tone];
  return (
    <div className="bg-white rounded-lg shadow-sm px-4 py-3 border border-slate-200">
      <div className="text-xs uppercase tracking-wide text-slate-500">{label}</div>
      <div className={`text-2xl font-bold ${toneClass}`}>{value}</div>
    </div>
  );
}

function Section({ title, children, empty = null }) {
  return (
    <section className="mb-6">
      <h2 className="text-sm uppercase tracking-widest text-slate-500 mb-3">{title}</h2>
      {empty ? <p className="text-slate-400 text-sm italic">{empty}</p> : children}
    </section>
  );
}

function PlannedBadge({ planned }) {
  if (!planned) return <span className="inline-block w-2 h-2 rounded-full bg-green-500" />;
  return <span className="inline-block text-xs bg-amber-100 text-amber-800 px-1.5 rounded">規劃中</span>;
}

function OriginBadge({ origin }) {
  const styles = {
    preset:   'bg-indigo-100 text-indigo-800',
    optional: 'bg-sky-100 text-sky-800',
    extra:    'bg-slate-100 text-slate-800',
  };
  return <span className={`text-xs px-1.5 rounded ${styles[origin] ?? styles.extra}`}>{origin}</span>;
}

function Link({ path, planned, children }) {
  if (planned) return <span className="text-slate-400">{children}: <code className="font-mono">{path}</code></span>;
  return <>{children}: <a href={path} className="text-indigo-600 hover:underline font-mono">{path}</a></>;
}

function EntriesList({ items }) {
  if (!items.length) return <p className="text-slate-400 text-sm italic">(無)</p>;
  return (
    <ul className="space-y-1 text-sm">
      {items.map((e, i) => (
        <li key={i} className="flex items-center gap-2">
          <PlannedBadge planned={e.planned} />
          {e.planned ? (
            <span className="text-slate-400 font-mono text-xs">{e.path}</span>
          ) : (
            <a href={e.path} className="text-indigo-600 hover:underline font-mono text-xs">{e.path}</a>
          )}
          <span className="text-xs text-slate-600">{e.label}</span>
        </li>
      ))}
    </ul>
  );
}

function cardStyle(planned) {
  return planned
    ? 'bg-slate-50 rounded border border-dashed border-slate-300 px-3 py-2'
    : 'bg-white rounded border border-slate-200 px-3 py-2';
}
