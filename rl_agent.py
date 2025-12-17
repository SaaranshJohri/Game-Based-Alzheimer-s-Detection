import sys, json, base64, numpy as np
from sklearn.linear_model import SGDRegressor
import pickle, os

# Load input
encoded = sys.argv[1]
data = json.loads(base64.b64decode(encoded).decode('utf-8'))

results = data['results']
rewards = data['rewards']

# State representation (simple vector)
state = [
    float(results['memory']['errors']) if results.get('memory') else 0,
    float(results['memory']['time']) if results.get('memory') else 0,
    float(results['simon']['score']) if results.get('simon') else 0,
    float(results['trail']['time']) if results.get('trail') else 0,
    float(results['stroop']['correct']) if results.get('stroop') else 0,
    float(results['stroop']['time']) if results.get('stroop') else 0,
]
reward = sum(rewards.values()) / len(rewards)

# RL Agent (Q-learning approximation)
MODEL_PATH = "rl_model.pkl"
if os.path.exists(MODEL_PATH):
    agent = pickle.load(open(MODEL_PATH, "rb"))
else:
    agent = SGDRegressor(max_iter=1000, learning_rate='constant', eta0=0.01)

# Train RL model
X = np.array([state])
y = np.array([reward])
try:
    agent.partial_fit(X, y)
except Exception:
    agent.fit(X, y)

# Save model
pickle.dump(agent, open(MODEL_PATH, "wb"))

# Predict next expected reward (optional feedback)
pred = float(agent.predict(X)[0])

# Response back to frontend
print(json.dumps({
    "message": "RL agent updated successfully ✅",
    "predicted_reward": round(pred, 2),
    "avg_reward": round(reward, 2)
}))
