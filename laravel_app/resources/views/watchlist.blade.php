@extends('layouts.app')

@section('title', 'My Watchlist - Pakistan Stock AI')

@section('content')
<div class="space-y-8">
    
    <!-- Header -->
    <div>
        <h1 class="font-outfit text-3xl font-extrabold tracking-tight bg-gradient-to-r from-slate-100 to-slate-300 dark:from-white dark:to-slate-400 bg-clip-text text-transparent">
            My Watchlist
        </h1>
        <p class="text-slate-500 dark:text-slate-400 mt-1">Monitor customized stocks and get immediate buy/sell notification alerts.</p>
    </div>

    <!-- Table -->
    <div class="glass-panel rounded-2xl overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-800 flex items-center justify-between">
            <h2 class="font-outfit text-xl font-bold">Watched Securities</h2>
            <span class="text-xs font-semibold px-2.5 py-1 rounded bg-slate-800 text-slate-300">{{ $watchlist->count() }} Items</span>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="text-slate-400 text-xs uppercase border-b border-slate-800 bg-slate-900/30">
                        <th class="py-4 px-6 font-semibold">Symbol</th>
                        <th class="py-4 px-6 font-semibold">Name</th>
                        <th class="py-4 px-6 font-semibold">Asset Type</th>
                        <th class="py-4 px-6 font-semibold text-center">Current AI Signal</th>
                        <th class="py-4 px-6 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50">
                    @forelse($watchlist as $item)
                        @php
                            $stock = $item->stock;
                            $pred = $stock->predictions->first();
                            $sig = $pred ? $pred->signal : 'HOLD';
                            
                            $badgeClass = 'bg-amber-500/10 text-amber-500 glow-hold';
                            if ($sig === 'BUY') $badgeClass = 'bg-emerald-500/10 text-emerald-400 glow-buy';
                            if ($sig === 'SELL') $badgeClass = 'bg-red-500/10 text-red-400 glow-sell';
                        @endphp
                        <tr class="hover:bg-slate-800/20 transition-colors">
                            <td class="py-4 px-6 font-semibold text-emerald-400 font-outfit">
                                <a href="{{ route('stock.show', $stock->symbol) }}" class="hover:underline">{{ str_replace('.KA', '', $stock->symbol) }}</a>
                            </td>
                            <td class="py-4 px-6 text-sm text-slate-300 font-medium">{{ $stock->name }}</td>
                            <td class="py-4 px-6 text-sm text-slate-400 capitalize">{{ $stock->type === 'mutual_fund' ? 'Mutual Fund' : 'Equities Stock' }}</td>
                            <td class="py-4 px-6 text-center">
                                <span class="inline-block px-3 py-1 rounded-full text-xs font-bold tracking-wide border border-transparent {{ $badgeClass }}">
                                    {{ $sig }}
                                </span>
                            </td>
                            <td class="py-4 px-6 text-right space-x-2">
                                <button onclick="toggleWatchlist(this, {{ $stock->id }})" class="p-2 rounded-xl text-yellow-500 hover:text-red-400 transition-colors" title="Remove from Watchlist">
                                    ★
                                </button>
                                <a href="{{ route('stock.show', $stock->symbol) }}" class="inline-block bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-semibold px-3 py-2 rounded-xl transition-all">
                                    Details
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 px-6 text-center text-sm text-slate-500">
                                Your watchlist is currently empty. Star stocks on the <a href="{{ route('dashboard') }}" class="text-emerald-400 hover:underline">main dashboard</a> to follow them here.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Toast Alert -->
<div id="toast" class="fixed bottom-5 right-5 glass-panel px-4 py-3 rounded-xl shadow-2xl text-sm border border-emerald-500/20 translate-y-20 opacity-0 transition-all duration-300 z-50 flex items-center space-x-2">
    <span class="text-emerald-400 font-bold">✔</span>
    <span id="toast-msg" class="text-slate-300 font-medium">Action successful</span>
</div>
@endsection

@section('scripts')
<script>
    function showToast(message) {
        const toast = document.getElementById('toast');
        const toastMsg = document.getElementById('toast-msg');
        toastMsg.textContent = message;
        toast.classList.remove('translate-y-20', 'opacity-0');
        
        setTimeout(() => {
            toast.classList.add('translate-y-20', 'opacity-0');
        }, 3000);
    }

    function toggleWatchlist(button, stockId) {
        const token = '{{ csrf_token() }}';
        
        fetch('{{ route("watchlist.toggle") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token
            },
            body: JSON.stringify({ stock_id: stockId })
        })
        .then(res => res.json())
        .then(data => {
            showToast(data.message);
            // Reload page to update list
            setTimeout(() => window.location.reload(), 500);
        })
        .catch(err => {
            console.error('Error:', err);
            showToast('Failed to update watchlist');
        });
    }
</script>
@endsection
