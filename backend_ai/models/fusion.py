import numpy as np

class FusionSystem:
    def __init__(self):
        # Default weights for stocks
        self.stock_weights = {
            'xgboost': 0.35,
            'lstm': 0.35,
            'sentiment': 0.15,
            'macro': 0.15
        }
        
        # Default weights for mutual funds (more weight on long-term LSTM and macro)
        self.fund_weights = {
            'xgboost': 0.20,
            'lstm': 0.50,
            'sentiment': 0.10,
            'macro': 0.20
        }

    def _score_to_probs(self, score):
        """Convert a -1.0 to 1.0 score to class probabilities (HOLD, BUY, SELL)."""
        if score > 0:
            buy = float(score)
            sell = 0.0
            hold = float(1.0 - score)
        elif score < 0:
            buy = 0.0
            sell = float(abs(score))
            hold = float(1.0 - abs(score))
        else:
            buy = 0.0
            sell = 0.0
            hold = 1.0
        return {"HOLD": hold, "BUY": buy, "SELL": sell}

    def fuse(self, symbol, asset_type, xgb_probs, lstm_probs, sentiment_score, macro_score):
        """
        Combine all models and output final signal and explanation.
        """
        weights = self.fund_weights if asset_type == 'mutual_fund' else self.stock_weights
        
        # Convert sentiment and macro scores to probability dicts
        sent_probs = self._score_to_probs(sentiment_score)
        mac_probs = self._score_to_probs(macro_score)
        
        # Compute combined probabilities
        combined = {}
        for c in ["HOLD", "BUY", "SELL"]:
            combined[c] = (
                xgb_probs[c] * weights['xgboost'] +
                lstm_probs[c] * weights['lstm'] +
                sent_probs[c] * weights['sentiment'] +
                mac_probs[c] * weights['macro']
            )
            
        # Determine final signal
        final_signal = max(combined, key=combined.get)
        confidence = combined[final_signal]
        
        # Build explanation description
        reasons = []
        if xgb_probs['BUY'] > 0.45:
            reasons.append("Technical indicators (RSI/MACD) show bullish momentum.")
        elif xgb_probs['SELL'] > 0.45:
            reasons.append("Technical indicators indicate oversold/bearish trend.")
            
        if lstm_probs['BUY'] > 0.45:
            reasons.append("LSTM price sequence analysis indicates upward trend continuation.")
        elif lstm_probs['SELL'] > 0.45:
            reasons.append("LSTM patterns warn of downward price movement.")
            
        if sentiment_score > 0.2:
            reasons.append("Public news and sentiment are positive.")
        elif sentiment_score < -0.2:
            reasons.append("Sentiment is weighed down by negative news.")
            
        if macro_score > 0.2:
            reasons.append("Macro-economic factors (USD, Oil, Gold) provide tailwinds.")
        elif macro_score < -0.2:
            reasons.append("Macro headwinds (such as devaluation or oil prices) are pressure factors.")
            
        if not reasons:
            reasons.append("Consensus model indicates general market consolidation (no strong direction).")
            
        explanation = " ".join(reasons)
        
        # For mutual funds, apply conservative long-term filter:
        # If final signal is BUY but confidence is low (< 0.45), downgrade to HOLD
        if asset_type == 'mutual_fund' and final_signal == 'BUY' and confidence < 0.45:
            final_signal = 'HOLD'
            explanation += " (Downgraded to HOLD due to conservative mutual fund risk filter)."
            
        return {
            "symbol": symbol,
            "signal": final_signal,
            "confidence": float(round(confidence, 4)),
            "models": {
                "xgboost": float(round(xgb_probs['BUY'] if final_signal == 'BUY' else (xgb_probs['SELL'] if final_signal == 'SELL' else xgb_probs['HOLD']), 4)),
                "lstm": float(round(lstm_probs['BUY'] if final_signal == 'BUY' else (lstm_probs['SELL'] if final_signal == 'SELL' else lstm_probs['HOLD']), 4)),
                "sentiment": float(round(sentiment_score, 4)),
                "macro": float(round(macro_score, 4))
            },
            "explanation": explanation
        }
