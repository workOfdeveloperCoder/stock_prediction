@extends('layouts.app')

@section('title', $stock->name . ' (' . str_replace('.KA', '', $stock->symbol) . ') - AI Prediction')

@section('content')
<div class="space-y-8">
    
    <!-- Breadcrumb & Back -->
    <div>
        <a href="{{ route('dashboard') }}" class="text-emerald-400 hover:text-emerald-300 font-semibold text-sm flex items-center space-x-1">
            <span>← Back to Dashboard</span>
        </a>
    </div>

    <!-- Stock Header Card -->
    <div class="glass-panel p-6 sm:p-8 rounded-2xl flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
        <div class="flex items-center space-x-4">
            <div class="bg-gradient-to-br from-emerald-500/10 to-teal-500/10 p-3 rounded-2xl border border-emerald-500/20 text-emerald-400 font-extrabold text-2xl font-outfit">
                {{ str_replace('.KA', '', $stock->symbol) }}
            </div>
            <div>
                <h1 class="font-outfit text-2xl sm:text-3xl font-extrabold">{{ $stock->name }}</h1>
                <div class="flex items-center space-x-2 mt-1">
                    <span class="text-xs text-slate-400">Asset Type:</span>
                    <span class="text-xs font-semibold px-2 py-0.5 rounded bg-slate-800 text-slate-300 capitalize">{{ $stock->type === 'mutual_fund' ? 'Mutual Fund (NAV)' : 'Stock Equities' }}</span>
                </div>
                @if($currentPrice)
                    <div class="flex items-center space-x-2 mt-2">
                        <span class="text-xs text-slate-400">Current Price:</span>
                        <span class="font-mono font-bold text-emerald-400">{{ number_format($currentPrice, 2) }} PKR</span>
                        @if($priceChange)
                            <span class="text-xs font-semibold {{ $priceChange >= 0 ? 'text-emerald-400' : 'text-red-400' }}">
                                {{ $priceChange >= 0 ? '+' : '' }}{{ number_format($priceChange, 2) }}
                            </span>
                        @endif
                        @if($currentDate)
                            <span class="text-[10px] text-slate-500">as of {{ $currentDate }}</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>
        
        <div class="flex items-center space-x-4">
            @php
                $sig = $prediction ? $prediction->signal : 'HOLD';
                $conf = $prediction ? $prediction->confidence * 100 : 50;
                
                $badgeClass = 'bg-amber-500/10 text-amber-500 border-amber-500/20 glow-hold';
                if ($sig === 'BUY') $badgeClass = 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20 glow-buy';
                if ($sig === 'SELL') $badgeClass = 'bg-red-500/10 text-red-400 border-red-500/20 glow-sell';
            @endphp
            
            <div class="text-center md:text-right">
                <div class="text-xs text-slate-400 font-semibold uppercase tracking-wider">AI Signal</div>
                <div class="inline-block border px-4 py-1.5 rounded-full text-sm font-bold tracking-wide mt-1 {{ $badgeClass }}">
                    {{ $sig }}
                </div>
            </div>
            
            <div class="text-center md:text-right border-l border-slate-800/80 pl-4">
                <div class="text-xs text-slate-400 font-semibold uppercase tracking-wider">Confidence</div>
                <div class="text-2xl font-extrabold font-outfit mt-1 text-slate-200">{{ number_format($conf, 0) }}%</div>
            </div>
            
            <button onclick="toggleWatchlist(this, {{ $stock->id }})" class="bg-slate-800 hover:bg-slate-700 p-3 rounded-xl border border-slate-700/50 hover:border-slate-600 transition-all">
                @if($isWatched)
                    <span class="text-yellow-500 font-bold text-lg">★</span>
                @else
                    <span class="text-slate-500 hover:text-yellow-500 font-bold text-lg">☆</span>
                @endif
            </button>
        </div>
    </div>

    <!-- Consensus Explanation Card -->
    <div class="glass-panel p-6 rounded-2xl border border-emerald-500/10 bg-gradient-to-r from-emerald-500/5 to-teal-500/5">
        <h3 class="font-outfit text-lg font-bold flex items-center space-x-2 text-emerald-400">
            <span>🧠</span>
            <span>AI Consensus Analysis</span>
        </h3>
        <p class="text-slate-300 text-sm sm:text-base leading-relaxed mt-2 font-medium">
            {{ $prediction ? $prediction->explanation : 'AI model fusion analysis is processing. Retrain the backend to view descriptive analyst-like insights.' }}
        </p>
    </div>

    <!-- Main Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Charting (Left 2/3) -->
        <div class="lg:col-span-2 space-y-8">
            
            <!-- Price Chart Card -->
            <div class="glass-panel p-6 rounded-2xl">
                <h3 class="font-outfit text-lg font-bold mb-4 flex items-center">
                    <span>📈</span>
                    <span class="ml-2">30-Day Historical Trend</span>
                </h3>
                <div class="relative h-80">
                    <canvas id="priceChart"></canvas>
                </div>
            </div>

            <!-- News Sentiment Breakdown -->
            <div class="glass-panel p-6 rounded-2xl">
                <h3 class="font-outfit text-lg font-bold mb-4 flex items-center">
                    <span>📰</span>
                    <span class="ml-2">Scanned News & Sentiment Analysis</span>
                </h3>
                <div class="space-y-4">
                    @forelse($news as $item)
                        @php
                            $score = $item->sentiment_score;
                            $lbl = $item->sentiment_label;
                            $badge = 'bg-slate-500/10 text-slate-400';
                            if ($lbl === 'positive') $badge = 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/10';
                            if ($lbl === 'negative') $badge = 'bg-red-500/10 text-red-400 border border-red-500/10';
                        @endphp
                        <div class="p-4 rounded-xl bg-slate-900/20 border border-slate-800/40 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="space-y-1">
                                <a href="{{ $item->url }}" target="_blank" class="font-medium text-sm text-slate-200 hover:text-white transition-colors hover:underline">
                                    {{ $item->title }}
                                </a>
                                <div class="flex items-center space-x-2 text-[11px] text-slate-500">
                                    <span>Source: {{ $item->source }}</span>
                                    <span>•</span>
                                    <span>{{ Carbon\Carbon::parse($item->published_at)->diffForHumans() }}</span>
                                </div>
                            </div>
                            <div class="flex-shrink-0 text-left sm:text-right">
                                <span class="inline-block px-2.5 py-0.5 rounded text-[11px] font-bold uppercase tracking-wider {{ $badge }}">
                                    {{ $lbl }} ({{ number_format($score, 2) }})
                                </span>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No news articles scanned for this stock yet. Sync the model to crawl headlines.</p>
                    @endforelse
                </div>
            </div>
            
        </div>

        <!-- Models Breakdown (Right 1/3) -->
        <div class="space-y-8">
            
            <!-- Hybrid Model Weights -->
            <div class="glass-panel p-6 rounded-2xl">
                <h3 class="font-outfit text-lg font-bold mb-4 flex items-center">
                    <span>🔬</span>
                    <span class="ml-2">Model Stacking Scores</span>
                </h3>
                
                <div class="space-y-6">
                    <!-- XGBoost -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-medium text-slate-300">XGBoost (Technical Classifier)</span>
                            <span class="font-mono text-xs text-slate-400">{{ $prediction ? number_format($prediction->xgboost_score * 100, 0) . '%' : '50%' }}</span>
                        </div>
                        <div class="w-full bg-slate-800 h-2 rounded-full overflow-hidden">
                            <div class="bg-gradient-to-r from-emerald-500 to-teal-400 h-full rounded-full" style="width: {{ $prediction ? ($prediction->xgboost_score * 100) : 50 }}%"></div>
                        </div>
                    </div>
                    
                    <!-- LSTM -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-medium text-slate-300">LSTM (30d Sequences)</span>
                            <span class="font-mono text-xs text-slate-400">{{ $prediction ? number_format($prediction->lstm_score * 100, 0) . '%' : '50%' }}</span>
                        </div>
                        <div class="w-full bg-slate-800 h-2 rounded-full overflow-hidden">
                            <div class="bg-gradient-to-r from-emerald-500 to-teal-400 h-full rounded-full" style="width: {{ $prediction ? ($prediction->lstm_score * 100) : 50 }}%"></div>
                        </div>
                    </div>

                    <!-- Sentiment Score -->
                    <div class="space-y-2">
                        @php
                            $sentVal = $prediction ? $prediction->sentiment_score : 0.0;
                            // map -1 to 1 score onto 0 to 100%
                            $sentPct = (($sentVal + 1) / 2) * 100;
                        @endphp
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-medium text-slate-300">NLP Sentiment Analyzer</span>
                            <span class="font-mono text-xs text-slate-400">{{ number_format($sentVal, 2) }}</span>
                        </div>
                        <div class="w-full bg-slate-800 h-2 rounded-full overflow-hidden">
                            <div class="bg-gradient-to-r from-blue-500 to-cyan-400 h-full rounded-full" style="width: {{ $sentPct }}%"></div>
                        </div>
                    </div>

                    <!-- Macro Engine -->
                    <div class="space-y-2">
                        @php
                            $macroVal = $prediction ? $prediction->macro_score : 0.0;
                            $macroPct = (($macroVal + 1) / 2) * 100;
                        @endphp
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-medium text-slate-300">Macro Impact Engine</span>
                            <span class="font-mono text-xs text-slate-400">{{ number_format($macroVal, 2) }}</span>
                        </div>
                        <div class="w-full bg-slate-800 h-2 rounded-full overflow-hidden">
                            <div class="bg-gradient-to-r from-purple-500 to-pink-400 h-full rounded-full" style="width: {{ $macroPct }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Macro Correlation Sensitivity -->
            <div class="glass-panel p-6 rounded-2xl">
                <h3 class="font-outfit text-lg font-bold mb-4 flex items-center">
                    <span>🌍</span>
                    <span class="ml-2">Macro sensitivities</span>
                </h3>
                <div class="space-y-4 text-sm">
                    <div class="p-3 bg-slate-900/30 border border-slate-800/60 rounded-xl">
                        <div class="font-semibold text-slate-300">USD/PKR Devaluation</div>
                        <div class="text-xs text-slate-500 mt-1 leading-relaxed">
                            @if($stock->symbol === 'OGDC.KA')
                                High positive correlation. Higher USD/PKR increases raw revenue due to dollar-pegged gas sales.
                            @elseif($stock->symbol === 'HBL.KA' || $stock->symbol === 'UBL.KA')
                                Negative correlation. Devaluation increases inflation, driving up banking operation costs and deposit pressure.
                            @else
                                Moderately negative. Devaluation causes overall equity valuation compression across local markets.
                            @endif
                        </div>
                    </div>

                    <div class="p-3 bg-slate-900/30 border border-slate-800/60 rounded-xl">
                        <div class="font-semibold text-slate-300">Oil Commodity correlation</div>
                        <div class="text-xs text-slate-500 mt-1 leading-relaxed">
                            @if($stock->symbol === 'OGDC.KA')
                                Directly positive. Earnings are linear to international crude oil benchmarks.
                            @else
                                Negative. Rising oil commodity price fuels domestic inflation and spikes import bills.
                            @endif
                        </div>
                    </div>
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
<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            if (data.watched) {
                button.innerHTML = '<span class="text-yellow-500 font-bold text-lg">★</span>';
            } else {
                button.innerHTML = '<span class="text-slate-500 hover:text-yellow-500 font-bold text-lg">☆</span>';
            }
            showToast(data.message);
        })
        .catch(err => {
            console.error('Error:', err);
            showToast('Failed to update watchlist');
        });
    }

    // Chart.js Configuration
    const ctx = document.getElementById('priceChart').getContext('2d');
    
    // Parse historical data
    const rawHistory = @json($history);

    const DAY = 24 * 60 * 60 * 1000; // milliseconds in a day

    // today
    const endDate = new Date(); // June 11 (current)
    const startDate = new Date(endDate.getTime() - (31 * DAY));

    const format = (d) => d.toISOString().split('T')[0];

    const startStr = format(startDate);
    const endStr = format(endDate);
    const filtered = rawHistory.filter(item => {
        const itemDate = item.date; // already YYYY-MM-DD
        console.log('Checking date:', itemDate, 'against range:', startStr, '-', endStr);
        return itemDate >= startStr && itemDate <= endStr;
    });
    
    const labels = filtered.map(h => h.date);
    const closeData = filtered.map(h => parseFloat(h.close));
    
    // Grid color based on current dark/light mode
    const isDark = document.documentElement.classList.contains('dark');
    const gridColor = isDark ? 'rgba(255, 255, 255, 0.05)' : 'rgba(0, 0, 0, 0.05)';
    const textColor = isDark ? '#94a3b8' : '#475569';
    
    const priceChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Close Price (PKR)',
                data: closeData,
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.08)',
                borderWidth: 2.5,
                fill: true,
                tension: 0.3,
                pointRadius: 3,
                pointBackgroundColor: '#10b981',
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                x: {
                    grid: {
                        color: gridColor
                    },
                    ticks: {
                        color: textColor,
                        maxTicksLimit: 8,
                        font: {
                            family: 'Inter',
                            size: 10
                        }
                    }
                },
                y: {
                    grid: {
                        color: gridColor
                    },
                    ticks: {
                        color: textColor,
                        font: {
                            family: 'Inter',
                            size: 10
                        }
                    }
                }
            }
        }
    });
</script>
@endsection
