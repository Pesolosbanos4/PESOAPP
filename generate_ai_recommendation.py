#!/usr/bin/env python3
import sys
import mysql.connector
from datetime import datetime

# --------------- Database connection ---------------
db = mysql.connector.connect(
    host="localhost",
    user="root",
    password="",  # change if needed
    database="capstone"  # your database name
)
cursor = db.cursor()

# --------------- Inputs from PHP --------------------
comment = sys.argv[1].lower()
rating = float(sys.argv[2])
review_id = int(sys.argv[3])

recommendations = []

# --------------- AI logic ---------------------------
# Example complaint recognition – can expand later using NLP
if "lack of experience" in comment or "not experienced" in comment:
    recommendations.append("Enroll in an Electrical Safety and Installation Refresher Course.")
    recommendations.append("Gain practical experience through supervised electrical projects.")
elif "late" in comment or "slow" in comment:
    recommendations.append("Improve project time management and task scheduling skills.")
elif "bad attitude" in comment or "rude" in comment:
    recommendations.append("Take customer service and professionalism training.")
elif "no tools" in comment or "unprepared" in comment:
    recommendations.append("Prepare a complete electrician toolkit checklist before each job.")
else:
    # Generic low rating (AI fallback)
    if rating <= 2:
        recommendations.append("Consider joining technical upskilling programs to enhance job readiness.")
        recommendations.append("Improve communication and client handling techniques.")
    else:
        recommendations.append("Keep maintaining good service quality and upgrade to advanced certifications.")

# --------------- Save AI recommendations ---------------
for rec in recommendations:
    cursor.execute("""
        INSERT INTO ai_recommendations (review_id, recommendation, created_at)
        VALUES (%s, %s, %s)
    """, (review_id, rec, datetime.now()))

db.commit()
cursor.close()
db.close()
