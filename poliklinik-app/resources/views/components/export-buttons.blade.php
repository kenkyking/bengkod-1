@props(['data'])
<a href="{{ route('admin.export', [$data, 'excel']) }}"
    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-emerald-600 text-emerald-700 hover:bg-emerald-50 text-sm font-semibold">
    <i class="fas fa-file-excel"></i> Export Excel
</a>
<a href="{{ route('admin.export', [$data, 'pdf']) }}"
    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-red-500 text-red-600 hover:bg-red-50 text-sm font-semibold">
    <i class="fas fa-file-pdf"></i> Export PDF
</a>
