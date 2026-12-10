@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border border-slate-200 bg-white text-slate-900 placeholder:text-slate-400 hover:border-slate-300 focus:bg-white focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none rounded-xl px-3.5 py-2.5 shadow-2xs text-sm transition duration-150']) }}>
