#!/usr/bin/env python3
"""
🔍 Worker Skill Matching System (Updated for 'approved' workers)
Fetches all worker skills, other_skills, and work_history
and matches them to a given job description.
"""

import mysql.connector
import sys
import json
import re
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity

# ================= DATABASE CONFIG =================
DB_CONFIG = {
    "host": "127.0.0.1",
    "user": "root",
    "password": "",
    "database": "capstone"
}

# ================= FETCH WORKERS =================
def fetch_workers():
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        cursor = conn.cursor(dictionary=True)
        cursor.execute("""
            SELECT id, full_name, skills, other_skills, work_history
            FROM workers
            WHERE status = 'approved' OR verified = 1
        """)
        workers = cursor.fetchall()
        cursor.close()
        conn.close()
        return workers
    except mysql.connector.Error as err:
        return []

# ================= TEXT CLEANING =================
def clean_text(text):
    if not text:
        return ""
    text = text.lower()
    text = re.sub(r"[^a-zA-Z0-9\s,]", "", text)
    return text

# ================= MATCHING FUNCTION =================
def match_workers(job_description, top_n=10):
    workers = fetch_workers()
    if not workers:
        return {"message": "No workers found."}

    docs = []
    worker_names = []
    for w in workers:
        combined_text = f"{w['skills']} {w['other_skills']} {w['work_history']}"
        docs.append(clean_text(combined_text))
        worker_names.append(w['full_name'])

    job_desc_clean = clean_text(job_description)
    corpus = [job_desc_clean] + docs

    vectorizer = TfidfVectorizer(stop_words='english')
    tfidf_matrix = vectorizer.fit_transform(corpus)
    cosine_sim = cosine_similarity(tfidf_matrix[0:1], tfidf_matrix[1:]).flatten()

    top_indices = cosine_sim.argsort()[::-1][:top_n]
    results = []
    for idx in top_indices:
        score = round(cosine_sim[idx] * 100, 2)
        if score > 0:
            results.append({
                "worker_name": worker_names[idx],
                "match_score": f"{score}%",
                "skills": workers[idx]["skills"],
                "other_skills": workers[idx]["other_skills"],
                "work_history": workers[idx]["work_history"]
            })

    return results if results else {"message": "No relevant workers found."}

# ================= MAIN EXECUTION =================
if __name__ == "__main__":
    if len(sys.argv) < 2:
        print(json.dumps({"error": "Please provide a job description or required skill."}))
        sys.exit(1)

    job_desc = sys.argv[1]
    matches = match_workers(job_desc)
    print(json.dumps(matches, indent=4))
