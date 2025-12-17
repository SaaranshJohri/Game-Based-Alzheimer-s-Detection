from flask import Flask, request, send_from_directory
import csv, os

app = Flask(__name__)

CSV_FILE = "alz_results.csv"

# Serve the HTML frontend
@app.route('/')
def home():
    return send_from_directory('.', 'index.html')

# Append new results to one single CSV file
@app.route('/save_results', methods=['POST'])
def save_results():
    data = request.get_json()
    participant = data.get('participant', {})
    memory = data.get('memory', {})
    simon = data.get('simon', {})
    trail = data.get('trail', {})
    stroop = data.get('stroop', {})

    file_exists = os.path.isfile(CSV_FILE)

    with open(CSV_FILE, 'a', newline='', encoding='utf-8') as f:
        writer = csv.writer(f)
        # Write header once if file didn't exist
        if not file_exists:
            writer.writerow(["Name", "Age", "Memory Errors", "Memory Time",
                             "Simon Score", "Trail Time", "Stroop Correct", "Stroop Time"])
        writer.writerow([
            participant.get('name', ''),
            participant.get('age', ''),
            memory.get('errors', ''),
            memory.get('time', ''),
            simon.get('score', ''),
            trail.get('time', ''),
            stroop.get('correct', ''),
            stroop.get('time', '')
        ])

    return "✅ Results added successfully to alz_results.csv"

if __name__ == '__main__':
    app.run(debug=True)
