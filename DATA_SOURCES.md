# Stock Data Sources Configuration

## Overview

The system attempts to fetch **real stock data** from multiple sources in order of preference:

### Data Source Priority (Fallback Chain)

```
1. PSX/KSE APIs (Free)
   ↓ (if unavailable)
2. Alpha Vantage (Free tier + Paid)
   ↓ (if unavailable)
3. Twelve Data (Free tier + Paid)
   ↓ (if unavailable)
4. Yahoo Finance (Free, Limited for PSX)
   ↓ (if all fail)
5. Synthetic Mock Data ⚠️ (Development only)
```

---

## 1. Free Data Sources (No Setup Required)

### Yahoo Finance (yfinance)
- **Status**: Automatically tried as fallback
- **Coverage**: Global stocks, limited PSX support
- **Cost**: Free
- **Action Required**: None - works out of the box

---

## 2. Free Tier APIs (Optional Setup)

### Alpha Vantage
- **Free Tier**: 5 API calls/minute, 500 calls/day
- **Stock Support**: 30+ markets including PSX if available
- **Setup**:
  ```bash
  # Create account: https://www.alphavantage.co/
  # Copy API key from dashboard
  # Set environment variable:
  set ALPHA_VANTAGE_KEY=your_api_key_here
  # OR on Linux/Mac:
  export ALPHA_VANTAGE_KEY=your_api_key_here
  ```
- **In Code**: Automatically used if `ALPHA_VANTAGE_KEY` environment variable is set

### Twelve Data
- **Free Tier**: 800 API calls/day
- **Stock Support**: 50K+ instruments including PSX
- **Setup**:
  ```bash
  # Create account: https://twelvedata.com/
  # Copy API key from dashboard
  # Set environment variable:
  set TWELVE_DATA_KEY=your_api_key_here
  ```
- **In Code**: Automatically used if `TWELVE_DATA_KEY` environment variable is set

---

## 3. PSX Official Data (Recommended for Production)

### Pakistan Stock Exchange API
- **Status**: Integration ready
- **Coverage**: All PSX listed companies
- **Cost**: Free
- **Setup**: Contact PSX or visit https://www.psx.com.pk/
- **Documentation**: Check PSX developer portal

**Note**: If PSX provides API documentation, update `fetch_psx_data_from_api()` function in `pipeline.py`

---

## 4. How Data Source Selection Works

### When Fetching Stock Data:
```python
# In backend_ai/training/pipeline.py -> fetch_stock_data()

1. Try PSX/KSE real data APIs
   └─ fetch_psx_data_from_api(symbol, start_date, end_date)
      ├─ Alpha Vantage (if API_KEY set)
      ├─ KSE.com.pk API
      ├─ PSX Official API
      └─ Twelve Data (if API_KEY set)

2. Try Yahoo Finance
   └─ yf.download(symbol, start, end)

3. Fall back to synthetic data
   └─ Generates realistic mock prices (development/testing)
```

### Logging
Every data fetch is logged with its source:
```
[DATA SOURCE] HBL.KA: ✓ REAL DATA from Alpha Vantage
[DATA SOURCE] OGDC.KA: Real data from Yahoo Finance
[DATA SOURCE] UBL.KA: ⚠ Using SYNTHETIC data (real sources unavailable)
```

Check logs in: `backend_ai/api/logs/backend_errors.log`

---

## 5. Setting Up Environment Variables

### Windows (PowerShell)
```powershell
$env:ALPHA_VANTAGE_KEY = "your_api_key"
$env:TWELVE_DATA_KEY = "your_api_key"

# Verify:
echo $env:ALPHA_VANTAGE_KEY
```

### Windows (Command Prompt)
```cmd
setx ALPHA_VANTAGE_KEY your_api_key
setx TWELVE_DATA_KEY your_api_key

# Restart terminal to apply
```

### Linux/Mac (Bash)
```bash
export ALPHA_VANTAGE_KEY="your_api_key"
export TWELVE_DATA_KEY="your_api_key"

# Or add to ~/.bashrc for persistence:
echo 'export ALPHA_VANTAGE_KEY="your_api_key"' >> ~/.bashrc
source ~/.bashrc
```

### In Python Script
```python
import os
os.environ['ALPHA_VANTAGE_KEY'] = 'your_api_key'
os.environ['TWELVE_DATA_KEY'] = 'your_api_key'
```

---

## 6. Verify Current Data Source

### Check Recent Logs
```bash
# Windows:
Get-Content backend_ai/api/logs/backend_errors.log -Tail 20

# Linux/Mac:
tail -20 backend_ai/api/logs/backend_errors.log
```

### Look for Lines Like:
```
[DATA SOURCE] HBL.KA: ✓ REAL DATA from Alpha Vantage
[DATA SOURCE] OGDC.KA: Real data from Yahoo Finance
[DATA SOURCE] UBL.KA: ⚠ Using SYNTHETIC data
```

### Test Endpoint
```bash
curl "http://127.0.0.1:8002/historical-data?symbol=HBL.KA&from_date=2026-01-01&to_date=2026-06-11"
```

Check the response count - if > 0, real data is being fetched.

---

## 7. Adding a New Data Source

To add a new real data source:

1. **Create a fetch function** in `pipeline.py`:
   ```python
   def fetch_from_new_source(symbol, start_date, end_date):
       try:
           # Your API call here
           # Parse response
           # Return DataFrame with columns: date, open, high, low, close, volume, adj_close
           return df, "Data Source Name"
       except Exception as e:
           logger.warning(f"New source failed: {e}")
           return None, None
   ```

2. **Add to `fetch_psx_data_from_api()`**:
   ```python
   # Source X: Try New Data Source
   try:
       real_data, source = fetch_from_new_source(symbol, start_date, end_date)
       if real_data is not None and not real_data.empty:
           logger.info(f"Got {symbol} data from New Source")
           return real_data, source
   except Exception as e:
       sources_tried.append(f"New Source ({str(e)[:50]})")
   ```

3. **Set environment variable** (if API key needed):
   ```bash
   set NEW_SOURCE_KEY=your_key
   ```

---

## 8. Current Implementation Status

### ✅ Implemented (Free, No Setup)
- Yahoo Finance fallback
- Synthetic data generation with logging

### ✅ Implemented (Optional Setup)
- Alpha Vantage integration (awaiting API key setup)
- Twelve Data integration (awaiting API key setup)
- KSE data API placeholder
- PSX official API placeholder

### 📝 Ready for Implementation
- Direct PSX database connection
- KSE broker data feed
- Web scraping from financial websites

### ⏳ Future Enhancements
- Caching layer to reduce API calls
- Rate limiting and retry logic
- Data validation and cleaning
- Real-time data streaming

---

## 9. Troubleshooting

### Issue: All data showing synthetic prices
**Solution**:
1. Check logs: `Get-Content backend_ai/api/logs/backend_errors.log -Tail 50`
2. Set up free API keys (Alpha Vantage or Twelve Data)
3. Verify environment variables: `echo $env:ALPHA_VANTAGE_KEY`

### Issue: Slow data fetching
**Solution**:
1. API rate limits may be active
2. Free tier limits: Alpha Vantage (5 calls/min), Twelve Data (800 calls/day)
3. Consider upgrading to paid tier or using multiple API keys

### Issue: Missing data for specific date range
**Solution**:
1. Check if date is within market hours (PSX operates Mon-Fri)
2. Verify symbol is correct (e.g., HBL.KA not just HBL)
3. Use `/health` endpoint to check backend status

### Issue: Different prices than expected
**Solution**:
1. Check [DATA SOURCE] logs to see which source provided data
2. If synthetic: Set up real API keys
3. Compare with: https://www.psx.com.pk/ (official prices)

---

## 10. API Key References

- **Alpha Vantage**: https://www.alphavantage.co/ (Get free key)
- **Twelve Data**: https://twelvedata.com/ (Free tier available)
- **PSX Official**: https://www.psx.com.pk/
- **KSE-100**: https://www.kse.com.pk/

---

## Support

For issues with specific data sources:
1. Check the source's official documentation
2. Review API response parsing in `parse_*_data()` functions
3. Add custom logging if needed
4. Submit issue with `[DATA SOURCE]` logs attached
