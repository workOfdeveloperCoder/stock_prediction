# Pakistan Stock Market AI Prediction Web Platform

This platform is a production-grade full-stack hybrid AI system designed to predict Pakistan Stock Exchange (PSX) stock signals and Meezan mutual fund NAV directions. It fuses technical classifiers (XGBoost), sequence analysis (LSTM), public NLP sentiment tracking (Google News RSS), and macroeconomic indicators (USD/PKR, Crude Oil, Gold, global market benchmarks).

---

## System Architecture

```mermaid
graph TD
    A[Yahoo Finance / News RSS] -->|Ingestion Pipeline| B(Python Backend AI)
    B -->|Model Training & Feature Extraction| C(FastAPI REST endpoints)
    C -->|JSON API Response| D[Laravel 8.x Web App]
    D -->|Persistent Caching| E[(MySQL Database)]
    D -->|Real-time UI & Alerts| F[Client Browser & Email Alerts]
```

- **Backend AI Engine (`backend_ai`)**: A FastAPI REST API service built with Python 3.10, PyTorch, XGBoost, Pandas, and Yahoo Finance (`yfinance`).
- **Frontend App (`laravel_app`)**: A Laravel 8.x web application supporting PHP 7.4.33, powered by a Tailwind CSS glassmorphic dashboard interface and interactive Chart.js visualization.

---

## Key Features

1. **Hybrid AI Model Engine**:
   - **XGBoost Classifier**: Trained on technical indicators (RSI, MACD, SMAs, EMAs, Daily Returns).
   - **LSTM Sequence Network**: Built using PyTorch, scans the last 30 days price sequence to capture cyclical market momentum.
   - **NLP Sentiment Engine**: Fetches real-time financial news via Google News RSS crawler and scores headlines.
   - **Macro Impact Engine**: Evaluates sensitivities against global trends (USD/PKR currency rates, Brent Crude Oil, Gold, and S&P 500 benchmarks).

2. **Fusion Consensus Stacking**:
   - Aggregates predictions using weighted stacking to generate definitive signals (**BUY**, **SELL**, or **HOLD**).
   - Implements a conservative safety mechanism for Meezan Mutual Funds to protect capital in sideways/bearish periods.

3. **Dashboard Interface**:
   - Sleek light/dark theme switching with persistent localStorage settings.
   - Live alerts feed indicating when watchlisted stocks trigger signals.
   - Detailed stock page showing Chart.js historical trend graphs and detailed model score breakdowns.

---

## FastAPI Endpoints

- `GET /predict?symbol={ticker}`: Returns fused signal, confidence, individual model scores, explanation, and history.
- `POST /train`: Retrains XGBoost and LSTM models for all symbols in the background.
- `GET /market-summary`: Returns a summary of predictions for all configured stocks.
- `GET /sentiment?symbol={ticker}`: Crawls and aggregates detailed news headlines and sentiment scores.
- `GET /health`: Checks system health status.

---

## Setup and Run Instructions

### 1. Database Setup
Ensure that MySQL (e.g. XAMPP) is running. Create a database named `pak_stock_ai`:
```sql
CREATE DATABASE pak_stock_ai;
```

Inside `laravel_app/.env`, configure DB credentials:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pak_stock_ai
DB_USERNAME=root
DB_PASSWORD=
```

Run Laravel migrations and database seeders:
```bash
cd laravel_app
php artisan migrate --seed
```

### 2. Run Python FastAPI Server
From the root workspace directory, run:
```bash
# Activate virtual environment
.\backend_ai\.venv\Scripts\activate

# Start FastAPI server via Uvicorn
uvicorn backend_ai.api.main:app --host 127.0.0.1 --port 8000 --reload
```

### 3. Run Laravel Web Server
In a new terminal window:
```bash
cd laravel_app
php artisan serve
```
Open `http://127.0.0.1:8000` or `http://localhost:8000` (depending on php artisan serve output) in your web browser.

---

## Default Accounts
- Username: `trader@psx.com`
- Password: `password`
