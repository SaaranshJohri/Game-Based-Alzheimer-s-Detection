# rl_server.py
# Simple RL microservice for prompt tuning + game policy adaptation
# Requires: fastapi, uvicorn, sqlite3 (stdlib)
from fastapi import FastAPI, Request
from fastapi.middleware.cors import CORSMiddleware
import sqlite3, json, random, time, os
from typing import Dict

DB = "rl_store.db"
ACTIONS = [
    # action presets (change these ranges as you like)
    {"id": 0, "memory_pairs": 6, "simon_len": 2, "trail_len": 8,  "stroop_trials": 4},
    {"id": 1, "memory_pairs": 8, "simon_len": 3, "trail_len": 10, "stroop_trials": 5},
    {"id": 2, "memory_pairs": 10,"simon_len": 4, "trail_len": 12, "stroop_trials": 6},
]

EPSILON = 0.2  # exploration prob

app = FastAPI()

# allow browser requests (feedback from frontend)
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# --- DB helpers ---
def init_db():
    exists = os.path.exists(DB)
    conn = sqlite3.connect(DB)
    cur = conn.cursor()
    if not exists:
        cur.execute("""CREATE TABLE action_stats (
            action_id INTEGER PRIMARY KEY,
            tries INTEGER DEFAULT 0,
            total_reward REAL DEFAULT 0.0
        )""")
        cur.execute("""CREATE TABLE feedback_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            timestamp INTEGER,
            participant_name TEXT,
            participant_age TEXT,
            action_id INTEGER,
            reward INTEGER,
            comment TEXT,
            results_json TEXT
        )""")
        # seed actions
        for a in ACTIONS:
            cur.execute("INSERT INTO action_stats (action_id, tries, total_reward) VALUES (?,0,0.0)", (a["id"],))
        conn.commit()
    conn.close()

def get_action_stats():
    conn = sqlite3.connect(DB)
    cur = conn.cursor()
    cur.execute("SELECT action_id, tries, total_reward FROM action_stats")
    rows = cur.fetchall()
    conn.close()
    return {r[0]: {"tries": r[1], "total_reward": r[2]} for r in rows}

def update_action_stat(action_id:int, reward:float):
    conn = sqlite3.connect(DB)
    cur = conn.cursor()
    cur.execute("UPDATE action_stats SET tries = tries + 1, total_reward = total_reward + ? WHERE action_id = ?", (reward, action_id))
    conn.commit()
    conn.close()

def log_feedback(participant, action_id, reward, comment, results):
    conn = sqlite3.connect(DB)
    cur = conn.cursor()
    cur.execute("INSERT INTO feedback_log (timestamp, participant_name, participant_age, action_id, reward, comment, results_json) VALUES (?, ?, ?, ?, ?, ?, ?)",
                (int(time.time()), participant.get("name",""), str(participant.get("age","")), int(action_id) if action_id is not None else None, int(reward), comment or "", json.dumps(results)))
    conn.commit()
    conn.close()

# --- Simple prompt tuner state (keeps a single weight) ---
# We'll persist a single weight so tuning survives restarts
def get_weight():
    conn = sqlite3.connect(DB)
    cur = conn.cursor()
    try:
        cur.execute("SELECT value FROM kv_store WHERE key = 'prompt_weight'")
    except sqlite3.OperationalError:
        cur.execute("CREATE TABLE IF NOT EXISTS kv_store (key TEXT PRIMARY KEY, value TEXT)")
        conn.commit()
        cur.execute("SELECT value FROM kv_store WHERE key = 'prompt_weight'")
    row = cur.fetchone()
    conn.close()
    return float(row[0]) if row else 1.0

def set_weight(w:float):
    conn = sqlite3.connect(DB)
    cur = conn.cursor()
    cur.execute("INSERT OR REPLACE INTO kv_store (key, value) VALUES ('prompt_weight', ?)", (str(w),))
    conn.commit()
    conn.close()

def update_weight(reward:int, lr=0.05):
    w = get_weight()
    w += lr * reward
    w = max(0.2, min(w, 2.0))
    set_weight(w)
    return w

# --- Policy selection (epsilon-greedy on avg reward) ---
def choose_action(context:Dict=None):
    stats = get_action_stats()
    # exploration
    if random.random() < EPSILON:
        chosen = random.choice(ACTIONS)
        return chosen
    # exploitation: choose action with highest avg reward (total_reward/tries)
    best = None; best_score = -9999
    for a in ACTIONS:
        s = stats.get(a["id"], {"tries":0,"total_reward":0})
        avg = (s["total_reward"]/s["tries"]) if s["tries"]>0 else 0.0
        if avg > best_score:
            best_score = avg
            best = a
    return best or random.choice(ACTIONS)

# --- FastAPI endpoints ---
@app.on_event("startup")
async def startup_event():
    init_db()

@app.post("/tune")
async def tune(request: Request):
    """
    Body: {"prompt": "..."}
    Returns tuned_prompt and current weight
    """
    body = await request.json()
    base = body.get("prompt","")
    weight = get_weight()
    # modifier depends on weight
    if weight > 1.3:
        mod = "Be more detailed and precise."
    elif weight < 0.7:
        mod = "Be more concise and reassuring."
    else:
        mod = "Respond normally."
    tuned = f"{base}\n\nInstruction: {mod}"
    return {"tuned_prompt": tuned, "weight": weight}

@app.post("/policy")
async def policy(request: Request):
    """
    Request can include context (player age, prior results).
    Returns action preset (game parameters) and action_id used.
    """
    body = await request.json()
    context = body.get("context", {})
    action = choose_action(context)
    return {"action": action, "action_id": action["id"]}

@app.post("/feedback")
async def feedback(request: Request):
    """
    Accepts feedback from frontend or PHP.
    Body:
    {
      "participant": {"name":"", "age":""},
      "action_id": 1,
      "feedback": "positive"/"negative",
      "comment": "...",
      "results": {...}
    }
    """
    body = await request.json()
    fb = body.get("feedback","neutral")
    reward = 1 if fb == "positive" else -1 if fb == "negative" else 0
    action_id = body.get("action_id", None)
    participant = body.get("participant", {})
    comment = body.get("comment","")
    results = body.get("results", {})
    # update stats if action_id present
    if action_id is not None:
        try:
            update_action_stat(int(action_id), reward)
        except Exception as e:
            print("update action stat error:", e)
    # log feedback
    log_feedback(participant, action_id, reward, comment, results)
    # update prompt weight
    new_w = update_weight(reward)
    return {"ok": True, "reward": reward, "new_weight": new_w}

@app.get("/stats")
async def stats():
    s = get_action_stats()
    return {"weight": get_weight(), "action_stats": s}

if __name__ == "__main__":
    import uvicorn
    uvicorn.run(app, host="0.0.0.0", port=5001)
