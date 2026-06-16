import unittest
import pandas as pd
import numpy as np
from backend_ai.features.features import calculate_rsi
from backend_ai.models.fusion import FusionSystem

class TestStockBackend(unittest.TestCase):
    def test_calculate_rsi(self):
        # Generate simple price series with upward movement
        prices = pd.Series([100 + i * 2 for i in range(20)])
        rsi = calculate_rsi(prices, period=14)
        
        # RSI should be greater than 50 since prices are consistently rising
        self.assertTrue(rsi.iloc[-1] > 50)
        self.assertEqual(len(rsi), 20)

    def test_fusion_system(self):
        fusion = FusionSystem()
        
        # Test BUY consensus
        xgb_probs = {"BUY": 0.60, "SELL": 0.10, "HOLD": 0.30}
        lstm_probs = {"BUY": 0.55, "SELL": 0.15, "HOLD": 0.30}
        sentiment_score = 0.45
        macro_score = 0.30
        
        res = fusion.fuse("HBL.KA", "stock", xgb_probs, lstm_probs, sentiment_score, macro_score)
        
        self.assertEqual(res["symbol"], "HBL.KA")
        self.assertEqual(res["signal"], "BUY")
        self.assertTrue(res["confidence"] > 0.45)
        
        # Test mutual fund downgrade to HOLD due to low confidence (<0.45)
        # Even if xgb/lstm have BUY as highest, if confidence is low, mutual fund is downgraded
        xgb_probs_low = {"BUY": 0.38, "SELL": 0.22, "HOLD": 0.40}
        lstm_probs_low = {"BUY": 0.42, "SELL": 0.18, "HOLD": 0.40}
        res_fund = fusion.fuse("MEEZAN-IIF", "mutual_fund", xgb_probs_low, lstm_probs_low, 0.05, 0.05)
        # The default highest combined could be BUY depending on weighted averages,
        # but since confidence is low, it downgrades
        self.assertIn(res_fund["signal"], ["HOLD", "SELL"])

if __name__ == "__main__":
    unittest.main()
