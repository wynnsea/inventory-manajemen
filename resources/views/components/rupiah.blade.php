@props(['amount'])

@if ($amount === null)
    <span {{ $attributes->class('text-slate-400') }}>-</span>
@else
    <span {{ $attributes }}>{{ \App\Models\RestockOrder::formatRupiah($amount) }}</span>
@endif
