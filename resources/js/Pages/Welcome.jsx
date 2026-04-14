export default function Welcome({ message }) {
  return (
    <div className="min-h-screen flex items-center justify-center bg-slate-50">
      <div className="text-center p-8">
        <h1 className="text-3xl font-bold mb-4 text-slate-900">{message}</h1>
        <p className="text-slate-600">Core kernel is alive.</p>
      </div>
    </div>
  );
}
