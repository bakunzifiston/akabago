{{-- Visible summary of every validation error. Needed where an Action validates field names that differ from the form's input ids. --}}
@if ($errors->any())
    <div role="alert" class="mb-6 rounded-card bg-coral-100 p-4 font-bold text-coral-700">
        <ul class="list-disc space-y-1 pl-5">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
