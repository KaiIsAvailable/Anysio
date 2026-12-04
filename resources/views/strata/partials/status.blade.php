@props(['status'])
<span @class(['rounded-full px-2 py-0.5 text-xs font-semibold capitalize',
    'bg-amber-50 text-amber-700' => in_array($status, ['issued', 'partial'], true),
    'bg-green-50 text-green-700' => in_array($status, ['paid', 'posted'], true),
    'bg-gray-100 text-gray-500' => in_array($status, ['void', 'cancelled'], true)])>{{ $status === 'issued' ? 'Unpaid' : $status }}</span>
