import pandas as pd
import numpy as np

class MacroModel:
    def __init__(self):
        # Default sensitivities (beta coefficients) for stock classes/symbols
        # positive value means tailwind (rising macro asset is good for the stock)
        # negative value means headwind (rising macro asset is bad for the stock)
        self.sensitivities = {
            'OGDC.KA': {
                'usd_pkr': 0.6,    # USD revenues
                'oil_price': 0.8,  # Direct commodity impact
                'gold_price': -0.1,
                'global_market_index': 0.3
            },
            'ENGRO.KA': {
                'usd_pkr': 0.2,    # Fertilizer prices linked to USD, but gas costs too
                'oil_price': 0.1,
                'gold_price': -0.2,
                'global_market_index': 0.4
            },
            'HBL.KA': {
                'usd_pkr': -0.4,   # Bank valuation hurt by inflation/devaluation
                'oil_price': -0.2,
                'gold_price': -0.3,
                'global_market_index': 0.5
            },
            'UBL.KA': {
                'usd_pkr': -0.4,
                'oil_price': -0.2,
                'gold_price': -0.3,
                'global_market_index': 0.5
            },
            'JSGCL.KA': {
                'usd_pkr': -0.3,   # Stock brokerage, hurt by high inflation/interest rates
                'oil_price': -0.1,
                'gold_price': -0.2,
                'global_market_index': 0.6
            },
            'default': {
                'usd_pkr': -0.2,
                'oil_price': 0.1,
                'gold_price': -0.2,
                'global_market_index': 0.3
            }
        }

    def predict_macro_impact(self, symbol, latest_macro_row):
        """
        Evaluate macroeconomic tailwinds/headwinds for a specific stock.
        Returns a score from -1.0 (very negative) to 1.0 (very positive).
        """
        sens = self.sensitivities.get(symbol, self.sensitivities['default'])
        
        # If no macro data available, return neutral
        if latest_macro_row is None or len(latest_macro_row) == 0:
            return 0.0
            
        usd_change = latest_macro_row.get('usd_pkr_change', 0.0)
        oil_change = latest_macro_row.get('oil_change', 0.0)
        gold_change = latest_macro_row.get('gold_change', 0.0)
        global_change = latest_macro_row.get('global_index_change', 0.0)
        
        # Weighted score based on sensitivities
        score = (
            usd_change * sens['usd_pkr'] +
            oil_change * sens['oil_price'] +
            gold_change * sens['gold_price'] +
            global_change * sens['global_market_index']
        )
        
        # Amplify and bound the score to [-1.0, 1.0] range
        # Note: daily macro changes are usually small (e.g. 0.01 = 1%), so we scale it up
        scaled_score = float(np.tanh(score * 20.0))
        
        return scaled_score
