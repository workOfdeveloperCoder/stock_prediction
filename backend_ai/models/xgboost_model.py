import xgboost as xgb
import numpy as np
import pandas as pd
import os
import pickle

class XGBoostModel:
    def __init__(self):
        self.model = None
        self.feature_cols = [
            'rsi_14', 'macd_hist', 'daily_return', 'volume_change',
            'volatility_10', 'sma_10_ratio', 'sma_30_ratio', 'ema_10_ratio'
        ]

    def _prepare_features(self, df):
        """Prepare features for model training/inference."""
        df = df.copy()
        df['sma_10_ratio'] = df['close'] / (df['sma_10'] + 1e-9)
        df['sma_30_ratio'] = df['close'] / (df['sma_30'] + 1e-9)
        df['ema_10_ratio'] = df['close'] / (df['ema_10'] + 1e-9)
        return df[self.feature_cols], df

    def train(self, df):
        """
        Train XGBoost Classifier.
        Target:
           1: BUY (next day close return > 0.005)
           2: SELL (next day close return < -0.005)
           0: HOLD (otherwise)
        """
        _, df_feat = self._prepare_features(df)
        
        # Define target: shift returns back by 1 (look-ahead target)
        df_feat['next_return'] = df_feat['daily_return'].shift(-1)
        df_feat = df_feat.dropna(subset=['next_return'])
        
        def assign_target(ret):
            if ret > 0.005:
                return 1 # BUY
            elif ret < -0.005:
                return 2 # SELL
            else:
                return 0 # HOLD
                
        df_feat['target'] = df_feat['next_return'].apply(assign_target)
        
        X = df_feat[self.feature_cols]
        y = df_feat['target']
        
        # Instantiate and train XGBoost
        self.model = xgb.XGBClassifier(
            n_estimators=100,
            max_depth=4,
            learning_rate=0.05,
            objective='multi:softprob',
            num_class=3,
            random_state=42
        )
        self.model.fit(X, y)
        return self.model

    def predict(self, df):
        """Run prediction on the latest data row."""
        if self.model is None:
            return "HOLD", 0.33, {0: 0.33, 1: 0.33, 2: 0.33}
            
        X, _ = self._prepare_features(df)
        latest_x = X.iloc[[-1]]
        
        probs = self.model.predict_proba(latest_x)[0]
        # Map: 0 -> HOLD, 1 -> BUY, 2 -> SELL
        class_mapping = {0: "HOLD", 1: "BUY", 2: "SELL"}
        best_class_idx = np.argmax(probs)
        signal = class_mapping[best_class_idx]
        confidence = float(probs[best_class_idx])
        
        probs_dict = {
            "HOLD": float(probs[0]),
            "BUY": float(probs[1]),
            "SELL": float(probs[2])
        }
        
        return signal, confidence, probs_dict

    def save(self, filepath):
        """Save trained model."""
        os.makedirs(os.path.dirname(filepath), exist_ok=True)
        with open(filepath, 'wb') as f:
            pickle.dump(self, f)

    @classmethod
    def load(cls, filepath):
        """Load trained model."""
        if not os.path.exists(filepath):
            return cls()
        with open(filepath, 'rb') as f:
            return pickle.load(f)
