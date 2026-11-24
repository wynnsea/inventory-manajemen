@props(['categories'])

<select
    x-model="categoryFilter"
    aria-label="Filter berdasarkan Kategori"
    class="w-full sm:w-56 px-3.5 py-1.5 text-xs sm:text-sm bg-slate-50/80 hover:bg-white border border-slate-200/90 rounded-full text-slate-700 font-medium focus:bg-white focus:border-blue-500 focus:outline-none transition"
>
    <option value="all">Semua Kategori</option>
    @foreach ($categories as $cat)
        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
    @endforeach
</select>
