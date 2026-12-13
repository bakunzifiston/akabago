@if (session('status'))
    <div role="status" class="mb-6 rounded-card bg-brand-100 p-4 font-bold text-brand-900">{{ session('status') }}</div>
@endif
