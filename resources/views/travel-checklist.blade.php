<x-coursework-layout title="Travel checklist">
    <h1>AI travel checklist</h1>
    <p>Choose a destination and trip purpose to draft a checklist for staff review.</p>
    @unless ($configured)
        <p role="status">The AI service needs to be configured by an administrator.</p>
    @endunless
    <form method="post" action="{{ route('books.travel-checklist.store') }}">
        @csrf
        <x-checklist-select label="Destination" name="destination" :options="$destinations" :selected="$trip['destination'] ?? null" />
        <x-checklist-select label="Trip purpose" name="purpose" :options="$purposes" :selected="$trip['purpose'] ?? null" />
        @error('checklist') <p class="error" role="alert">{{ $message }}</p> @enderror
        <button type="submit">Generate draft</button>
    </form>
    @isset($checklist)
        <article>
            <h2>Draft checklist</h2>
            <p>Verify travel requirements with the relevant authorities before sharing this draft.</p>
            <div class="draft">{{ $checklist }}</div>
        </article>
    @endisset
</x-coursework-layout>
