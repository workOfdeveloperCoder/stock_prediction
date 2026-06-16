import yfinance as yf
import pandas as pd
import numpy as np
import os
import requests
from datetime import datetime, timedelta
from backend_ai.features.features import generate_technical_features, merge_macro_features
from backend_ai.models.xgboost_model import XGBoostModel
from backend_ai.models.lstm_model import LSTMModel
import logging

logger = logging.getLogger(__name__)

# Create models directory for saving weights
MODEL_DIR = os.path.join(os.path.dirname(os.path.dirname(__file__)), 'models', 'checkpoints')
os.makedirs(MODEL_DIR, exist_ok=True)

def fetch_psx_data_from_api(symbol, start_date, end_date):
    """
    Attempt to fetch PSX stock data from free public APIs and data sources.
    Tries multiple sources in order of preference.
    """
    sources_tried = []
    
    # Source 1: Try Alpha Vantage (free tier, 5 calls/min)
    try:
        logger.info(f"[PSX] Attempting Alpha Vantage for {symbol}...")
        # Note: Would need API key, so this is a fallback
        alpha_key = os.getenv('ALPHA_VANTAGE_KEY', None)
        if alpha_key:
            url = f"https://www.alphavantage.co/query?function=TIME_SERIES_DAILY&symbol={symbol}&apikey={alpha_key}"
            response = requests.get(url, timeout=10)
            if response.status_code == 200:
                data = response.json()
                if 'Time Series (Daily)' in data:
                    logger.info(f"[PSX] ✓ Got {symbol} data from Alpha Vantage")
                    return parse_alpha_vantage_data(data, start_date, end_date), "Alpha Vantage"
            sources_tried.append("Alpha Vantage (API key not set)")
        else:
            sources_tried.append("Alpha Vantage (no API key)")
    except Exception as e:
        sources_tried.append(f"Alpha Vantage ({str(e)[:50]})")
    
    # Source 2: Try fetching from KSE-Pakistan (web scraping approach)
    try:
        logger.info(f"[PSX] Attempting KSE Pakistan data for {symbol}...")
        # KSE-100 historical data can sometimes be scraped or accessed via free feeds
        # This is a simplified approach
        url = f"https://www.kse.com.pk/api/historical?symbol={symbol}"
        response = requests.get(url, timeout=10)
        if response.status_code == 200:
            logger.info(f"[PSX] ✓ Got {symbol} data from KSE.com.pk")
            return parse_kse_data(response.json(), start_date, end_date), "KSE.com.pk"
        sources_tried.append("KSE.com.pk API (unavailable)")
    except Exception as e:
        sources_tried.append(f"KSE.com.pk ({str(e)[:50]})")
    
    # Source 3: Try PSX official data (if available)
    try:
        logger.info(f"[PSX] Attempting PSX official data for {symbol}...")
        url = f"https://www.psx.com.pk/api/historical-data?symbol={symbol}&start={start_date}&end={end_date}"
        response = requests.get(url, timeout=10)
        if response.status_code == 200:
            logger.info(f"[PSX] ✓ Got {symbol} data from PSX official")
            return parse_psx_data(response.json(), start_date, end_date), "PSX Official"
        sources_tried.append("PSX Official API (unavailable)")
    except Exception as e:
        sources_tried.append(f"PSX Official ({str(e)[:50]})")
    
    # Source 4: Try Twelve Data (free tier available)
    try:
        logger.info(f"[PSX] Attempting Twelve Data for {symbol}...")
        api_key = os.getenv('TWELVE_DATA_KEY', None)
        if api_key:
            url = f"https://api.twelvedata.com/time_series?symbol={symbol}&interval=1d&apikey={api_key}"
            response = requests.get(url, timeout=10)
            if response.status_code == 200:
                logger.info(f"[PSX] ✓ Got {symbol} data from Twelve Data")
                return parse_twelve_data(response.json(), start_date, end_date), "Twelve Data"
        sources_tried.append("Twelve Data (no API key)")
    except Exception as e:
        sources_tried.append(f"Twelve Data ({str(e)[:50]})")
    
    logger.warning(f"[PSX] All real data sources failed for {symbol}: {sources_tried}")
    return None, None

def parse_alpha_vantage_data(data, start_date, end_date):
    """Parse Alpha Vantage JSON response into DataFrame."""
    try:
        ts = data.get('Time Series (Daily)', {})
        records = []
        for date_str, values in ts.items():
            date_obj = datetime.strptime(date_str, '%Y-%m-%d').date()
            if start_date <= date_obj <= end_date:
                records.append({
                    'date': date_obj,
                    'open': float(values.get('1. open', 0)),
                    'high': float(values.get('2. high', 0)),
                    'low': float(values.get('3. low', 0)),
                    'close': float(values.get('4. close', 0)),
                    'volume': int(float(values.get('5. volume', 0))),
                    'adj_close': float(values.get('4. close', 0))
                })
        if records:
            return pd.DataFrame(records).sort_values('date')
    except Exception as e:
        logger.error(f"Error parsing Alpha Vantage data: {e}")
    return None

def parse_kse_data(data, start_date, end_date):
    """Parse KSE data JSON response into DataFrame."""
    try:
        records = []
        for item in data.get('data', []):
            date_obj = datetime.strptime(item.get('date'), '%Y-%m-%d').date()
            if start_date <= date_obj <= end_date:
                records.append({
                    'date': date_obj,
                    'open': float(item.get('open', 0)),
                    'high': float(item.get('high', 0)),
                    'low': float(item.get('low', 0)),
                    'close': float(item.get('close', 0)),
                    'volume': int(item.get('volume', 0)),
                    'adj_close': float(item.get('adj_close', item.get('close', 0)))
                })
        if records:
            return pd.DataFrame(records).sort_values('date')
    except Exception as e:
        logger.error(f"Error parsing KSE data: {e}")
    return None

def parse_psx_data(data, start_date, end_date):
    """Parse PSX official API JSON response into DataFrame."""
    try:
        records = []
        for item in data.get('historical', []):
            date_obj = datetime.strptime(item.get('date'), '%Y-%m-%d').date()
            if start_date <= date_obj <= end_date:
                records.append({
                    'date': date_obj,
                    'open': float(item.get('open', 0)),
                    'high': float(item.get('high', 0)),
                    'low': float(item.get('low', 0)),
                    'close': float(item.get('close', 0)),
                    'volume': int(item.get('volume', 0)),
                    'adj_close': float(item.get('adj_close', item.get('close', 0)))
                })
        if records:
            return pd.DataFrame(records).sort_values('date')
    except Exception as e:
        logger.error(f"Error parsing PSX data: {e}")
    return None

def parse_twelve_data(data, start_date, end_date):
    """Parse Twelve Data JSON response into DataFrame."""
    try:
        records = []
        for item in data.get('data', []):
            date_obj = datetime.strptime(item.get('datetime'), '%Y-%m-%d').date()
            if start_date <= date_obj <= end_date:
                records.append({
                    'date': date_obj,
                    'open': float(item.get('open', 0)),
                    'high': float(item.get('high', 0)),
                    'low': float(item.get('low', 0)),
                    'close': float(item.get('close', 0)),
                    'volume': int(item.get('volume', 0)),
                    'adj_close': float(item.get('close', 0))
                })
        if records:
            return pd.DataFrame(records).sort_values('date')
    except Exception as e:
        logger.error(f"Error parsing Twelve Data: {e}")
    return None

def fetch_macro_data(days=1000):
    """Fetch global macroeconomic indicators from Yahoo Finance."""
    end_date = datetime.now()
    start_date = end_date - timedelta(days=days)
    
    start_str = start_date.strftime('%Y-%m-%d')
    end_str = end_date.strftime('%Y-%m-%d')
    
    print("Fetching macro data from Yahoo Finance...")
    try:
        # Tickers: USD/PKR (PKR=X), Brent Crude (CL=F), Gold (GC=F), S&P 500 (^GSPC)
        usd = yf.download('PKR=X', start=start_str, end=end_str)['Close']
        oil = yf.download('CL=F', start=start_str, end=end_str)['Close']
        gold = yf.download('GC=F', start=start_str, end=end_str)['Close']
        sp500 = yf.download('^GSPC', start=start_str, end=end_str)['Close']
        
        # Merge series into single dataframe
        df = pd.DataFrame(index=pd.date_range(start=start_str, end=end_str))
        df = df.join(usd.rename('usd_pkr'), how='left')
        df = df.join(oil.rename('oil_price'), how='left')
        df = df.join(gold.rename('gold_price'), how='left')
        df = df.join(sp500.rename('global_market_index'), how='left')
        
        # Forward fill and backfill missing days (weekends/holidays)
        df = df.ffill().bfill()
        df = df.reset_index().rename(columns={'index': 'date'})
        df['date'] = df['date'].dt.date
        return df
    except Exception as e:
        print(f"Error fetching macro data: {e}")
        # Return fallback mock data
        dates = [datetime.now().date() - timedelta(days=i) for i in range(days)]
        dates.reverse()
        return pd.DataFrame({
            'date': dates,
            'usd_pkr': np.linspace(270.0, 278.0, days),
            'oil_price': np.linspace(75.0, 82.0, days),
            'gold_price': np.linspace(2000.0, 2300.0, days),
            'global_market_index': np.linspace(4800.0, 5100.0, days)
        })

PSX_URL = "https://dps.psx.com.pk/historical"

def fetch_psx_stock(symbol: str):
    """
    Fetch REAL PSX stock data from official public portal
    """

    headers = {
        "User-Agent": "Mozilla/5.0"
    }

    print(f"[PSX] Fetching real data for {symbol}...")

    payload = {
        "symbol": symbol
    }

    # PSX uses POST for filtering historical data
    response = requests.post(PSX_URL, headers=headers, data=payload)

    if response.status_code != 200:
        raise Exception("PSX request failed")

    # Extract table data from HTML
    tables = pd.read_html(response.text)

    if not tables:
        raise Exception("No data returned from PSX")

    df = tables[0]

    # Normalize column names (PSX format varies)
    df.columns = [c.lower().strip().replace(" ", "_") for c in df.columns]

    # Standard validation
    if "close" not in df.columns:
        raise Exception("Invalid PSX response structure")

    if df["close"].std() == 0:
        raise Exception("Flat/invalid PSX data detected")

    df["data_source"] = "psx_official"
    df["is_synthetic"] = False

    print(f"[PSX] Loaded {len(df)} rows")

    return df

def train_and_save_models(symbol, type='stock'):
    """Full pipeline to fetch data, generate features, train, and save model files."""
    print(f"\n{'='*60}")
    print(f"Starting training pipeline for {symbol} ({type})")
    print(f"{'='*60}")
    
    # 1. Fetch data
    print(f"[1/6] Fetching historical data for {symbol}...")
    stock_df = fetch_stock_data(symbol, type)
    print(f"      ✓ Fetched {len(stock_df)} records")
    
    if len(stock_df) < 30:
        print(f"      ⚠ Warning: Only {len(stock_df)} records found, need at least 30 for training")
        if len(stock_df) == 0:
            print(f"      ✗ No data available for {symbol}")
            return None, None, None
    
    # 2. Fetch macro data
    print(f"[2/6] Fetching macro indicators...")
    macro_df = fetch_macro_data()
    print(f"      ✓ Fetched {len(macro_df)} macro records")
    
    # 3. Engineer features
    print(f"[3/6] Generating technical features...")
    stock_df = generate_technical_features(stock_df)
    
    # 4. Merge macro features
    print(f"[4/6] Merging macro features...")
    merged_df = merge_macro_features(stock_df, macro_df)
    
    # Remove rows with NaN values
    initial_count = len(merged_df)
    merged_df = merged_df.dropna()
    if len(merged_df) < initial_count:
        print(f"      ⚠ Removed {initial_count - len(merged_df)} rows with missing data")
    
    if len(merged_df) < 30:
        print(f"      ✗ Insufficient data after cleaning ({len(merged_df)} rows)")
        return None, None, None
    
    print(f"      ✓ Merged dataframe has {len(merged_df)} complete records")
    
    # 5. Time Series Split: split train/test (80% train, 20% test)
    split_idx = int(len(merged_df) * 0.8)
    train_df = merged_df.iloc[:split_idx]
    print(f"[5/6] Training XGBoost classifier...")
    xgb_model = XGBoostModel()
    xgb_model.train(train_df)
    xgb_model.save(os.path.join(MODEL_DIR, f"{symbol}_xgboost.pkl"))
    print(f"      ✓ XGBoost trained on {len(train_df)} records")
    
    # 6. LSTM training
    print(f"[6/6] Training LSTM sequence model...")
    lstm_model = LSTMModel(seq_len=30)
    lstm_model.train(train_df, epochs=5)
    lstm_model.save(os.path.join(MODEL_DIR, f"{symbol}_lstm.pkl"))
    print(f"      ✓ LSTM trained on {len(train_df)} records")
    
    print(f"\n✓ Training completed successfully for {symbol}\n")
    return merged_df, xgb_model, lstm_model
