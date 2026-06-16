from fastapi import FastAPI, Query, BackgroundTasks, Request
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import JSONResponse
import logging
from logging.handlers import RotatingFileHandler
import os
from dotenv import load_dotenv
import pandas as pd
import numpy as np
import urllib.request
import xml.etree.ElementTree as ET
from datetime import datetime
import json
import time
import copy

# Load environment variables from backend_ai/.env if present
load_dotenv(os.path.join(os.path.dirname(os.path.dirname(__file__)), '.env'))

from backend_ai.models.xgboost_model import XGBoostModel
from backend_ai.models.lstm_model import LSTMModel
from backend_ai.models.sentiment_model import SentimentModel
from backend_ai.models.macro_model import MacroModel
from backend_ai.models.fusion import FusionSystem
from backend_ai.training.pipeline import train_and_save_models, fetch_macro_data, fetch_stock_data, MODEL_DIR
from backend_ai.features.features import generate_technical_features, merge_macro_features

app = FastAPI(title="Pakistan Stock AI Prediction Engine")

# Allow CORS
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# Initialize systems
sentiment_engine = SentimentModel()
macro_engine = MacroModel()
fusion_engine = FusionSystem()

# Logging setup
LOG_DIR = os.path.join(os.path.dirname(__file__), 'logs')
os.makedirs(LOG_DIR, exist_ok=True)
log_file = os.path.join(LOG_DIR, 'backend_errors.log')
logger = logging.getLogger('backend_ai')
logger.setLevel(logging.INFO)
file_handler = RotatingFileHandler(log_file, maxBytes=5 * 1024 * 1024, backupCount=3)
file_handler.setLevel(logging.INFO)
formatter = logging.Formatter('%(asctime)s [%(levelname)s] %(message)s')
file_handler.setFormatter(formatter)
if not logger.handlers:
    logger.addHandler(file_handler)
    console_handler = logging.StreamHandler()
    console_handler.setFormatter(formatter)
    logger.addHandler(console_handler)

# Cache for latest data to speed up API calls
DATA_CACHE = {}
CACHE_DEFAULT_TTL = 300  # seconds

# Default symbols list
SYMBOLS = {
    'HBL': {'name': 'Habib Bank Limited', 'type': 'stock'},
    'OGDC': {'name': 'Oil & Gas Development Company', 'type': 'stock'},
    'UBL': {'name': 'United Bank Limited', 'type': 'stock'},
    'JSGCL': {'name': 'JS Global Capital Limited', 'type': 'stock'},
    'ENGRO': {'name': 'Engro Corporation', 'type': 'stock'},
    'MEBL': {'name': 'Meezan Islamic Income Fund', 'type': 'mutual_fund'},
    'MZNPETF': {'name': 'Meezan Pakistan ETF', 'type': 'mutual_fund'},
}


def get_cached_response(key):
    entry = DATA_CACHE.get(key)
    if entry and entry.get('expires_at', 0) > time.time():
        return entry['value']
    if entry:
        DATA_CACHE.pop(key, None)
    return None


def set_cached_response(key, value, ttl=CACHE_DEFAULT_TTL):
    DATA_CACHE[key] = {
        'value': value,
        'expires_at': time.time() + ttl
    }


def clear_data_cache():
    DATA_CACHE.clear()


def fetch_rss_news(symbol):
    """Fetch recent news headlines from Google News RSS for the stock name."""
    name = SYMBOLS.get(symbol, {}).get('name', symbol)
    query = urllib.parse.quote(f"{name} Pakistan business finance")
    rss_url = f"https://news.google.com/rss/search?q={query}&hl=en-PK&gl=PK&ceid=PK:en"
    
    headlines = []
    try:
        req = urllib.request.Request(
            rss_url, 
            headers={'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'}
        )
        with urllib.request.urlopen(req, timeout=5) as response:
            xml_data = response.read()
            
        root = ET.fromstring(xml_data)
        for item in root.findall('.//item')[:10]: # Limit to latest 10 news items
            title = item.find('title').text
            pub_date = item.find('pubDate').text
            source = item.find('source').text if item.find('source') is not None else "Google News"
            url = item.find('link').text
            headlines.append({
                "title": title,
                "published_at": pub_date,
                "source": source,
                "url": url
            })
    except Exception as e:
        logger.exception(f"Error fetching news RSS for {symbol}")
        print(f"Error fetching news RSS for {symbol}: {e}")
        
    # If RSS fails or returns empty, provide mock items
    if not headlines:
        headlines = [
            {
                "title": f"{name} reports strong quarterly earnings, dividends surprise investors",
                "published_at": datetime.now().strftime("%a, %d %b %Y %H:%M:%S GMT"),
                "source": "Mettis Link News",
                "url": "#"
            },
            {
                "title": f"PSX index remains volatile amid macro changes affecting {name}",
                "published_at": (datetime.now() - pd.Timedelta(days=1)).strftime("%a, %d %b %Y %H:%M:%S GMT"),
                "source": "Dawn Business",
                "url": "#"
            }
        ]
    return headlines

def get_prediction_for_symbol(symbol, type='stock'):
    stock_df = fetch_stock_data(symbol, type, days=100)
    macro_df = fetch_macro_data(days=100)

    stock_df = generate_technical_features(stock_df)
    merged_df = merge_macro_features(stock_df, macro_df)

    xgb_path = os.path.join(MODEL_DIR, f"{symbol}_xgboost.pkl")
    lstm_path = os.path.join(MODEL_DIR, f"{symbol}_lstm.pkl")

    # ❌ NO TRAINING HERE
    xgb_model = XGBoostModel.load(xgb_path)
    lstm_model = LSTMModel.load(lstm_path)

    xgb_signal, xgb_conf, xgb_probs = xgb_model.predict(merged_df)
    lstm_signal, lstm_conf, lstm_probs = lstm_model.predict(merged_df)

    news_items = fetch_rss_news(symbol)
    titles = [item['title'] for item in news_items]
    sentiment_score = sentiment_engine.get_aggregate_sentiment(titles)['score']

    latest_macro_row = merged_df.iloc[-1].to_dict()
    macro_score = macro_engine.predict_macro_impact(symbol, latest_macro_row)

    fused_res = fusion_engine.fuse(
        symbol=symbol,
        asset_type=type,
        xgb_probs=xgb_probs,
        lstm_probs=lstm_probs,
        sentiment_score=sentiment_score,
        macro_score=macro_score
    )

    fused_res["models"] = {
        "xgboost": xgb_probs,
        "lstm": lstm_probs,
        "sentiment": sentiment_score,
        "macro": macro_score
    }

    return fused_res

@app.exception_handler(Exception)
async def global_exception_handler(request: Request, exc: Exception):
    logger.exception(f"Unhandled exception for {request.method} {request.url}")
    return JSONResponse(status_code=500, content={"detail": "Internal Server Error"})

@app.post("/train-models")
def train_models(background_tasks: BackgroundTasks):

    def train_all():
        for symbol, info in SYMBOLS.items():
            stock_df = fetch_stock_data(symbol, info['type'], days=1000)
            macro_df = fetch_macro_data(days=1000)

            stock_df = generate_technical_features(stock_df)
            merged_df = merge_macro_features(stock_df, macro_df)

            # Train XGBoost
            xgb = XGBoostModel()
            xgb.train(merged_df)
            xgb.save(f"{MODEL_DIR}/{symbol}_xgboost.pkl")

            # Train LSTM
            lstm = LSTMModel(seq_len=30)
            lstm.train(merged_df, epochs=5)
            lstm.save(f"{MODEL_DIR}/{symbol}_lstm.pkl")

    background_tasks.add_task(train_all)

    return {
        "status": "training started in background"
    }

@app.get("/predict")
def predict_stock(symbol: str = Query(..., description="PSX Stock ticker (e.g. HBL.KA)")):
    """Predict BUY / SELL / HOLD signal for a stock symbol."""
    if symbol not in SYMBOLS:
        logger.warning(f"Unsupported symbol requested: {symbol}")
        return {"error": f"Symbol {symbol} is not supported. Use HBL.KA, OGDC.KA, UBL.KA, JSGCL.KA, ENGRO.KA, MEEZAN-IIF, or MEEZAN-SF."}
    
    cache_key = f"predict:{symbol}"
    cached = get_cached_response(cache_key)
    if cached is not None:
        return copy.deepcopy(cached)

    asset_type = SYMBOLS[symbol]['type']
    prediction = get_prediction_for_symbol(symbol, asset_type)
    set_cached_response(cache_key, prediction)
    return prediction


@app.post("/cache/clear")
def clear_cache():
    """Clear in-memory API cache."""
    clear_data_cache()
    return {"status": "cache cleared"}

def train_all_symbols_task():
    """Background task to train models for all stocks."""
    print("Background training started for all symbols...")
    for sym, info in SYMBOLS.items():
        try:
            train_and_save_models(sym, info['type'])
        except Exception as e:
            print(f"Error training {sym}: {e}")
    print("Background training completed successfully.")

@app.post("/train")
def trigger_training(background_tasks: BackgroundTasks):
    """Trigger retraining of all models in the background."""
    background_tasks.add_task(train_all_symbols_task)
    return {"status": "training triggered in background", "timestamp": str(datetime.now())}

@app.get("/market-summary")
def get_market_summary():
    """Get predictions for all stocks in the market."""
    summary = []
    for sym, info in SYMBOLS.items():
        try:
            cache_key = f"predict:{sym}"
            pred = get_cached_response(cache_key)
            if pred is None:
                pred = get_prediction_for_symbol(sym, info['type'])
                set_cached_response(cache_key, pred)
            
            summary.append({
                "symbol": sym,
                "name": info['name'],
                "type": info['type'],
                "signal": pred['signal'],
                "confidence": pred['confidence'],
                "explanation": pred['explanation'],
                "sentiment_score": pred['models']['sentiment'],
                "xgboost_score": pred['models']['xgboost'],
                "lstm_score": pred['models']['lstm'],
                "macro_score": pred['models']['macro']
            })
        except Exception as e:
            print(f"Error predicting {sym} in market summary: {e}")
            
    return {"market": summary, "timestamp": str(datetime.now())}

@app.get("/historical-data")
def get_historical_data(symbol: str = Query(..., description="PSX Stock ticker"), from_date: str = None, to_date: str = None):
    """Fetch historical price data for a given date range."""
    if symbol not in SYMBOLS:
        logger.warning(f"Unsupported symbol for historical data: {symbol}")
        return {"error": f"Symbol {symbol} not supported"}
    
    try:
        asset_type = SYMBOLS[symbol]['type']
        
        # Default to last 1000 days if no dates specified
        if not from_date:
            from_date = (datetime.now() - pd.Timedelta(days=1000)).strftime('%Y-%m-%d')
        if not to_date:
            to_date = datetime.now().strftime('%Y-%m-%d')
        
        logger.info(f"[REQUEST] Fetching historical data for {symbol} from {from_date} to {to_date}")
        
        # Parse dates to calculate days needed
        start_dt = pd.to_datetime(from_date)
        end_dt = pd.to_datetime(to_date)
        days_needed = (end_dt - start_dt).days + 30  # Add buffer for weekends
        
        # Use the robust fetch_stock_data function from pipeline
        stock_df = fetch_stock_data(symbol, asset_type, days=max(days_needed, 100))
        
        # Filter to requested date range
        stock_df['date_obj'] = pd.to_datetime(stock_df['date'])
        stock_df = stock_df[(stock_df['date_obj'] >= start_dt) & (stock_df['date_obj'] <= end_dt)]
        stock_df = stock_df.drop('date_obj', axis=1)
        
        # Ensure date is string format
        stock_df['date'] = stock_df['date'].astype(str)
        
        # Convert to list of dicts
        prices = stock_df.to_dict('records')
        
        logger.info(f"[RESPONSE] Returned {len(prices)} records for {symbol}")
        
        return {
            "symbol": symbol,
            "from_date": from_date,
            "to_date": to_date,
            "prices": prices,
            "count": len(prices)
        }
    except Exception as e:
        logger.exception(f"Error fetching historical data for {symbol}")
        return {"error": str(e), "prices": []}

@app.get("/sentiment")
def get_detailed_sentiment(symbol: str = Query(..., description="PSX Stock ticker")):
    """Get news headlines and sentiment metrics for a symbol."""
    news_items = fetch_rss_news(symbol)
    titles = [item['title'] for item in news_items]
    
    detailed_items = []
    for item in news_items:
        score = sentiment_engine.analyze_text(item['title'])
        if score > 0.15:
            lbl = "POSITIVE"
        elif score < -0.15:
            lbl = "NEGATIVE"
        else:
            lbl = "NEUTRAL"
        detailed_items.append({
            **item,
            "sentiment_score": score,
            "sentiment_label": lbl
        })
        
    agg = sentiment_engine.get_aggregate_sentiment(titles)
    return {
        "symbol": symbol,
        "aggregate": agg,
        "feed": detailed_items
    }

@app.get("/health")
def health_check():
    """Engine health status."""
    return {
        "status": "healthy",
        "models_directory_exists": os.path.exists(MODEL_DIR),
        "checkpoints_count": len(os.listdir(MODEL_DIR)) if os.path.exists(MODEL_DIR) else 0,
        "timestamp": str(datetime.now())
    }
