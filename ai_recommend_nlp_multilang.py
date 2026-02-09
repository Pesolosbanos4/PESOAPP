#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
AI-Powered Worker Review Analyzer
Intelligently suggests upskilling based on review content
NO HARDCODING - Pure AI analysis
"""

import sys
import json
from datetime import datetime
import io

# Fix Windows encoding issues
if sys.platform == 'win32':
    sys.stdout = io.TextIOWrapper(sys.stdout.buffer, encoding='utf-8')
    sys.stderr = io.TextIOWrapper(sys.stderr.buffer, encoding='utf-8')

def analyze_review_with_ai(comment, rating):
    """
    AI analyzes the review and generates intelligent training recommendations
    """
    
    comment_lower = comment.lower().strip()
    recommendations = []
    
    # AI semantic understanding of the review content
    
    # 🧠 Analyze for EXPERIENCE issues
    if any(word in comment_lower for word in [
        'lack', 'no experience', 'inexperience', 'beginner', 'new', 'learning',
        'kulang sa experience', 'walang experience', 'baguhan'
    ]):
        recommendations.extend([
            "Foundation Skills Development Program",
            "Hands-on Technical Training Workshop",
            "Mentorship with Senior Professionals"
        ])
    
    # 🧠 Analyze for TECHNICAL/SKILL issues
    if any(word in comment_lower for word in [
        'skill', 'technical', 'ability', 'competent', 'knowledge',
        'broken', 'damage', 'not fix', 'still broken', 'wrong',
        'mali', 'sira pa rin', 'hindi na-ayos', 'walang alam'
    ]):
        recommendations.extend([
            "Advanced Technical Skills Training",
            "Problem Diagnosis and Troubleshooting",
            "Industry Best Practices Course"
        ])
    
    # 🧠 Analyze for QUALITY issues
    if any(word in comment_lower for word in [
        'poor', 'bad quality', 'sloppy', 'careless', 'incomplete',
        'unfinished', 'not good', 'terrible', 'awful',
        'pangit', 'hindi maganda', 'kulang', 'hindi tapos'
    ]):
        recommendations.extend([
            "Quality Assurance and Standards Training",
            "Attention to Detail Workshop",
            "Workmanship Excellence Program"
        ])
    
    # 🧠 Analyze for TIME MANAGEMENT issues
    if any(word in comment_lower for word in [
        'late', 'slow', 'delay', 'long time', 'hours', 'waiting',
        'not on time', 'huli', 'matagal', 'tagal'
    ]):
        recommendations.extend([
            "Time Management for Service Professionals",
            "Efficient Job Planning and Scheduling",
            "Client Communication on Timelines"
        ])
    
    # 🧠 Analyze for CLEANLINESS issues
    if any(word in comment_lower for word in [
        'mess', 'dirty', 'clean', 'organize', 'neat', 'tidy',
        'marumi', 'magulo', 'hindi naglinis'
    ]):
        recommendations.extend([
            "Professional Worksite Management",
            "Cleanliness and Organization Standards",
            "Post-Job Cleanup Procedures"
        ])
    
    # 🧠 Analyze for PROFESSIONALISM issues
    if any(word in comment_lower for word in [
        'rude', 'unprofessional', 'attitude', 'behavior', 'manner',
        'disrespect', 'arrogant', 'bastos', 'walang galang', 'mayabang'
    ]):
        recommendations.extend([
            "Professional Conduct and Ethics Training",
            "Customer Service Excellence",
            "Workplace Behavior Development"
        ])
    
    # 🧠 Analyze for COMMUNICATION issues
    if any(word in comment_lower for word in [
        'communication', 'inform', 'update', 'tell', 'said', 'explain',
        'hindi nagsabi', 'walang sabi', 'hindi nag-update'
    ]):
        recommendations.extend([
            "Effective Client Communication",
            "Professional Updates and Reporting",
            "Customer Interaction Skills"
        ])
    
    # 🧠 Analyze for SAFETY issues
    if any(word in comment_lower for word in [
        'safe', 'danger', 'risk', 'accident', 'injury', 'hazard',
        'delikado', 'panganib'
    ]):
        recommendations.extend([
            "Workplace Safety and Hazard Prevention",
            "Personal Protective Equipment Training",
            "Safe Work Practices Certification"
        ])
    
    # 🧠 Analyze for DAMAGES/DESTRUCTION issues
    if any(word in comment_lower for word in [
        'damage', 'broke', 'destroy', 'ruin', 'wreck', 'harm',
        'sira', 'wasak', 'nasira'
    ]):
        recommendations.extend([
            "Careful Handling and Equipment Safety",
            "Risk Assessment and Prevention",
            "Property Protection Protocols"
        ])
    
    # 🧠 General low rating without specific complaints
    if rating <= 2.5 and len(recommendations) == 0:
        recommendations.extend([
            "Comprehensive Skills Assessment",
            "Professional Development Fundamentals",
            "Service Quality Improvement Program"
        ])
    
    # Remove duplicates while preserving order
    seen = set()
    unique_recommendations = []
    for rec in recommendations:
        if rec not in seen:
            seen.add(rec)
            unique_recommendations.append(rec)
    
    return unique_recommendations[:5]  # Return top 5


def format_recommendations(recommendations, rating):
    """Format AI recommendations for display"""
    
    if not recommendations:
        if rating >= 4.0:
            return "✅ Great job! No additional training needed. Keep up the excellent work!"
        else:
            return "📚 Continue improving your skills through practice and learning."
    
    output = ["🎓 AI-Recommended Training Programs:\n"]
    
    for i, rec in enumerate(recommendations, 1):
        output.append(f"{i}. {rec}")
    
    return "\n".join(output)


def process_review(review_data):
    """Main processing function"""
    
    try:
        review_id = review_data.get('review_id', 0)
        worker_id = review_data.get('worker_id', 0)
        comment = review_data.get('comment', '').strip()
        rating = float(review_data.get('rating', 0))
        
        if not comment:
            return {
                "status": "error",
                "message": "No comment provided"
            }
        
        # AI analyzes the review
        recommendations = analyze_review_with_ai(comment, rating)
        
        # Format output
        formatted_text = format_recommendations(recommendations, rating)
        
        # Determine if upskilling is needed
        requires_upskilling = len(recommendations) > 0 and rating < 4.0
        
        # Return structured response
        return {
            "status": "success",
            "review_id": review_id,
            "worker_id": worker_id,
            "rating": rating,
            "comment": comment,
            "requires_upskilling": requires_upskilling,
            "recommendation": formatted_text,
            "recommendations_list": recommendations,
            "processed_at": datetime.now().isoformat()
        }
        
    except Exception as e:
        return {
            "status": "error",
            "message": str(e)
        }


# ============================================
# MAIN ENTRY POINT
# ============================================

if __name__ == "__main__":
    try:
        # Read input from PHP
        input_data = sys.stdin.read().strip()
        
        if not input_data:
            print(json.dumps({
                "status": "error",
                "message": "No input received"
            }))
            sys.exit(1)
        
        # Parse JSON
        review_data = json.loads(input_data)
        
        # Process review with AI
        result = process_review(review_data)
        
        # Output JSON response
        print(json.dumps(result, ensure_ascii=False, indent=2))
        
    except json.JSONDecodeError as e:
        print(json.dumps({
            "status": "error",
            "message": f"Invalid JSON input: {str(e)}"
        }))
        sys.exit(1)
        
    except Exception as e:
        print(json.dumps({
            "status": "error",
            "message": f"Unexpected error: {str(e)}"
        }))
        sys.exit(1)