@component('mail::message')
# AI Alert: {{ $stock->name }} ({{ $stock->symbol }})

Hello {{ $userName }},

Our Hybrid AI Fusion Engine has detected a new **{{ $signal }}** signal for **{{ $stock->name }}** ({{ $stock->symbol }}).

@component('mail::button', ['url' => route('stock.show', ['symbol' => $stock->symbol])])
View Stock Details
@endcomponent

**Signal:** {{ $signal }}

Please log in to your dashboard to view the latest model breakdown, sentiment feed, and macro analysis.

Thanks,
Pakistan Stock AI Team
@endcomponent
