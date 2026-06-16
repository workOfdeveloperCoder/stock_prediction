import torch
import torch.nn as nn
import torch.optim as optim
import numpy as np
import pandas as pd
import os
import pickle

class LSTMNet(nn.Module):
    def __init__(self, input_dim=2, hidden_dim=32, num_layers=1, output_dim=3):
        super(LSTMNet, self).__init__()
        self.hidden_dim = hidden_dim
        self.num_layers = num_layers
        self.lstm = nn.LSTM(input_dim, hidden_dim, num_layers, batch_first=True)
        self.fc = nn.Linear(hidden_dim, output_dim)
        
    def forward(self, x):
        h0 = torch.zeros(self.num_layers, x.size(0), self.hidden_dim).to(x.device)
        c0 = torch.zeros(self.num_layers, x.size(0), self.hidden_dim).to(x.device)
        out, _ = self.lstm(x, (h0, c0))
        out = self.fc(out[:, -1, :])
        return out

class LSTMModel:
    def __init__(self, seq_len=30):
        self.seq_len = seq_len
        self.model = None
        self.device = torch.device('cuda' if torch.cuda.is_available() else 'cpu')
        
    def _create_sequences(self, df):
        """Prepare sequences of shape (N, seq_len, features)."""
        df = df.copy().sort_values('date')
        
        # We'll use close price change and daily returns
        df['norm_close'] = df['close'] / df['close'].shift(1).fillna(1.0) - 1.0
        data = df[['norm_close', 'daily_return']].values
        
        X, y = [], []
        for i in range(len(data) - self.seq_len):
            X.append(data[i:i + self.seq_len])
            
            # Target is the return on the day AFTER the sequence
            next_ret = df['daily_return'].iloc[i + self.seq_len]
            if next_ret > 0.005:
                y.append(1) # BUY
            elif next_ret < -0.005:
                y.append(2) # SELL
            else:
                y.append(0) # HOLD
                
        return np.array(X), np.array(y)

    def train(self, df, epochs=10, lr=0.01, batch_size=32):
        """Train the PyTorch LSTM model."""
        if len(df) <= self.seq_len + 5:
            # Not enough data to train
            return
            
        X, y = self._create_sequences(df)
        if len(X) == 0:
            return
            
        X_tensor = torch.tensor(X, dtype=torch.float32).to(self.device)
        y_tensor = torch.tensor(y, dtype=torch.long).to(self.device)
        
        self.model = LSTMNet(input_dim=2, hidden_dim=32, num_layers=1, output_dim=3).to(self.device)
        criterion = nn.CrossEntropyLoss()
        optimizer = optim.Adam(self.model.parameters(), lr=lr)
        
        self.model.train()
        dataset_size = len(X)
        
        for epoch in range(epochs):
            permutation = torch.randperm(dataset_size)
            for i in range(0, dataset_size, batch_size):
                indices = permutation[i:i+batch_size]
                batch_x, batch_y = X_tensor[indices], y_tensor[indices]
                
                optimizer.zero_grad()
                outputs = self.model(batch_x)
                loss = criterion(outputs, batch_y)
                loss.backward()
                optimizer.step()
                
        return self.model

    def predict(self, df):
        """Run prediction on the last sequence of stock data."""
        if self.model is None or len(df) < self.seq_len:
            return "HOLD", 0.33, {0: 0.33, 1: 0.33, 2: 0.33}
            
        df = df.copy().sort_values('date')
        df['norm_close'] = df['close'] / df['close'].shift(1).fillna(1.0) - 1.0
        data = df[['norm_close', 'daily_return']].values[-self.seq_len:]
        
        seq_tensor = torch.tensor([data], dtype=torch.float32).to(self.device)
        
        self.model.eval()
        with torch.no_grad():
            logits = self.model(seq_tensor)
            probs = torch.softmax(logits, dim=1).cpu().numpy()[0]
            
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
        """Save trained LSTM model."""
        os.makedirs(os.path.dirname(filepath), exist_ok=True)
        # We need to save the model class and state dict
        state = {
            'state_dict': self.model.state_dict() if self.model else None,
            'seq_len': self.seq_len
        }
        with open(filepath, 'wb') as f:
            pickle.dump(state, f)

    @classmethod
    def load(cls, filepath):
        """Load trained LSTM model."""
        obj = cls()
        if not os.path.exists(filepath):
            return obj
            
        with open(filepath, 'rb') as f:
            state = pickle.load(f)
            
        obj.seq_len = state['seq_len']
        if state['state_dict'] is not None:
            obj.model = LSTMNet(input_dim=2, hidden_dim=32, num_layers=1, output_dim=3).to(obj.device)
            obj.model.load_state_dict(state['state_dict'])
            
        return obj
