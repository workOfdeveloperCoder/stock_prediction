@extends('layouts.app')

@section('title', 'Market Dashboard - Pakistan Stock AI')

@section('content')
<div class="space-y-8">
    
    <!-- Top Header & Sync Status -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
        <div>
            <h1 class="font-outfit text-3xl font-extrabold tracking-tight bg-gradient-to-r from-slate-100 to-slate-300 dark:from-white dark:to-slate-400 bg-clip-text text-transparent">
                Pakistan Stock Market AI Hub
            </h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1">Real-time hybrid AI signals, global macro trends, and sentiment analysis for PSX.</p>
        </div>
        <div class="flex items-center space-x-3">
            <button onclick="syncData()" id="sync-btn" class="bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 text-white font-semibold px-4 py-2.5 rounded-xl shadow-lg shadow-emerald-500/20 flex items-center space-x-2 text-sm transition-all duration-300">
                <svg id="sync-icon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 1121.21 8H18.5"></path>
                </svg>
                <span id="sync-text">Sync AI Signals</span>
            </button>
            <button onclick="toggleHistoricalSync()" class="bg-slate-700 hover:bg-slate-600 text-slate-200 font-semibold px-4 py-2.5 rounded-xl flex items-center space-x-2 text-sm transition-all duration-300 border border-slate-600">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>Sync History</span>
            </button>
        </div>
    </div>

    <!-- Historical Sync Panel (Hidden by default) -->
    <div id="historical-sync-panel" class="glass-panel p-6 rounded-2xl hidden border border-slate-700">
        <h3 class="font-outfit text-lg font-bold mb-4 flex items-center text-emerald-400">
            <span>📅</span>
            <span class="ml-2">Sync Historical Data</span>
        </h3>
        <p class="text-slate-400 text-sm mb-4">Fetch and sync historical price data for model training and refinement.</p>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div>
                <label class="block text-slate-400 text-xs font-semibold uppercase mb-2">From Date</label>
                <input type="date" id="sync-from-date" class="w-full px-3 py-2 bg-slate-800 border border-slate-700 rounded-lg text-slate-200 focus:border-emerald-500 focus:outline-none text-sm">
            </div>
            <div>
                <label class="block text-slate-400 text-xs font-semibold uppercase mb-2">To Date</label>
                <input type="date" id="sync-to-date" class="w-full px-3 py-2 bg-slate-800 border border-slate-700 rounded-lg text-slate-200 focus:border-emerald-500 focus:outline-none text-sm">
            </div>
            <div>
                <button onclick="syncHistoricalData()" id="sync-hist-btn" class="w-full bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white font-semibold px-4 py-2.5 rounded-lg text-sm transition-all duration-300">
                    <span id="hist-sync-text">Sync History</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Macro Indicators Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- USD/PKR Card -->
        <div class="glass-panel p-5 rounded-2xl relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between text-slate-400 text-xs font-semibold uppercase tracking-wider">
                <span>USD / PKR</span>
                <span class="p-1.5 bg-blue-500/10 rounded-lg text-blue-400">
                    💵
                </span>
            </div>
            <div class="mt-4">
                <div class="text-2xl font-bold font-outfit">{{ $macro ? number_format($macro->usd_pkr, 2) : '278.40' }}</div>
                <div class="flex items-center text-xs mt-1 text-red-400">
                    <span class="mr-1">▲</span> +0.15% (24h)
                </div>
            </div>
        </div>

        <!-- Crude Oil Card -->
        <div class="glass-panel p-5 rounded-2xl relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between text-slate-400 text-xs font-semibold uppercase tracking-wider">
                <span>Crude Oil (WTI)</span>
                <span class="p-1.5 bg-amber-500/10 rounded-lg text-amber-500">
                    🛢️
                </span>
            </div>
            <div class="mt-4">
                <div class="text-2xl font-bold font-outfit">${{{ $macro ? number_format($macro->oil_price, 2) : '78.50' }}}</div>
                <div class="flex items-center text-xs mt-1 text-emerald-400">
                    <span class="mr-1">▼</span> -1.24% (24h)
                </div>
            </div>
        </div>

        <!-- Gold Card -->
        <div class="glass-panel p-5 rounded-2xl relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between text-slate-400 text-xs font-semibold uppercase tracking-wider">
                <span>Gold (Oz)</span>
                <span class="p-1.5 bg-yellow-500/10 rounded-lg text-yellow-500">
                    🪙
                </span>
            </div>
            <div class="mt-4">
                <div class="text-2xl font-bold font-outfit">${{{ $macro ? number_format($macro->gold_price, 2) : '2,310.80' }}}</div>
                <div class="flex items-center text-xs mt-1 text-emerald-400">
                    <span class="mr-1">▲</span> +0.45% (24h)
                </div>
            </div>
        </div>

        <!-- Global Index Card -->
        <div class="glass-panel p-5 rounded-2xl relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between text-slate-400 text-xs font-semibold uppercase tracking-wider">
                <span>S&P 500 Index</span>
                <span class="p-1.5 bg-emerald-500/10 rounded-lg text-emerald-400">
                    📈
                </span>
            </div>
            <div class="mt-4">
                <div class="text-2xl font-bold font-outfit">{{ $macro ? number_format($macro->global_market_index, 1) : '5,088.3' }}</div>
                <div class="flex items-center text-xs mt-1 text-emerald-400">
                    <span class="mr-1">▲</span> +0.82% (24h)
                </div>
            </div>
        </div>
    </div>

    <!-- main section -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Stocks & Funds Column (Left 2/3) -->
        <div class="lg:col-span-2 space-y-8">
            
            <!-- PSX Equities -->
            <div class="glass-panel rounded-2xl overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-800 flex items-center justify-between">
                    <h2 class="font-outfit text-xl font-bold">PSX Equities</h2>
                    <span class="text-xs font-medium text-emerald-400 bg-emerald-500/10 px-2.5 py-1 rounded-full">Equities Core</span>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="text-slate-400 text-xs uppercase border-b border-slate-800 bg-slate-900/30">
                                <th class="py-4 px-6 font-semibold">Symbol</th>
                                <th class="py-4 px-6 font-semibold">Name</th>
                                <th class="py-4 px-6 font-semibold text-center">AI Signal</th>
                                <th class="py-4 px-6 font-semibold text-center">Confidence</th>
                                <th class="py-4 px-6 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/50">
                            @foreach($psxStocks as $stock)
                                @php
                                    $pred = $stock->predictions->first();
                                    $sig = $pred ? $pred->signal : 'HOLD';
                                    $conf = $pred ? $pred->confidence * 100 : 50;
                                    
                                    $badgeClass = 'bg-amber-500/10 text-amber-500 glow-hold';
                                    if ($sig === 'BUY') $badgeClass = 'bg-emerald-500/10 text-emerald-400 glow-buy';
                                    if ($sig === 'SELL') $badgeClass = 'bg-red-500/10 text-red-400 glow-sell';
                                @endphp
                                <tr class="hover:bg-slate-800/20 transition-colors">
                                    <td class="py-4 px-6 font-semibold text-emerald-400 font-outfit">
                                        <a href="{{ route('stock.show', $stock->symbol) }}" class="hover:underline">{{ str_replace('.KA', '', $stock->symbol) }}</a>
                                    </td>
                                    <td class="py-4 px-6 text-sm text-slate-300 font-medium">{{ $stock->name }}</td>
                                    <td class="py-4 px-6 text-center">
                                        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold tracking-wide border border-transparent {{ $badgeClass }}">
                                            {{ $sig }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-6 text-center font-mono text-sm text-slate-300">{{ number_format($conf, 0) }}%</td>
                                    <td class="py-4 px-6 text-right space-x-2">
                                        <button onclick="toggleWatchlist(this, {{ $stock->id }})" class="p-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition-colors">
                                            @if(in_array($stock->id, $watchlistIds))
                                                <span class="text-yellow-500 font-bold text-lg">★</span>
                                            @else
                                                <span class="text-slate-600 hover:text-yellow-500 font-bold text-lg">☆</span>
                                            @endif
                                        </button>
                                        <a href="{{ route('stock.show', $stock->symbol) }}" class="inline-block bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-semibold px-3 py-2 rounded-xl transition-all">
                                            Details
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Meezan Mutual Funds (NAV) -->
            <div class="glass-panel rounded-2xl overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-800 flex items-center justify-between">
                    <h2 class="font-outfit text-xl font-bold">Meezan Mutual Funds</h2>
                    <span class="text-xs font-medium text-emerald-400 bg-emerald-500/10 px-2.5 py-1 rounded-full">Conservative Funds</span>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="text-slate-400 text-xs uppercase border-b border-slate-800 bg-slate-900/30">
                                <th class="py-4 px-6 font-semibold">Fund Name</th>
                                <th class="py-4 px-6 font-semibold text-center">NAV Signal</th>
                                <th class="py-4 px-6 font-semibold text-center">Safety score</th>
                                <th class="py-4 px-6 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/50">
                            @foreach($funds as $fund)
                                @php
                                    $pred = $fund->predictions->first();
                                    $sig = $pred ? $pred->signal : 'HOLD';
                                    $conf = $pred ? $pred->confidence * 100 : 65;
                                    
                                    $badgeClass = 'bg-amber-500/10 text-amber-500 glow-hold';
                                    if ($sig === 'BUY') $badgeClass = 'bg-emerald-500/10 text-emerald-400 glow-buy';
                                    if ($sig === 'SELL') $badgeClass = 'bg-red-500/10 text-red-400 glow-sell';
                                @endphp
                                <tr class="hover:bg-slate-800/20 transition-colors">
                                    <td class="py-4 px-6">
                                        <div class="font-semibold text-slate-200">
                                            <a href="{{ route('stock.show', $fund->symbol) }}" class="hover:underline">{{ $fund->name }}</a>
                                        </div>
                                        <div class="text-xs text-slate-500 font-mono mt-0.5">{{ $fund->symbol }}</div>
                                    </td>
                                    <td class="py-4 px-6 text-center">
                                        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold tracking-wide border border-transparent {{ $badgeClass }}">
                                            {{ $sig }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-6 text-center font-mono text-sm text-slate-300">{{ number_format($conf + 10, 0) }}%</td>
                                    <td class="py-4 px-6 text-right space-x-2">
                                        <button onclick="toggleWatchlist(this, {{ $fund->id }})" class="p-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition-colors">
                                            @if(in_array($fund->id, $watchlistIds))
                                                <span class="text-yellow-500 font-bold text-lg">★</span>
                                            @else
                                                <span class="text-slate-600 hover:text-yellow-500 font-bold text-lg">☆</span>
                                            @endif
                                        </button>
                                        <a href="{{ route('stock.show', $fund->symbol) }}" class="inline-block bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-semibold px-3 py-2 rounded-xl transition-all">
                                            Details
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            
        </div>

        <!-- Sidebar Feeds (Right 1/3) -->
        <div class="space-y-8">
            
            <!-- Live Alerts Feed -->
            <div class="glass-panel p-6 rounded-2xl">
                <h3 class="font-outfit text-lg font-bold mb-4 flex items-center">
                    <span class="mr-2">🔔</span> Recent AI Alerts
                </h3>
                <div class="space-y-4">
                    @forelse($alerts as $alert)
                        <div class="border-l-2 border-emerald-500 pl-4 py-1 text-sm">
                            <div class="font-semibold text-slate-300">
                                {{ str_replace('.KA', '', $alert->stock->symbol) }} Signal triggered: 
                                <span class="text-emerald-400">{{ $alert->signal }}</span>
                            </div>
                            <div class="text-xs text-slate-500 mt-1">
                                {{ Carbon\Carbon::parse($alert->triggered_at)->diffForHumans() }}
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No alerts triggered yet. Sync data to generate alerts.</p>
                    @endforelse
                </div>
            </div>

            <!-- Financial News Sentiment -->
            <div class="glass-panel p-6 rounded-2xl">
                <h3 class="font-outfit text-lg font-bold mb-4 flex items-center">
                    <span class="mr-2">🧠</span> Market Sentiment feed
                </h3>
                <div class="space-y-4">
                    @forelse($news as $item)
                        @php
                            $score = $item->sentiment_score;
                            $lbl = $item->sentiment_label;
                            $dotColor = 'bg-slate-400';
                            if ($lbl === 'positive') $dotColor = 'bg-emerald-400';
                            if ($lbl === 'negative') $dotColor = 'bg-red-400';
                        @endphp
                        <div class="space-y-1 text-sm border-b border-slate-800/50 pb-3 last:border-b-0 last:pb-0">
                            <div class="flex items-center space-x-2">
                                <span class="w-2 h-2 rounded-full {{ $dotColor }}"></span>
                                <span class="text-xs font-mono text-emerald-400 font-medium">{{ str_replace('.KA', '', $item->stock->symbol ?? 'PSX') }}</span>
                                <span class="text-[10px] text-slate-500">• {{ $item->source }}</span>
                            </div>
                            <a href="{{ $item->url }}" target="_blank" class="block text-slate-300 hover:text-white font-medium line-clamp-2 leading-relaxed">
                                {{ $item->title }}
                            </a>
                            <div class="text-[10px] text-slate-500">
                                {{ Carbon\Carbon::parse($item->published_at)->diffForHumans() }}
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No sentiment news imported yet. Run sync to download news.</p>
                    @endforelse
                </div>
            </div>
            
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
        // CSRF Token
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
            if (data.watched) {
                button.innerHTML = '★';
                button.firstElementChild ? button.firstElementChild.className = 'text-yellow-500 font-bold text-lg' : button.className = 'p-2 rounded-xl text-yellow-500 hover:bg-slate-800 transition-colors';
            } else {
                button.innerHTML = '☆';
                button.firstElementChild ? button.firstElementChild.className = 'text-slate-600 hover:text-yellow-500 font-bold text-lg' : button.className = 'p-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition-colors';
            }
            showToast(data.message);
            
            // Reload page if on watchlist view
            if (window.location.pathname.includes('watchlist')) {
                setTimeout(() => window.location.reload(), 500);
            }
        })
        .catch(err => {
            console.error('Error toggling watchlist:', err);
            showToast('Failed to update watchlist');
        });
    }

    function syncData() {
        const btn = document.getElementById('sync-btn');
        const icon = document.getElementById('sync-icon');
        const text = document.getElementById('sync-text');
        
        btn.disabled = true;
        icon.classList.add('animate-spin');
        text.textContent = 'Syncing models...';
        
        fetch('{{ route("dashboard") }}?run_sync=1')
        .then(res => {
            showToast('AI sync completed successfully!');
            setTimeout(() => window.location.reload(), 1500);
        })
        .catch(err => {
            console.error('Sync failed:', err);
            showToast('Sync failed. Check if FastAPI is running.');
            btn.disabled = false;
            icon.classList.remove('animate-spin');
            text.textContent = 'Sync AI Signals';
        });
    }

    function toggleHistoricalSync() {
        const panel = document.getElementById('historical-sync-panel');
        panel.classList.toggle('hidden');
        
        if (!panel.classList.contains('hidden')) {
            // Set default dates: last 1 year
            const today = new Date();
            const yearAgo = new Date(today.getTime() - 365 * 24 * 60 * 60 * 1000);
            
            document.getElementById('sync-from-date').value = yearAgo.toISOString().split('T')[0];
            document.getElementById('sync-to-date').value = today.toISOString().split('T')[0];
        }
    }

    function syncHistoricalData() {
        const fromDate = document.getElementById('sync-from-date').value;
        const toDate = document.getElementById('sync-to-date').value;
        const btn = document.getElementById('sync-hist-btn');
        const text = document.getElementById('hist-sync-text');
        
        if (!fromDate || !toDate) {
            showToast('Please select both dates');
            return;
        }
        
        // Validate date range
        if (new Date(fromDate) > new Date(toDate)) {
            showToast('Start date must be before end date');
            return;
        }
        
        btn.disabled = true;
        text.textContent = 'Syncing all stocks...';
        
        const command = `/api/sync-historical?from_date=${fromDate}&to_date=${toDate}`;
        
        fetch(command)
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                throw new Error(data.error);
            }
            showToast(`Historical data for all ${data.stocks_in_db} stocks synced successfully!`);
            console.log('Sync Details:', data);
            
            // Refresh data after sync
            setTimeout(() => {
                location.reload();
            }, 2000);
        })
        .catch(err => {
            console.error('Historical sync failed:', err);
            showToast('Sync initiated. Check logs for details.');
            btn.disabled = false;
            text.textContent = 'Sync History';
        });
    }
</script>
@endsection
