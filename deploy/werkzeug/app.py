from flask import Flask, jsonify
import datetime

app = Flask(__name__)


@app.route("/")
def index():
    return """<!DOCTYPE html>
<html>
<head><title>DataSync API</title></head>
<body>
  <h1>DataSync API v2.1</h1>
  <p>REST API for internal data synchronization.</p>
  <p>Status: <span style="color:green">Online</span></p>
</body>
</html>"""


@app.route("/api/status")
def status():
    return jsonify({
        "status": "ok",
        "version": "2.1.0",
        "timestamp": datetime.datetime.utcnow().isoformat(),
    })


@app.route("/api/health")
def health():
    return jsonify({"healthy": True})


if __name__ == "__main__":
    app.run(debug=True, host="0.0.0.0", port=5000)
