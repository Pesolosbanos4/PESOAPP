#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""
Debug script to test the recommendation system
"""

import mysql.connector
import json

def test_connection():
    """Test database connection and show recommendations"""
    try:
        conn = mysql.connector.connect(
            host="localhost",
            user="root",
            password="",
            database="capstone"
        )
        
        cursor = conn.cursor(dictionary=True)
        
        # Get all recommendations
        cursor.execute("""
            SELECT id, title, location, description, created_at 
            FROM recommendations 
            ORDER BY created_at DESC
        """)
        
        recommendations = cursor.fetchall()
        
        print(f"\n=== FOUND {len(recommendations)} RECOMMENDATIONS ===\n")
        
        for rec in recommendations:
            print(f"ID: {rec['id']}")
            print(f"Title: {rec['title']}")
            print(f"Location: {rec['location']}")
            print(f"Description: {rec['description'][:100]}..." if len(rec['description']) > 100 else f"Description: {rec['description']}")
            print(f"Created: {rec['created_at']}")
            print("-" * 50)
        
        # Test with worker skills
        print("\n=== TESTING WITH WORKER SKILLS ===")
        worker_skills = ['mason', 'dasdsda']
        print(f"Worker Skills: {worker_skills}\n")
        
        for rec in recommendations:
            job_text = f"{rec['title']} {rec['description']}".lower()
            matched = []
            
            for skill in worker_skills:
                if skill.lower() in job_text:
                    matched.append(skill)
            
            if matched:
                print(f"✓ MATCH FOUND in '{rec['title']}'")
                print(f"  Matched skills: {matched}")
            else:
                print(f"✗ NO MATCH in '{rec['title']}'")
                print(f"  Job text contains: {job_text[:100]}...")
            print()
        
        cursor.close()
        conn.close()
        
    except mysql.connector.Error as err:
        print(f"Database error: {err}")
    except Exception as e:
        print(f"Error: {e}")

if __name__ == "__main__":
    test_connection()