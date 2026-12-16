@if (\App\Modules\Core\Models\Setting::query()->where('group', 'demo')->where('key', 'active')->value('value') === '1')
    <div style="background:#fef3c7;color:#92400e;padding:.5rem 1rem;font-size:.8rem;font-weight:600;text-align:center">
        Data yang tampil mencakup DATA SIMULASI (bukan data operasional nyata). Jangan dijalankan di produksi.
    </div>
@endif
