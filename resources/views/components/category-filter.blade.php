@props(['categories'])

<select
    x-model="categoryFilter"
    aria-label="Filter berdasarkan Kategori"
    class="w-full sm:w-56 px-3.5 py-2 text-xs sm:text-sm bg-white border border-slate-200 rounded-full shadow-2xs text-slate-700 font-medium focus:bg-white focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none transition cursor-pointer"
>
    <option value="all">Semua Kategori</option>
    @foreach ($categories as $cat)
        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
    @endforeach
</select>
