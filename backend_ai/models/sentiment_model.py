import re

class SentimentModel:
    def __init__(self):
        # Define financial lexicons for scoring
        self.positive_keywords = {
            'growth', 'profit', 'dividend', 'bullish', 'gain', 'surged', 'rise', 'record',
            'recovery', 'high', 'upbeat', 'positive', 'expansion', 'exceeded', 'buy', 'outperform',
            'acquisition', 'approved', 'invest', 'investment', 'success', 'strengthened'
        }
        
        self.negative_keywords = {
            'loss', 'decline', 'crash', 'bearish', 'slump', 'drop', 'inflation', 'deficit',
            'down', 'risk', 'warning', 'fell', 'sell', 'underperform', 'cancelled', 'decreased',
            'investigation', 'fined', 'penalty', 'lawsuit', 'crisis', 'debt', 'poverty'
        }

    def analyze_text(self, text):
        """
        Analyze sentiment of a single headline or tweet.
        Returns score between -1.0 (very negative) and 1.0 (very positive).
        """
        if not text:
            return 0.0
            
        # Clean text
        text_clean = re.sub(r'[^a-zA-Z\s]', '', text.lower())
        words = text_clean.split()
        
        if not words:
            return 0.0
            
        pos_count = sum(1 for w in words if w in self.positive_keywords)
        neg_count = sum(1 for w in words if w in self.negative_keywords)
        
        score_diff = pos_count - neg_count
        total_matched = pos_count + neg_count
        
        if total_matched == 0:
            return 0.0
            
        # Normalize between -1.0 and 1.0
        score = score_diff / total_matched
        return float(score)

    def get_aggregate_sentiment(self, text_list):
        """
        Calculate aggregated sentiment from a list of headlines/tweets.
        Returns a dictionary with average score, label, and stats.
        """
        if not text_list:
            return {
                "score": 0.0,
                "label": "NEUTRAL",
                "count": 0
            }
            
        scores = [self.analyze_text(text) for text in text_list]
        avg_score = sum(scores) / len(scores)
        
        if avg_score > 0.15:
            label = "POSITIVE"
        elif avg_score < -0.15:
            label = "NEGATIVE"
        else:
            label = "NEUTRAL"
            
        return {
            "score": float(round(avg_score, 4)),
            "label": label,
            "count": len(text_list)
        }
