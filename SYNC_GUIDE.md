# Historical Data Sync Guide

## Overview
Fetch historical stock price data for all stocks in your database between specific dates to train and refine prediction models.

---

## Method 1: Web UI (Recommended for non-technical users)

1. Open **Dashboard** at `http://127.0.0.1:8001`
2. Click **"Sync History"** button (top right)
3. Select date range:
   - **From Date**: Start date (YYYY-MM-DD)
   - **To Date**: End date (YYYY-MM-DD)
4. Click **"Sync History"**
5. Wait for completion (~2-5 minutes depending on data size)

---

## Method 2: CLI (Recommended for automation)

### Terminal Command Format:
```bash
cd laravel_app
php artisan prediction:sync --from-date=YYYY-MM-DD --to-date=YYYY-MM-DD
```

### Examples:

**Last 1 year of data:**
```bash
php artisan prediction:sync --from-date=2025-01-01 --to-date=2026-01-01
```

**Last 6 months:**
```bash
php artisan prediction:sync --from-date=2025-07-01 --to-date=2026-01-01
```

**Specific date range:**
```bash
php artisan prediction:sync --from-date=2024-01-15 --to-date=2025-12-31
```

---

## Method 3: API Endpoint

### Request:
```http
GET /api/sync-historical?from_date=2025-01-01&to_date=2026-01-01
```

### Example using curl:
```bash
curl "http://127.0.0.1:8001/api/sync-historical?from_date=2025-01-01&to_date=2026-01-01"
```

### Response:
```json
{
  "status": "success",
  "message": "Historical data sync completed",
  "from_date": "2025-01-01",
  "to_date": "2026-01-01",
  "stocks_in_db": 7,
  "command_output": "..."
}
```

---

## What Gets Synced?

For each stock in your database:
- **Date** - Trading date
- **Open** - Opening price
- **High** - Highest price
- **Low** - Lowest price
- **Close** - Closing price
- **Volume** - Trading volume

Data is fetched from Yahoo Finance and stored in the `stock_data` table.

---

## Stocks Currently in Database

Run this command to see all stocks:
```bash
cd laravel_app
php artisan tinker
>>> App\Models\Stock::all()->pluck('symbol', 'name')
```

Or check the list:
- HBL.KA - Habib Bank Limited
- OGDC.KA - Oil & Gas Development Company
- UBL.KA - United Bank Limited
- JSGCL.KA - JS Global Capital Limited
- ENGRO.KA - Engro Corporation
- MEEZAN-IIF - Meezan Islamic Income Fund
- MEEZAN-SF - Meezan Sovereign Fund

---

## Tips

✅ **DO:**
- Sync 1-3 years of data for better model training
- Schedule regular syncs (weekly or monthly)
- Run sync during off-peak hours for better performance

❌ **DON'T:**
- Sync more than 10 years (may cause timeout)
- Use invalid date format (must be YYYY-MM-DD)
- Run multiple syncs simultaneously

---

## Troubleshooting

### Issue: "Failed to connect to FastAPI backend"
**Solution:** Ensure the Python backend is running on port 8002
```bash
# Check if running
netstat -ano | findstr :8002

# If not running, restart
# In PREDICTION folder root:
Start-Process cmd.exe -ArgumentList '/c','start','start_backend.bat'
```

### Issue: "No stocks found in database"
**Solution:** Seed the database first
```bash
cd laravel_app
php artisan migrate --seed
```

### Issue: Sync is slow
**Solution:** This is normal for large date ranges. Use shorter ranges:
```bash
# Instead of 10 years, do it in chunks:
php artisan prediction:sync --from-date=2016-01-01 --to-date=2018-12-31
php artisan prediction:sync --from-date=2019-01-01 --to-date=2021-12-31
php artisan prediction:sync --from-date=2022-01-01 --to-date=2024-12-31
php artisan prediction:sync --from-date=2025-01-01 --to-date=2026-12-31
```

---

## Expected Output

When running the command, you'll see:
```
============================================================
📊 HISTORICAL DATA SYNC
============================================================
From: 2025-01-01
To:   2026-01-01
============================================================

Found 7 stocks to sync.

 ▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓ 7/7 [============================] 100%

📈 Sync Summary:
  ✓ Successful: 7 stocks
  ✗ Failed: 0 stocks
  📊 Total records: 1,750

============================================================
✓ Historical data sync completed!
Total stocks synced: 7
============================================================
```

---

## After Sync

Once historical data is synced:
1. **Model Training Improves** - More data = better predictions
2. **Stock Charts Load Faster** - Data is cached locally
3. **Analytics More Accurate** - Longer history for indicators
4. **Alerts More Reliable** - Better signal detection

---

## Questions?

Check logs:
```bash
cd laravel_app
tail storage/logs/laravel.log
```

Backend errors:
```bash
cd backend_ai
cat api/logs/backend_errors.log
```
