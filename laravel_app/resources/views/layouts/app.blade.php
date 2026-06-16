<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Pakistan Stock AI Prediction Platform')</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        outfit: ['Outfit', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    },
                    colors: {
                        glass: {
                            light: 'rgba(255, 255, 255, 0.45)',
                            dark: 'rgba(15, 23, 42, 0.65)'
                        }
                    }
                }
            }
        }
    </script>
    
    <style>
        body {
            background-image: radial-gradient(circle at 10% 20%, rgb(15, 23, 42) 0%, rgb(9, 13, 26) 90%);
            min-height: 100vh;
        }
        
        .glass-panel {
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        
        .light .glass-panel {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(0, 0, 0, 0.06);
        }
        
        .glow-buy {
            box-shadow: 0 0 15px rgba(34, 197, 94, 0.2);
        }
        
        .glow-sell {
            box-shadow: 0 0 15px rgba(239, 68, 68, 0.2);
        }
        
        .glow-hold {
            box-shadow: 0 0 15px rgba(245, 158, 11, 0.2);
        }
    </style>
</head>
<body class="text-slate-100 font-sans transition-colors duration-300">
    
    <!-- Main Shell -->
    <div class="min-h-screen flex flex-col">
        
        <!-- Navigation Header -->
        <header class="glass-panel sticky top-0 z-50 w-full border-b backdrop-blur-md">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                <!-- Logo -->
                <div class="flex items-center space-x-3">
                    <div class="bg-gradient-to-tr from-emerald-500 to-teal-400 p-2 rounded-xl text-slate-900 shadow-md">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                        </svg>
                    </div>
                    <span class="font-outfit text-xl font-bold tracking-tight bg-gradient-to-r from-emerald-400 to-teal-200 bg-clip-text text-transparent">
                        PAK STOCK AI
                    </span>
                </div>
                
                <!-- Nav Links -->
                <nav class="hidden md:flex items-center space-x-6 text-sm font-medium">
                    <a href="{{ route('dashboard') }}" class="hover:text-emerald-400 transition-colors flex items-center space-x-1.5 {{ request()->routeIs('dashboard') ? 'text-emerald-400 font-semibold' : 'text-slate-300' }}">
                        <span>Dashboard</span>
                    </a>
                    <a href="{{ route('watchlist.index') }}" class="hover:text-emerald-400 transition-colors flex items-center space-x-1.5 {{ request()->routeIs('watchlist.index') ? 'text-emerald-400 font-semibold' : 'text-slate-300' }}">
                        <span>Watchlist</span>
                    </a>
                </nav>
                
                <!-- Dark Mode & Actions -->
                <div class="flex items-center space-x-4">
                    <button id="theme-toggle" class="p-2 rounded-lg text-slate-400 hover:bg-slate-800 transition-colors">
                        <!-- Sun Icon -->
                        <svg id="theme-toggle-sun" class="w-5 h-5 hidden" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 100 2h1z" fill-rule="evenodd" clip-rule="evenodd"></path></svg>
                        <!-- Moon Icon -->
                        <svg id="theme-toggle-moon" class="w-5 h-5 hidden" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"></path></svg>
                    </button>
                    
                    <div class="flex items-center space-x-2 border-l border-slate-800 pl-4">
                        <div class="w-8 h-8 rounded-full bg-emerald-500/20 border border-emerald-500/30 flex items-center justify-center font-bold text-sm text-emerald-400">
                            PT
                        </div>
                        <span class="text-sm font-medium text-slate-300 hidden md:inline">PSX Trader</span>
                    </div>
                </div>
            </div>
        </header>
        
        <!-- Main Content -->
        <main class="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
            @yield('content')
        </main>
        
        <!-- Footer -->
        <footer class="glass-panel border-t mt-12 py-6">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row items-center justify-between text-sm text-slate-400">
                <p>&copy; 2026 Pakistan Stock AI Prediction Platform. All rights reserved.</p>
                <div class="flex space-x-4 mt-2 md:mt-0">
                    <span class="flex items-center text-xs text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 mr-1.5 animate-ping"></span>
                        AI Engine: Active
                    </span>
                </div>
            </div>
        </footer>
        
    </div>
    
    <!-- Theme Toggle Script -->
    <script>
        const themeToggleBtn = document.getElementById('theme-toggle');
        const themeToggleSun = document.getElementById('theme-toggle-sun');
        const themeToggleMoon = document.getElementById('theme-toggle-moon');
        
        // On page load, check theme preference
        if (localStorage.getItem('color-theme') === 'dark' || (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
            themeToggleSun.classList.remove('hidden');
            document.body.style.backgroundImage = 'radial-gradient(circle at 10% 20%, rgb(15, 23, 42) 0%, rgb(9, 13, 26) 90%)';
            document.body.style.color = '#f1f5f9';
        } else {
            document.documentElement.classList.remove('dark');
            document.documentElement.classList.add('light');
            themeToggleMoon.classList.remove('hidden');
            document.body.style.backgroundImage = 'radial-gradient(circle at 10% 20%, rgb(248, 250, 252) 0%, rgb(241, 245, 249) 90%)';
            document.body.style.color = '#0f172a';
        }
        
        themeToggleBtn.addEventListener('click', function() {
            // toggle icons inside button
            themeToggleSun.classList.toggle('hidden');
            themeToggleMoon.classList.toggle('hidden');
            
            // if set via local storage previously
            if (localStorage.getItem('color-theme')) {
                if (localStorage.getItem('color-theme') === 'light') {
                    document.documentElement.classList.add('dark');
                    document.documentElement.classList.remove('light');
                    localStorage.setItem('color-theme', 'dark');
                    document.body.style.backgroundImage = 'radial-gradient(circle at 10% 20%, rgb(15, 23, 42) 0%, rgb(9, 13, 26) 90%)';
                    document.body.style.color = '#f1f5f9';
                } else {
                    document.documentElement.classList.remove('dark');
                    document.documentElement.classList.add('light');
                    localStorage.setItem('color-theme', 'light');
                    document.body.style.backgroundImage = 'radial-gradient(circle at 10% 20%, rgb(248, 250, 252) 0%, rgb(241, 245, 249) 90%)';
                    document.body.style.color = '#0f172a';
                }
            } else {
                if (document.documentElement.classList.contains('dark')) {
                    document.documentElement.classList.remove('dark');
                    document.documentElement.classList.add('light');
                    localStorage.setItem('color-theme', 'light');
                    document.body.style.backgroundImage = 'radial-gradient(circle at 10% 20%, rgb(248, 250, 252) 0%, rgb(241, 245, 249) 90%)';
                    document.body.style.color = '#0f172a';
                } else {
                    document.documentElement.classList.add('dark');
                    document.documentElement.classList.remove('light');
                    localStorage.setItem('color-theme', 'dark');
                    document.body.style.backgroundImage = 'radial-gradient(circle at 10% 20%, rgb(15, 23, 42) 0%, rgb(9, 13, 26) 90%)';
                    document.body.style.color = '#f1f5f9';
                }
            }
        });
    </script>
    
    @yield('scripts')
</body>
</html>
