<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-1.5 px-5 py-2.5 bg-brand-600 border border-transparent rounded-full font-semibold text-xs text-white tracking-wide shadow-md shadow-brand-600/25 hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 active:bg-brand-800 disabled:opacity-50 transition ease-in-out duration-150 cursor-pointer']) }}>
    {{ $slot }}
</button>
