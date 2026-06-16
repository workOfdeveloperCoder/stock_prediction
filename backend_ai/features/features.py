import pandas as pd
import numpy as np

def calculate_rsi(prices, period=14):
    """Calculate Relative Strength Index (RSI)."""
    delta = prices.diff()
    gain = (delta.where(delta > 0, 0)).rolling(window=period).mean()
    loss = (-delta.where(delta < 0, 0)).rolling(window=period).mean()
    
    rs = gain / (loss + 1e-9)
    rsi = 100 - (100 / (1 + rs))
    return rsi.fillna(50)

def calculate_macd(prices, slow=26, fast=12, signal=9):
    """Calculate Moving Average Convergence Divergence (MACD)."""
    ema_fast = prices.ewm(span=fast, adjust=False).mean()
    ema_slow = prices.ewm(span=slow, adjust=False).mean()
    macd_line = ema_fast - ema_slow
    signal_line = macd_line.ewm(span=signal, adjust=False).mean()
    macd_hist = macd_line - signal_line
    return macd_line, signal_line, macd_hist

def generate_technical_features(df):
    """Generate technical indicator features for stock/fund data."""
    df = df.copy().sort_values('date')
    
    # Close price series
    close = df['close']
    
    # Moving Averages
    df['sma_10'] = close.rolling(window=10).mean()
    df['sma_30'] = close.rolling(window=30).mean()
    df['ema_10'] = close.ewm(span=10, adjust=False).mean()
    df['ema_30'] = close.ewm(span=30, adjust=False).mean()
    
    # RSI
    df['rsi_14'] = calculate_rsi(close, 14)
    
    # MACD
    macd, signal, hist = calculate_macd(close)
    df['macd_line'] = macd
    df['macd_signal'] = signal
    df['macd_hist'] = hist
    
    # Returns & Volume
    df['daily_return'] = close.pct_change().fillna(0)
    if 'volume' in df.columns:
        df['volume_change'] = df['volume'].pct_change().fillna(0)
    else:
        df['volume_change'] = 0.0
        
    # Volatility (Rolling Std of returns)
    df['volatility_10'] = df['daily_return'].rolling(window=10).std().fillna(0)
    
    # Clean initial NaN values from rolling metrics
    df = df.fillna(method='bfill').fillna(0)
    
    return df

def merge_macro_features(stock_df, macro_df):
    """Merge macro-economic indicators with stock data on date."""
    stock_df = stock_df.copy()
    
    if macro_df is None or macro_df.empty:
        # Create dummy/neutral macro features if none are provided
        stock_df['usd_pkr_change'] = 0.0
        stock_df['oil_change'] = 0.0
        stock_df['gold_change'] = 0.0
        stock_df['global_index_change'] = 0.0
        return stock_df

    macro_df = macro_df.copy().sort_values('date')
    
    # Compute returns/changes for macro indicators
    macro_df['usd_pkr_change'] = macro_df['usd_pkr'].pct_change().fillna(0)
    macro_df['oil_change'] = macro_df['oil_price'].pct_change().fillna(0)
    macro_df['gold_change'] = macro_df['gold_price'].pct_change().fillna(0)
    macro_df['global_index_change'] = macro_df['global_market_index'].pct_change().fillna(0)
    
    # Merge on date
    merged = pd.merge(stock_df, macro_df[['date', 'usd_pkr_change', 'oil_change', 'gold_change', 'global_index_change']], on='date', how='left')
    
    # Fill any missing macro dates (e.g. weekends) with last available value
    merged = merged.fillna(method='ffill').fillna(0)
    
    return merged
