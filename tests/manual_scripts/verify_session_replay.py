import requests
import json
import uuid
import time

# Configuration
BASE_URL = "http://127.0.0.1:8000" # Assuming local server
API_ENDPOINT = f"{BASE_URL}/api/shopify/record"
SESSION_ID = str(uuid.uuid4())
SHOP = "test-shop.myshopify.com"

print(f"Testing Session Replay API")
print(f"Session ID: {SESSION_ID}")
print(f"Target URL: {API_ENDPOINT}")

# Dummy rrweb events (simplified)
events_chunk_1 = [
    {"type": 0, "data": {}, "timestamp": int(time.time() * 1000)},
    {"type": 1, "data": {}, "timestamp": int(time.time() * 1000) + 100},
]

events_chunk_2 = [
    {"type": 2, "data": {}, "timestamp": int(time.time() * 1000) + 200},
    {"type": 3, "data": {}, "timestamp": int(time.time() * 1000) + 300},
]

def send_chunk(chunk, chunk_id):
    payload = {
        "session_id": SESSION_ID,
        "shop": SHOP,
        "events": chunk
    }
    
    try:
        response = requests.post(API_ENDPOINT, json=payload, headers={"Content-Type": "application/json", "Accept": "application/json"})
        print(f"Chunk {chunk_id} Status: {response.status_code}")
        print(f"Response: {response.text}")
        return response.status_code == 200
    except Exception as e:
        print(f"Error sending chunk {chunk_id}: {e}")
        return False

# Send chunks
if send_chunk(events_chunk_1, 1):
    print("Chunk 1 sent successfully.")
else:
    print("Failed to send chunk 1.")

if send_chunk(events_chunk_2, 2):
    print("Chunk 2 sent successfully.")
else:
    print("Failed to send chunk 2.")

# URL to check replay
print(f"\nVerify replay at: {BASE_URL}/visits/replay/{SESSION_ID}")
